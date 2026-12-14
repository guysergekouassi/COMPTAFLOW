<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\CodeLiaison;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class IntegrationPairingController extends Controller
{
    /**
     * Délai pendant lequel un code déjà échangé peut l'être de nouveau.
     *
     * L'application partenaire échange le code puis enregistre les identifiants
     * reçus. Si elle échoue entre les deux (coupure, erreur d'enregistrement,
     * appel de vérification suivi de l'appel réel), un code strictement à usage
     * unique la bloquait pour de bon : « Code de liaison invalide, expiré ou
     * déjà utilisé », et il fallait régénérer le code chez COMPTAFLOW. Pendant
     * ce délai, un nouvel échange réémet un secret neuf, qui annule le
     * précédent : un seul jeu d'identifiants reste valable à la fois.
     */
    private const DELAI_REPRISE_MINUTES = 15;

    /**
     * La poignée de main : l'application cible a reçu le code `NOMAPP:CODE`
     * généré dans COMPTAFLOW, elle le renvoie avec sa propre URL, et la
     * liaison entre les deux applications est établie sur-le-champ.
     *
     * Le code ne donne accès à aucun dossier : il active l'identité de
     * l'application. Les dossiers sont associés ensuite, un par un, par le
     * Super Admin ; chaque jeton de dépôt reste limité à un dossier lié.
     */
    public function redeem(Request $request)
    {
        $data = $request->validate([
            'pairing_code' => 'required|string|max:300',
            'application_code' => 'nullable|string|max:80',
            'app_url' => 'nullable|string|max:500',
            'partner_code' => 'nullable|string|max:300',
        ]);

        [$etiquette, $code] = CodeLiaison::decomposer($data['pairing_code']);
        $applicationCode = $data['application_code'] ?? $etiquette;

        $app = $code === '' ? null : DB::table('integration_applications')
            ->where('pairing_code_hash', CodeLiaison::empreinte($code))
            ->first();

        $raison = $this->raisonDuRefus($app, $applicationCode)
            ?? $this->urlDifferente($app, $data['app_url'] ?? null);

        if ($raison !== null) {
            $this->journaliser($request, $app->id ?? null, 'pairing.rejected', 401, ['reason' => $raison]);

            return response()->json([
                'message' => self::messageDuRefus($raison),
                'reason' => $raison,
            ], 401);
        }

        $reprise = (bool) $app->pairing_code_used_at;
        $clientId = $app->client_id ?: ('cf_app_' . Str::lower(Str::random(28)));
        $secret = 'cf_secret_' . Str::random(64);
        $now = now();

        $miseAJour = [
            'client_id' => $clientId,
            'client_secret_hash' => Hash::make($secret),
            'client_secret_expires_at' => $now->copy()->addYear(),
            'secret_rotated_at' => $now,
            // Le délai de reprise court depuis le premier échange, pas depuis le
            // dernier : rejouer le code ne le prolonge pas.
            'pairing_code_used_at' => $app->pairing_code_used_at ?: $now,
            'auth_mode' => 'bearer',
            'last_connected_at' => $now,
            'updated_at' => $now,
        ];

        // Le code que l'application cible donne à COMPTAFLOW pour l'appeler à
        // son tour (lister ses dossiers). Chiffré, car il faut le présenter.
        [, $codePartenaire] = CodeLiaison::decomposer((string) ($data['partner_code'] ?? ''));
        if ($codePartenaire !== '' && Schema::hasColumn('integration_applications', 'partner_code_hash')) {
            $miseAJour += [
                'partner_code_encrypted' => Crypt::encryptString($codePartenaire),
                'partner_code_hash' => CodeLiaison::empreinte($codePartenaire),
                'partner_code_received_at' => $now,
            ];
        }

        DB::table('integration_applications')->where('id', $app->id)->update($miseAJour);

        $this->journaliser($request, $app->id, $reprise ? 'pairing.replayed' : 'pairing.accepted', 200, [
            'client_id' => $clientId,
            'partner_code_received' => isset($miseAJour['partner_code_hash']),
            'secret_expires_at' => $now->copy()->addYear()->toIso8601String(),
        ]);

        return response()->json([
            'success' => true,
            'linked' => true,
            'application' => ['code' => $app->code, 'name' => $app->name],
            'comptaflow' => ['name' => 'COMPTAFLOW', 'url' => rtrim(config('app.url'), '/')],
            'api_base_url' => rtrim(config('app.url'), '/'),
            'client_id' => $clientId,
            'client_secret' => $secret,
            'secret_expires_at' => $now->copy()->addYear()->toIso8601String(),
            'next_step' => 'Liaison établie. Le Super Admin COMPTAFLOW associe maintenant vos dossiers aux siens ; demandez ensuite un jeton Bearer par dossier lié.',
        ]);
    }

    /**
     * Les dossiers déjà associés entre COMPTAFLOW et l'application qui appelle.
     *
     * Le code de liaison sert d'identifiant (en-tête X-Integration-Pairing-Code,
     * vérifié par son empreinte). La réponse ne contient QUE les paires de
     * cette application : jamais la liste des dossiers COMPTAFLOW, jamais les
     * liaisons d'une autre application.
     */
    public function dossiers(Request $request)
    {
        [$etiquette, $code] = CodeLiaison::decomposer((string) $request->header('X-Integration-Pairing-Code', ''));
        $app = $code === '' ? null : DB::table('integration_applications')
            ->where('pairing_code_hash', CodeLiaison::empreinte($code))
            ->first();

        $valide = $app
            && $app->type === 'maison'
            && $app->status === 'active'
            && $app->pairing_code_used_at
            && $app->pairing_code_expires_at && now()->lessThanOrEqualTo($app->pairing_code_expires_at)
            && (!$etiquette || self::memeApplication((string) $app->code, $etiquette));

        if (!$valide) {
            $this->journaliser($request, $app->id ?? null, 'folders.rejected', 401, ['reason' => 'invalid_pairing_code']);

            return response()->json(['message' => 'Code de liaison invalide, expiré ou liaison non établie.'], 401);
        }

        $dossiers = DB::table('integration_application_companies as l')
            ->join('companies as c', 'c.id', '=', 'l.company_id')
            ->where('l.integration_application_id', $app->id)
            ->where('l.status', 'active')
            ->orderBy('c.company_name')
            ->get(['l.company_id', 'c.company_name', 'l.partner_company_id', 'l.partner_company_name', 'l.permissions', 'l.linked_at'])
            ->map(fn ($l) => [
                'comptaflow_company_id' => (int) $l->company_id,
                'comptaflow_company_name' => $l->company_name,
                'partner_company_id' => $l->partner_company_id,
                'partner_company_name' => $l->partner_company_name,
                'permissions' => json_decode($l->permissions, true) ?: [],
                'linked_at' => $l->linked_at,
            ])->values();

        $this->journaliser($request, $app->id, 'folders.listed', 200, ['count' => $dossiers->count()]);

        return response()->json(['application' => ['code' => $app->code, 'name' => $app->name], 'data' => $dossiers]);
    }

    /**
     * L'URL annoncée par l'application doit désigner le même hôte que celle
     * saisie par le Super Admin : un code volé ne lie pas une autre adresse.
     */
    private function urlDifferente(?object $app, ?string $url): ?string
    {
        if (!$app || !filled($url) || !filled($app->app_url ?? null)) {
            return null;
        }
        $recu = strtolower((string) parse_url($url, PHP_URL_HOST));
        $attendu = strtolower((string) parse_url((string) $app->app_url, PHP_URL_HOST));

        return $recu !== '' && $attendu !== '' && !hash_equals($attendu, $recu) ? 'url_mismatch' : null;
    }

    /**
     * Le code d'application (« rh-flow ») est un garde-fou contre le code collé
     * dans la mauvaise application, pas un secret : RH-FLOW peut l'envoyer en
     * « RH-FLOW » ou « rh_flow ». On le compare donc sous forme de slug.
     */
    private static function memeApplication(string $attendu, string $recu): bool
    {
        $recu = Str::slug(str_replace('_', '-', $recu));
        $attendu = Str::slug($attendu);

        // Le registre suffixe « -2 », « -3 »… un code déjà pris (la fiche RH-FLOW
        // créée d'office occupait `rh-flow`) : l'application partenaire, elle,
        // ne connaît que son nom de base.
        return hash_equals($attendu, $recu)
            || hash_equals(preg_replace('/-\d+$/', '', $attendu), $recu);
    }

    private function raisonDuRefus(?object $app, ?string $applicationCode): ?string
    {
        if (!$app) {
            return 'unknown_code';
        }
        if ($app->type !== 'maison') {
            return 'not_house_application';
        }
        if ($app->status !== 'active') {
            return 'application_inactive';
        }
        if (!$app->pairing_code_expires_at || now()->greaterThan($app->pairing_code_expires_at)) {
            return 'expired';
        }
        if ($app->pairing_code_used_at
            && now()->greaterThan(\Illuminate\Support\Carbon::parse($app->pairing_code_used_at)->addMinutes(self::DELAI_REPRISE_MINUTES))) {
            return 'already_used';
        }
        if (filled($applicationCode) && !self::memeApplication((string) $app->code, $applicationCode)) {
            return 'application_mismatch';
        }

        return null;
    }

    /**
     * Le détail n'est donné qu'à qui détient un code réel : un code inconnu
     * reçoit le message générique, sans indice.
     */
    private static function messageDuRefus(string $raison): string
    {
        return match ($raison) {
            'expired' => 'Code de liaison expiré. Générez un nouveau code dans COMPTAFLOW.',
            'already_used' => 'Ce code de liaison a déjà été échangé. Générez un nouveau code dans COMPTAFLOW.',
            'application_mismatch' => 'Ce code de liaison a été généré pour une autre application dans COMPTAFLOW.',
            'application_inactive' => 'Cette application est désactivée ou révoquée dans COMPTAFLOW.',
            'not_house_application' => 'Ce code ne concerne pas une application de la Suite FLOW.',
            'url_mismatch' => 'L’adresse de votre application ne correspond pas à celle enregistrée dans COMPTAFLOW pour ce code.',
            default => 'Code de liaison invalide, expiré ou déjà utilisé.',
        };
    }

    private function journaliser(Request $request, ?int $applicationId, string $event, int $status, array $details): void
    {
        DB::table('integration_api_events')->insert([
            'integration_application_id' => $applicationId,
            'company_id' => null,
            'event' => $event,
            'route' => $request->path(),
            'ip_address' => $request->ip(),
            'http_status' => $status,
            'http_method' => $request->method(),
            'details' => json_encode($details),
            'created_at' => now(),
        ]);
    }
}
