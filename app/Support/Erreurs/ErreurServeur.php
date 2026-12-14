<?php

namespace App\Support\Erreurs;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Distinguer une erreur serveur du cours normal des choses, et la décrire.
 *
 * Seules les vraies pannes (celles qui affichent la page 500) sont consignées
 * au journal et envoyées par courriel. Une page introuvable (404), un accès
 * refusé (403), une session expirée (419), un formulaire mal rempli ou une
 * connexion requise suivent leur cours : un robot qui cherche « /wp-admin »
 * ne doit pas remplir la boîte aux lettres de l'équipe.
 */
final class ErreurServeur
{
    /** Exceptions dont Laravel sait déjà quoi faire (jamais des pannes). */
    private const PAS_DES_PANNES = [
        AuthenticationException::class,   // connexion requise
        AuthorizationException::class,    // 403
        ValidationException::class,       // retour au formulaire
        TokenMismatchException::class,    // 419
        ModelNotFoundException::class,    // 404
        HttpResponseException::class,     // réponse déjà écrite
    ];

    /** Cette exception est-elle une erreur serveur à consigner et signaler ? */
    public static function estUne(\Throwable $e): bool
    {
        if ($e instanceof HttpExceptionInterface) {
            // 503 : maintenance (php artisan down), pas une panne.
            return $e->getStatusCode() >= 500 && $e->getStatusCode() !== 503;
        }

        foreach (self::PAS_DES_PANNES as $classe) {
            if ($e instanceof $classe) {
                return false;
            }
        }

        return true;
    }

    /**
     * L'endroit du code de l'application où la panne s'est produite :
     * [fichier relatif, ligne]. Une erreur levée dans le framework (une
     * requête SQL qui échoue lève toujours dans vendor/…/Connection.php) est
     * rattachée à la première ligne de l'application qui l'a provoquée ;
     * sinon toutes les erreurs SQL se confondraient.
     */
    public static function origine(\Throwable $e): array
    {
        $candidats = array_merge(
            [['file' => $e->getFile(), 'line' => $e->getLine()]],
            $e->getTrace()
        );
        foreach ($candidats as $f) {
            $fichier = $f['file'] ?? null;
            if ($fichier && !str_contains($fichier, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR)) {
                return [self::relatif($fichier), (int) ($f['line'] ?? 0)];
            }
        }

        return [self::relatif($e->getFile()), $e->getLine()];
    }

    /** Le fichier (code de l'application), relatif à la racine du projet. */
    public static function fichier(\Throwable $e): string
    {
        return self::origine($e)[0];
    }

    /** La ligne correspondante. */
    public static function ligne(\Throwable $e): int
    {
        return self::origine($e)[1];
    }

    private static function relatif(string $chemin): string
    {
        $base = rtrim(base_path(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        return str_starts_with($chemin, $base) ? substr($chemin, strlen($base)) : $chemin;
    }

    /**
     * Deux occurrences du même défaut (même classe, même fichier, même ligne)
     * ont la même empreinte : elles sont regroupées au journal et ne donnent
     * qu'un courriel par période.
     */
    public static function empreinte(\Throwable $e): string
    {
        [$fichier, $ligne] = self::origine($e);

        return hash('sha256', $e::class . '|' . $fichier . '|' . $ligne);
    }

    /** La référence affichée à l'utilisateur et dans le courriel : CF-AAMMJJ-XXXXXX. */
    public static function reference(\Throwable $e): string
    {
        return 'CF-' . now()->format('ymd') . '-' . strtoupper(substr(self::empreinte($e), 0, 6));
    }

    /** Les premières lignes de la trace, chemins raccourcis. */
    public static function traceCourte(\Throwable $e, int $lignes = 12): string
    {
        $trace = array_slice(explode("\n", $e->getTraceAsString()), 0, $lignes);

        return str_replace(base_path() . DIRECTORY_SEPARATOR, '', implode("\n", $trace));
    }

    /**
     * Le contexte de la panne : requête, utilisateur, entreprise, date.
     * Ne lève jamais d'exception (la session ou la base peuvent être en cause).
     */
    public static function contexte(\Throwable $e, ?Request $requete = null): array
    {
        $c = [
            'reference' => self::reference($e),
            'classe' => $e::class,
            'message' => mb_substr((string) $e->getMessage(), 0, 5000),
            'fichier' => self::fichier($e),
            'ligne' => self::ligne($e),
            'leve_dans' => self::relatif($e->getFile()) . ':' . $e->getLine(),
            'date' => now()->format('d/m/Y H:i:s'),
            'url' => null,
            'methode' => null,
            'ip' => null,
            'user_id' => null,
            'utilisateur' => null,
            'company_id' => null,
            'entreprise' => null,
            'console' => app()->runningInConsole() && !app()->runningUnitTests(),
        ];

        try {
            $requete ??= app()->bound('request') ? app('request') : null;
            if ($requete && !$c['console']) {
                $c['url'] = mb_substr($requete->fullUrl(), 0, 2000);
                $c['methode'] = $requete->method();
                $c['ip'] = $requete->ip();
            } elseif ($c['console']) {
                $c['url'] = 'Console : ' . implode(' ', array_slice($_SERVER['argv'] ?? ['artisan'], 0, 4));
            }
        } catch (\Throwable) {
        }

        try {
            $u = auth()->user();
            if ($u) {
                $c['user_id'] = $u->id;
                $c['utilisateur'] = trim(($u->name ?? '') . ' ' . ($u->last_name ?? '')) . ' <' . ($u->email_adresse ?? '') . '> (' . ($u->role ?? '?') . ')';
                $companyId = null;
                try {
                    $companyId = $requete?->hasSession() ? $requete->session()->get('current_company_id') : null;
                } catch (\Throwable) {
                }
                $c['company_id'] = (int) ($companyId ?: $u->company_id) ?: null;
            }
        } catch (\Throwable) {
        }

        if ($c['company_id']) {
            try {
                $nom = \Illuminate\Support\Facades\DB::table('companies')->where('id', $c['company_id'])->value('company_name');
                $c['entreprise'] = $nom ? $nom . ' (n° ' . $c['company_id'] . ')' : 'n° ' . $c['company_id'];
            } catch (\Throwable) {
                $c['entreprise'] = 'n° ' . $c['company_id'];
            }
        }

        return $c;
    }
}
