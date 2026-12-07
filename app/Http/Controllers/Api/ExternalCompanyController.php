<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\ExerciceComptable;
use App\Models\TreasuryCategory;
use App\Models\User;
use App\Support\LienDActivation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Le cycle de vie de la liaison d'un dossier : provision, revoke, verify.
 *
 * **C'est Comptaflow qui génère la clé, pas Selflow.** La clé désigne un
 * dossier *ici* ; c'est donc ici qu'elle doit être reconnue. Selflow tirait
 * auparavant un `Str::random(40)` de son côté et déclarait cette valeur « clé
 * de synchronisation » : Comptaflow devait l'accepter sur parole, ce qui
 * revenait à laisser l'appelant choisir son propre laissez-passer.
 *
 * La procédure complète : l'entreprise demande un dossier depuis ses paramètres
 * Selflow → le superadministrateur Selflow vérifie son identité fiscale et
 * valide → Selflow appelle `provision` → Comptaflow crée le dossier et rend la
 * clé → Selflow la range chiffrée et déverse son référentiel. L'entreprise ne
 * voit jamais la clé.
 */
class ExternalCompanyController extends Controller
{
    /**
     * Le secret serveur fourni est-il celui que l'on attend ?
     *
     * - **`hash_equals` plutôt que `!==`** : une comparaison de chaînes
     *   ordinaire s'arrête au premier caractère différent, et le temps de
     *   réponse laisse alors deviner le secret caractère par caractère.
     * - **Un secret absent refuse tout.** Pas de valeur de repli écrite dans le
     *   code : ces routes créent des dossiers et rendent des clés. Mieux vaut
     *   une mise en service qui ne démarre pas qu'une porte ouverte.
     */
    private static function secretValide(?string $fourni, ?string $attendu): bool
    {
        if (empty($attendu) || empty($fourni)) {
            return false;
        }

        return hash_equals($attendu, $fourni);
    }

    /** @return \Illuminate\Http\JsonResponse|null la réponse de refus, ou `null` si le secret passe */
    private function refusDeSecret(Request $request, string $route)
    {
        $attendu = config('external_sync.external_sync_secret');
        $fourni  = $request->input('secret') ?? $request->header('X-Sync-Secret');

        if (self::secretValide($fourni, $attendu)) {
            return null;
        }

        Log::warning('Liaison Selflow : secret serveur invalide', [
            'ip'    => $request->ip(),
            'route' => $route,
        ]);

        return response()->json(['success' => false, 'message' => 'Accès non autorisé.'], 401);
    }

    // ═════════════════════════════════════════════════════════════════════════
    // provision
    // ═════════════════════════════════════════════════════════════════════════

    /**
     * Ouvre le dossier comptable d'une entreprise et rend sa clé de liaison.
     *
     * POST /api/external/companies/provision — **secret serveur seul**, car il
     * n'y a pas encore de clé à présenter. D'où la limitation de débit serrée
     * posée sur la route : c'est le seul appel de la passerelle qui crée des
     * dossiers.
     */
    public function provision(Request $request)
    {
        if ($refus = $this->refusDeSecret($request, 'api/external/companies/provision')) {
            return $refus;
        }

        $validator = Validator::make($request->all(), [
            'mode'                        => 'sometimes|required|in:creer,lier',
            'selflow_company_id'          => 'required|integer|min:1',
            'comptaflow_company_id'       => 'required_if:mode,lier|integer|min:1',
            'conserver_acces'             => 'exclude_unless:mode,lier|required|accepted',
            'entreprise'                  => 'required|array',
            'entreprise.nom'              => 'required|string|max:255',
            'entreprise.forme_juridique'  => 'nullable|string|max:50',
            'entreprise.ncc'              => 'nullable|string|max:50',
            'entreprise.rccm'             => 'nullable|string|max:100',
            'entreprise.regime_imposition' => 'nullable|string|max:80',
            'entreprise.adresse'          => 'nullable|string|max:255',
            'entreprise.telephone'        => 'nullable|string|max:30',
            'entreprise.email'            => 'nullable|email|max:255',
            'entreprise.admin_nom'        => 'nullable|string|max:150',
            'entreprise.admin_prenom'     => 'nullable|string|max:150',
            // En mode « lier », le dossier existe déjà : ses comptes d'accès
            // doivent rester intacts, aucun e-mail administrateur n'est envoyé.
            'entreprise.admin_email'      => 'required_if:mode,creer|required_without:mode|email|max:255',
            // L'empreinte bcrypt du compte Selflow, telle qu'elle est en base
            // là-bas. Jamais un mot de passe : `regex` refuse tout ce qui n'a
            // pas la forme d'une empreinte, pour qu'un connecteur mal réglé qui
            // enverrait le mot de passe en clair soit rejeté plutôt que rangé
            // tel quel dans la colonne `password`.
            'entreprise.admin_password_hash' => ['nullable', 'string', 'max:255', 'regex:/^\$2[aby]?\$\d{2}\$.{53}$/'],
            'numerotation_tiers'          => 'nullable|in:numeric,alphanumeric',
            'longueur_tiers'              => 'nullable|integer|min:3|max:20',
            // L'exercice ouvert chez Selflow. Voir `ouvrirLExercice()`.
            'exercice'                    => 'nullable|array',
            'exercice.debut'              => 'required_with:exercice|date',
            'exercice.fin'                => 'required_with:exercice|date|after:exercice.debut',
            'exercice.libelle'            => 'nullable|string|max:150',
            // Facultatif (24/11/2026) : le cabinet qui reçoit le dossier, et
            // éventuellement le membre du cabinet à qui il est confié.
            'affectation'                 => 'nullable|array',
            'affectation.cabinet_id'      => 'nullable|integer|min:1',
            'affectation.user_id'         => 'nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Données invalides.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Le mode « lier » rattache un dossier existant sans le recréer.
        // Aucun utilisateur, compte, plan comptable ni écriture n'est modifié.
        if ($request->input('mode', 'creer') === 'lier') {
            $companyId = (int) $request->input('comptaflow_company_id');
            $selflowId = (int) $request->input('selflow_company_id');

            $company = Company::query()->whereKey($companyId)->first();

            if (!$company) {
                return response()->json([
                    'success' => false,
                    'message' => 'Le dossier Comptaflow demandé est introuvable.',
                ], 404);
            }

            if ($company->selflow_company_id !== null
                && (int) $company->selflow_company_id !== $selflowId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ce dossier Comptaflow est déjà lié à une autre entreprise Selflow.',
                ], 409);
            }

            $autreDossier = Company::query()
                ->where('selflow_company_id', $selflowId)
                ->where('id', '<>', $companyId)
                ->exists();

            if ($autreDossier) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cette entreprise Selflow est déjà liée à un autre dossier Comptaflow.',
                ], 409);
            }

            try {
                $resultat = DB::transaction(function () use ($companyId, $selflowId, $request) {
                    $dossier = Company::query()->whereKey($companyId)->lockForUpdate()->firstOrFail();

                    if ($dossier->selflow_company_id !== null
                        && (int) $dossier->selflow_company_id !== $selflowId) {
                        throw new \RuntimeException('Ce dossier Comptaflow vient d’être lié à une autre entreprise Selflow.');
                    }

                    $dossier->forceFill(['selflow_company_id' => $selflowId])->save();

                    $cle = null;
                    if (!$dossier->selflow_sync_key_revoked_at && $dossier->selflow_sync_key_chiffree) {
                        try {
                            $cle = Crypt::decryptString($dossier->selflow_sync_key_chiffree);
                        } catch (\Throwable $e) {
                            Log::warning('Liaison Selflow : clé existante illisible lors du rattachement', [
                                'company_id' => $dossier->id,
                            ]);
                        }
                    }

                    if (!$cle) {
                        $cle = $dossier->poserUneCleDeLiaison();
                    }

                    // Une clé existante et non révoquée prouve que la liaison
                    // est opérationnelle : synchroniser aussi son statut métier.
                    $dossier->forceFill([
                        'selflow_sync_status' => 'active',
                        'selflow_linked_at' => $dossier->selflow_linked_at ?? now(),
                    ])->save();

                    $this->ouvrirLExercice($dossier, $dossier->admin, $request->input('exercice'));

                    return ['company_id' => $dossier->id, 'sync_key' => $cle];
                });
            } catch (\Throwable $e) {
                Log::error('Liaison Selflow : rattachement du dossier existant impossible', [
                    'company_id' => $companyId,
                    'selflow_company_id' => $selflowId,
                    'error' => $e->getMessage(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Impossible de rattacher ce dossier Comptaflow.',
                ], 409);
            }

            $this->synchroniserLiaisonApplicationSelflow(Company::find($resultat['company_id']));

            $affectation = $this->affecter(Company::find($resultat['company_id']), $request);
            Log::info('Liaison Selflow : dossier Comptaflow existant rattaché', [
                'company_id' => $resultat['company_id'],
                'selflow_company_id' => $selflowId,
            ]);

            return response()->json([
                'success' => true,
                'company_id' => $resultat['company_id'],
                'sync_key' => $resultat['sync_key'],
                'affectation' => $affectation ?? null,
            ]);
        }

        // ── Idempotence ──
        //
        // Une validation cliquée deux fois, ou un appel rejoué après un délai
        // réseau, ouvrirait sinon un **second** dossier pour la même entreprise :
        // les écritures suivantes se partageraient entre deux livres, et aucun
        // des deux ne porterait la comptabilité complète. Le rattachement est
        // par `selflow_company_id`, désormais unique en base.
        $existante = Company::where('selflow_company_id', $request->input('selflow_company_id'))->first();

        if ($existante && !$existante->selflow_sync_key_revoked_at && $existante->selflow_sync_key_chiffree) {
            try {
                $cle = Crypt::decryptString($existante->selflow_sync_key_chiffree);
            } catch (\Throwable $e) {
                // `APP_KEY` a changé depuis : la clé rangée est illisible, et
                // aucune des deux applications ne peut plus s'en servir. On en
                // pose une neuve sur le même dossier plutôt que d'échouer.
                Log::warning('Liaison Selflow : clé existante illisible, elle est remplacée', [
                    'company_id' => $existante->id,
                ]);
                $cle = $existante->poserUneCleDeLiaison();
            }

            // Le rejeu ouvre l'exercice si le dossier n'en a pas.
            //
            // C'est ce qui répare les dossiers provisionnés avant que Selflow
            // n'annonce sa période : ils existaient, liés et actifs, et
            // refusaient chaque écriture faute d'exercice. Sans cette ligne, un
            // dossier déjà lié restait inguérissable — la seule issue aurait
            // été de le délier pour le relier.
            $this->ouvrirLExercice($existante, $existante->admin, $request->input('exercice'));

            $this->synchroniserLiaisonApplicationSelflow($existante);

            $affectation = $this->affecter($existante, $request);
            Log::info('Liaison Selflow : provision rejouée, même dossier et même clé', [
                'company_id'         => $existante->id,
                'selflow_company_id' => $existante->selflow_company_id,
            ]);

            return response()->json([
                'success'    => true,
                'company_id' => $existante->id,
                'sync_key'   => $cle,
                'affectation' => $affectation ?? null,
            ]);
        }

        DB::beginTransaction();
        try {
            if ($existante) {
                // Dossier déjà là mais clé révoquée : on relie, sans jamais
                // ressusciter l'ancienne clé. Le dossier et ses écritures
                // restent en place — délier n'est pas supprimer.
                $cle = $existante->poserUneCleDeLiaison();
                DB::commit();

                $affectation = $this->affecter($existante, $request);
                $this->synchroniserLiaisonApplicationSelflow($existante);

                return response()->json([
                    'success'    => true,
                    'company_id' => $existante->id,
                    'sync_key'   => $cle,
                    'affectation' => $affectation ?? null,
                ]);
            }

            $entreprise = $request->input('entreprise');
            $company = Company::create([
                'company_name'        => $entreprise['nom'],
                'activity'            => 'Commercial',
                'juridique_form'      => $entreprise['forme_juridique'] ?? 'SARL',
                'social_capital'      => 0,
                'adresse'             => $entreprise['adresse'] ?? null,
                'code_postal'         => '',
                'city'                => 'Abidjan',
                'country'             => "Côte d'Ivoire",
                'phone_number'        => $entreprise['telephone'] ?? null,
                'email_adresse'       => $entreprise['email'] ?? $entreprise['admin_email'],
                'ncc'                 => $entreprise['ncc'] ?? null,
                'rccm'                => $entreprise['rccm'] ?? null,
                'regime'              => $entreprise['regime_imposition'] ?? null,
                'is_active'           => true,
                'selflow_company_id'  => $request->input('selflow_company_id'),
                // **La configuration du dossier appartient à Comptaflow**, et
                // Selflow ne la dicte pas. Un déversement est un import : ce
                // qui arrive passe par la machine d'uniformisation et prend la
                // convention du dossier — voir `UniformisationImport`. Un
                // compte `411100` devient donc `41110000` dans un dossier à
                // huit chiffres, avec `411100` rangé dessous pour que les
                // écritures le retrouvent.
                //
                // Une version précédente faisait l'inverse : elle alignait le
                // dossier sur Selflow, en acceptant une `longueur_comptes`
                // annoncée au provisionnement. C'était prendre le problème par
                // le mauvais bout — le comptable règle son dossier, l'import
                // s'y plie, jamais le contraire.
                // Les tiers suivent la même règle : leur longueur et leur forme
                // sont celles que Comptaflow donne à un dossier neuf, et que le
                // comptable règle ensuite. Selflow les annonce encore ; elles
                // ne commandent plus rien.
            ]);

            $activationRequise = false;
            $admin = $this->creerLAdministrateur($company, $entreprise, $activationRequise);
            $company->update(['user_id' => $admin->id]);

            foreach ([
                'I. Flux de trésorerie des activités opérationnelles',
                'II. Flux de trésorerie des activités d\'investissement',
                'III. Flux de trésorerie des activités de financement',
            ] as $categorie) {
                TreasuryCategory::create(['name' => $categorie, 'company_id' => $company->id]);
            }

            $this->ouvrirLExercice($company, $admin, $request->input('exercice'));

            $cle = $company->poserUneCleDeLiaison();

            DB::commit();

            // Le lien d'activation n'a lieu d'être que dans le repli : avec
            // l'empreinte Selflow, le client se connecte avec les identifiants
            // qu'il utilise déjà, et lui envoyer « choisissez un mot de passe »
            // l'inviterait à en poser un second sans le vouloir.
            if ($activationRequise) {
                LienDActivation::envoyer($admin, $company);
            }

            $this->synchroniserLiaisonApplicationSelflow($company);

            $affectation = $this->affecter($company, $request);
            Log::info('Liaison Selflow : dossier provisionné', [
                'company_id'         => $company->id,
                'selflow_company_id' => $company->selflow_company_id,
                // Jamais l'empreinte, jamais l'adresse : ce journal est lu par
                // du monde, et une empreinte bcrypt s'attaque hors ligne.
                'acces_selflow_repris' => !$activationRequise,
            ]);

            return response()->json([
                'success'    => true,
                'company_id' => $company->id,
                'sync_key'   => $cle,
                'affectation' => $affectation ?? null,
            ]);

        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Liaison Selflow : échec du provisionnement', ['error' => $e->getMessage()]);

            // Pas de `sync_key` dans la réponse : Selflow y lit l'échec et
            // laisse la demande en attente plutôt que d'annoncer une liaison.
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du provisionnement : ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Affectation facultative au cabinet (24/11/2026). Son échec ne défait pas
     * la liaison : il est rendu dans la réponse, Selflow l'affiche.
     *
     * @return array{success: bool, message: string}|null
     */
    private function affecter(?Company $company, Request $request): ?array
    {
        $cabinet = (int) $request->input('affectation.cabinet_id');
        if (!$company || $cabinet <= 0) {
            return null;
        }

        try {
            return \App\Services\AffectationCabinetSelflow::appliquer(
                $company, $cabinet, ((int) $request->input('affectation.user_id')) ?: null
            );
        } catch (\Throwable $e) {
            Log::error('Liaison Selflow : affectation au cabinet impossible', ['company_id' => $company->id, 'error' => $e->getMessage()]);

            return ['success' => false, 'message' => 'Affectation au cabinet impossible : ' . $e->getMessage()];
        }
    }

    /**
     * Maintient le registre COMPTA-APK cohérent avec le provisionnement
     * historique SELFLOW. Une nouvelle liaison réactive uniquement le lien
     * SELFLOW correspondant, jamais les autres applications.
     */
    private function synchroniserLiaisonApplicationSelflow(?Company $company): void
    {
        if (!$company || !$company->selflow_company_id || $company->selflow_sync_key_revoked_at) {
            return;
        }

        // Registre absent (migration pas encore jouée) : la liaison par clé
        // suffit, elle n'a rien à y reporter.
        if (!\App\Support\SourceDeversement::registrePresent()) {
            return;
        }

        $application = DB::table('integration_applications')->where('code', 'selflow')->first();
        if (!$application || $application->status !== 'active') {
            return;
        }

        $now = now();
        DB::table('integration_application_companies')->updateOrInsert(
            ['integration_application_id' => $application->id, 'company_id' => $company->id],
            [
                'permissions' => json_encode(['referentiel', 'ecritures', 'pieces_justificatives']),
                'status' => 'active',
                'linked_at' => $now,
                'revoked_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );
    }

    /**
     * Le compte administrateur du dossier — **le compte Selflow du client**.
     *
     * Même adresse, même mot de passe des deux côtés : l'utilisateur n'en
     * apprend pas un second, et le jour où il change celui de Selflow il n'a pas
     * deux endroits où penser.
     *
     * Ce qui voyage n'est pourtant **jamais le mot de passe**, mais son empreinte
     * `bcrypt` telle qu'elle est en base chez Selflow. Elle est rangée **telle
     * quelle** dans `password` : la re-hacher rendrait le compte inaccessible
     * avec le mot de passe que l'utilisateur connaît déjà. Les deux applications
     * sont sous Laravel, le format est identique (`$2y$…`).
     *
     * Ce que cela remplace : `register-enterprise` exigeait `admin_password` —
     * le superadministrateur Selflow choisissait le mot de passe du compte d'un
     * client, et cette valeur traversait la passerelle **en clair** dans le corps
     * de la requête. Personne ne choisit plus de mot de passe pour personne, et
     * personne ne le lit.
     *
     * @param  bool  $activationRequise  vrai si aucune empreinte n'est venue —
     *                                   le compte est alors ouvert sans mot de
     *                                   passe utilisable et attend son lien
     */
    private function creerLAdministrateur(Company $company, array $entreprise, bool &$activationRequise): User
    {
        $email = $entreprise['admin_email'];
        $existant = User::where('email_adresse', $email)->first();

        if ($existant) {
            // L'adresse sert déjà à un compte : on ne le réécrit pas — ni son
            // mot de passe — et on ne le rattache pas ailleurs. Le dossier est
            // créé quand même, c'est le rôle de `provision`, et le rattachement
            // se règle à la main.
            Log::warning('Liaison Selflow : l\'adresse de l\'administrateur est déjà prise', [
                'company_id' => $company->id,
                'email'      => $email,
            ]);

            $activationRequise = false;

            return $existant;
        }

        $empreinte = $entreprise['admin_password_hash'] ?? null;

        // Le repli, pas le cas normal : un connecteur Selflow antérieur à ce
        // contrat n'envoie pas d'empreinte. Le compte reçoit alors un secret
        // aléatoire que personne ne détient, et son titulaire choisit le sien
        // depuis un lien envoyé à son adresse.
        $activationRequise = empty($empreinte);

        return User::create([
            'name'          => $entreprise['admin_nom'] ?? 'Administrateur',
            'last_name'     => $entreprise['admin_prenom'] ?? '',
            'email_adresse' => $email,
            'password'      => $empreinte ?: Hash::make(Str::random(64)),
            'role'          => 'admin',
            'company_id'    => $company->id,
            'is_active'     => true,
        ]);
    }

    // ═════════════════════════════════════════════════════════════════════════
    // revoke
    // ═════════════════════════════════════════════════════════════════════════

    /**
     * Coupe la liaison : la clé est datée révoquée, **le dossier reste**.
     *
     * POST /api/external/companies/revoke — secret serveur + `X-Company-Key`.
     *
     * Délier n'est pas supprimer : les écritures déjà reçues sont la
     * comptabilité de l'entreprise, et elle en répond devant l'administration
     * fiscale bien après la fin de son abonnement à Selflow.
     */
    public function revoke(Request $request)
    {
        if ($refus = $this->refusDeSecret($request, 'api/external/companies/revoke')) {
            return $refus;
        }

        $company = $this->entrepriseDeLaRequete($request);

        if (!$company) {
            return response()->json(['success' => false, 'message' => 'Entreprise introuvable.'], 404);
        }

        $company->forceFill([
            // La clé n'est pas effacée : un appel ultérieur doit pouvoir
            // répondre « révoquée le … » plutôt que « inconnue ».
            'selflow_sync_key_revoked_at' => now(),
            'selflow_sync_status'         => 'revoked',
            // Couper la liaison coupe aussi la grâce d'un renouvellement récent.
            // Le filtre refuserait de toute façon un dossier révoqué, quelle que
            // soit la clé présentée ; mais laisser un haché dont plus personne ne
            // veut ne sert qu'à le faire fuiter un jour.
            'selflow_sync_key_hash_precedente'      => null,
            'selflow_sync_key_precedente_expire_at' => null,
        ])->save();

        $application = \App\Support\SourceDeversement::registrePresent()
            ? DB::table('integration_applications')->where('code', 'selflow')->first()
            : null;
        if ($application) {
            $now = now();
            DB::table('integration_application_companies')
                ->where('integration_application_id', $application->id)
                ->where('company_id', $company->id)
                ->update(['status' => 'revoked', 'revoked_at' => $now, 'updated_at' => $now]);
            DB::table('integration_api_tokens')
                ->where('integration_application_id', $application->id)
                ->where('company_id', $company->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => $now, 'updated_at' => $now]);
            DB::table('integration_api_events')->insert([
                'integration_application_id' => $application->id,
                'company_id' => $company->id,
                'event' => 'link.revoked',
                'route' => $request->path(),
                'ip_address' => $request->ip(),
                'http_status' => 200,
                'details' => json_encode(['reason' => 'selflow_unlinked']),
                'created_at' => $now,
            ]);
        }

        Log::info('Liaison Selflow : clé révoquée', [
            'company_id'         => $company->id,
            'selflow_company_id' => $company->selflow_company_id,
        ]);

        return response()->json([
            'success'    => true,
            'company_id' => $company->id,
            'revoked_at' => $company->selflow_sync_key_revoked_at->toIso8601String(),
            'message'    => 'Liaison coupée. Le dossier comptable et ses écritures sont conservés.',
        ]);
    }

    // ═════════════════════════════════════════════════════════════════════════
    // rotate-key
    // ═════════════════════════════════════════════════════════════════════════

    /**
     * Renouvelle la clé de liaison. La clé actuelle authentifie sa propre relève.
     *
     * POST /api/external/companies/rotate-key — secret serveur + `X-Company-Key`.
     *
     * **Une clé éternelle ouvre le dossier comptable d'une entreprise aussi
     * longtemps qu'il existe.** Un prestataire qui a vu passer une requête, une
     * sauvegarde égarée, un journal mal purgé : rien ne referme derrière eux. La
     * rotation n'empêche pas une fuite, elle borne sa durée de vie à un mois.
     *
     * Comme au provisionnement, **c'est Comptaflow qui génère** : la clé désigne
     * un dossier *ici*. Selflow appelle depuis deux endroits — un bouton du
     * superadministrateur, et une tâche mensuelle sur les clés de plus de trente
     * jours — et n'écrit rien tant qu'il n'a pas la nouvelle en main. Un appel
     * qui échoue laisse donc l'ancienne clé active : le déversement continue.
     *
     * ── Pourquoi pas de tolérance de transition ici ──────────────────────────
     *
     * Les autres points d'entrée acceptent encore un appel sans en-tête, le
     * temps que les deux applications soient déployées. Pas celui-ci, et c'est
     * délibéré : un renouvellement sans clé serait une **prise de liaison en un
     * appel** — l'appelant repart avec la clé neuve, et le détenteur légitime se
     * fait couper cinq minutes plus tard. Personne n'en a besoin non plus : on
     * ne renouvelle que ce qu'on détient déjà. Refuser ici ne coûte rien et
     * ferme la pire chose que la tolérance laisserait passer.
     */
    public function rotateKey(Request $request)
    {
        if ($refus = $this->refusDeSecret($request, 'api/external/companies/rotate-key')) {
            return $refus;
        }

        $company = $request->attributes->get('entreprise_liee');

        if (!$company instanceof Company) {
            Log::warning('Liaison Selflow : renouvellement demandé sans clé', [
                'ip'                 => $request->ip(),
                'selflow_company_id' => $request->input('selflow_company_id'),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Le renouvellement exige la clé actuelle en en-tête X-Company-Key : '
                    . 'c\'est elle qui authentifie sa propre relève.',
            ], 401);
        }

        // ── Un renouvellement rejoué ──
        //
        // La demande présentée avec la clé **précédente** ne peut vouloir dire
        // qu'une chose : Selflow n'a pas reçu la réponse du premier appel — un
        // délai réseau, une coupure — et il rejoue avec la seule clé qu'il ait.
        // Lui en tirer une troisième condamnerait sur-le-champ celle qu'il vient
        // de recevoir sans le savoir, et les écritures encore en vol avec elle.
        // On lui rend celle qui est en place : la grâce garde **une** clé
        // précédente, pas une pile.
        if ($request->attributes->get('cle_de_liaison_en_grace') === true) {
            $courante = $company->cleDeLiaisonEnClair();

            if ($courante !== null) {
                Log::info('Liaison Selflow : renouvellement rejoué, la clé en place est rendue', [
                    'company_id' => $company->id,
                ]);

                return $this->reponseDeRenouvellement($company, $courante, true);
            }
            // `APP_KEY` a changé : la clé en place est illisible et ne sert plus
            // à personne. On tombe dans le renouvellement ordinaire, qui en pose
            // une neuve — c'est la seule issue qui rétablisse la liaison.
        }

        DB::beginTransaction();
        try {
            $cle = $company->renouvelerLaCleDeLiaison();
            DB::commit();
        } catch (\Throwable $e) {
            // La transaction remet l'ancienne clé : Selflow garde la sienne, qui
            // fonctionne toujours, et il réessaiera. Un renouvellement à moitié
            // écrit couperait la liaison jusqu'à une intervention manuelle.
            DB::rollBack();
            Log::error('Liaison Selflow : échec du renouvellement de clé', [
                'company_id' => $company->id,
                'error'      => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du renouvellement de la clé.',
            ], 500);
        }

        Log::info('Liaison Selflow : clé renouvelée', [
            'company_id'         => $company->id,
            'selflow_company_id' => $company->selflow_company_id,
            'grace_jusqu_a'      => $company->selflow_sync_key_precedente_expire_at?->toIso8601String(),
        ]);

        return $this->reponseDeRenouvellement($company, $cle, false);
    }

    private function reponseDeRenouvellement(Company $company, string $cle, bool $rejoue)
    {
        return response()->json([
            'success'    => true,
            'company_id' => $company->id,
            'sync_key'   => $cle,
            // De quoi savoir, côté Selflow, jusqu'à quand un déversement parti
            // avec l'ancienne clé sera encore accepté.
            'previous_key_valid_until' => $company->graceEncoreOuverte()
                ? $company->selflow_sync_key_precedente_expire_at->toIso8601String()
                : null,
            'replayed'   => $rejoue,
        ]);
    }

    // ═════════════════════════════════════════════════════════════════════════
    // verify
    // ═════════════════════════════════════════════════════════════════════════

    /**
     * L'état réel de la liaison.
     *
     * POST /api/external/companies/verify — secret serveur + `X-Company-Key`.
     *
     * Le bouton « vérifier la liaison » de Selflow se contentait d'écrire la
     * date du jour et d'afficher « Liaison active » sans interroger personne :
     * il annonçait donc « active » pour un dossier supprimé, une clé révoquée
     * ou un Comptaflow éteint. Il appelle maintenant ce point d'entrée.
     */
    public function verify(Request $request)
    {
        // Le middleware integration.auth a déjà authentifié le jeton Bearer
        // ou la clé historique et posé le dossier lié côté serveur.

        $company = $this->entrepriseDeLaRequete($request);

        if (!$company) {
            return response()->json(['success' => false, 'message' => 'Entreprise introuvable.'], 404);
        }

        $revoquee = (bool) $company->selflow_sync_key_revoked_at;

        return response()->json([
            'success'            => true,
            'company_id'         => $company->id,
            'selflow_company_id' => $company->selflow_company_id,
            'nom'                => $company->company_name,
            'active'             => !$revoquee,
            'revoked_at'         => $revoquee ? $company->selflow_sync_key_revoked_at->toIso8601String() : null,
            'linked_at'          => $company->selflow_linked_at?->toIso8601String(),
            'last_deposit_at'    => $company->selflow_last_deposit_at?->toIso8601String(),
            // La date du dernier renouvellement : c'est elle que la tâche
            // mensuelle de Selflow regarde pour décider quelles clés ont passé
            // trente jours. `linked_at`, elle, se remet à zéro pour de tout
            // autres raisons — un reprovisionnement, par exemple.
            'key_rotated_at'     => $company->selflow_sync_key_rotated_at?->toIso8601String(),
            'message'            => $revoquee
                ? 'Liaison révoquée le ' . $company->selflow_sync_key_revoked_at->format('d/m/Y') . '.'
                : 'Liaison active.',
        ]);
    }

    /**
     * Le dossier visé par la requête.
     *
     * `entreprise_liee` est posé par le filtre `cle.entreprise` depuis la clé
     * d'en-tête, et c'est désormais la seule source.
     *
     * Les deux replis sur le corps ont été retirés. C'était une **tolérance de
     * transition**, et la plus discrète des quatre : elle ne figurait dans
     * aucun décompte, alors que `revoke` et `verify` passent par ici. Elle
     * laissait l'appelant désigner lui-même le dossier dont il révoque la clé.
     */
    /**
     * Ouvrir le premier exercice comptable du dossier.
     *
     * ─────────────────────────────────────────────────────────────────────
     * Le défaut que cette méthode referme
     * ─────────────────────────────────────────────────────────────────────
     *
     * Le provisionnement créait le dossier, l'administrateur, les catégories de
     * trésorerie et la clé de liaison — **mais aucun exercice**. Or
     * `deverserEcritures()` refuse en 422 (Unprocessable Content — contenu non
     * traitable) tant qu'il n'y en a pas : « Aucun exercice comptable trouvé
     * pour cette entreprise. »
     *
     * Conséquence : la liaison s'affichait active des deux côtés, le référentiel
     * arrivait, et **pas une seule écriture ne pouvait se poser**. Cinq des huit
     * dossiers étaient dans ce cas sans que personne l'ait vu, parce que Selflow
     * marquait l'écriture en échec sans dire pourquoi.
     *
     * Les dates viennent de Selflow, qui tient la période. Les laisser deviner
     * ici rouvrirait le désaccord d'exercice que `desaccordDExercice()` vérifie
     * à chaque déversement : deux exercices disjoints rangeraient les pièces
     * dans la mauvaise année.
     *
     * Sans dates annoncées, on n'invente rien — un exercice comptable est une
     * décision, pas un réglage. Le dossier naît alors sans exercice, comme
     * avant, et le déversement le dira clairement.
     *
     * @param array{debut: string, fin: string, libelle?: string}|null $exercice
     */
    private function ouvrirLExercice(Company $company, ?User $admin, ?array $exercice): void
    {
        if (!is_array($exercice) || empty($exercice['debut']) || empty($exercice['fin'])) {
            Log::info('Liaison Selflow : dossier provisionné sans exercice comptable', [
                'company_id' => $company->id,
                'motif'      => "Selflow n'a annonce aucune periode active. Les ecritures seront refus"
                              . "es tant que l'exercice ne sera pas ouvert.",
            ]);

            return;
        }

        // Un dossier qui vient de naître n'en a pas ; la garde vaut pour le
        // rejeu du provisionnement, qui doit rester idempotent.
        $existant = ExerciceComptable::where('company_id', $company->id)->exists();

        if ($existant) {
            return;
        }

        ExerciceComptable::create([
            'company_id'        => $company->id,
            'parent_company_id' => $company->parent_company_id ?: $company->id,
            'user_id'           => $admin?->id,
            'date_debut'        => $exercice['debut'],
            'date_fin'          => $exercice['fin'],
            // La colonne s'appelle `intitule`, non `libelle` : le nom passé
            // sous le mauvais intitulé n'est pas assignable, il tombait en
            // silence et l'exercice s'affichait sans nom.
            //
            // `??` ne rattraperait que `null` ; un libellé vide passerait tel
            // quel, ce qui revient au même pour qui lit l'écran.
            'intitule'          => filled($exercice['libelle'] ?? null)
                ? $exercice['libelle']
                : ('Exercice ' . substr((string) $exercice['debut'], 0, 4)),
            'is_active'         => true,
        ]);

        Log::info('Liaison Selflow : exercice comptable ouvert', [
            'company_id' => $company->id,
            'du'         => $exercice['debut'],
            'au'         => $exercice['fin'],
        ]);
    }

    private function entrepriseDeLaRequete(Request $request): ?Company
    {
        $entreprise = $request->attributes->get('entreprise_liee');

        return $entreprise instanceof Company ? $entreprise : null;
    }
}
