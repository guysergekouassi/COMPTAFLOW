<?php

namespace App\Services\IA\Fournisseurs;

use App\Services\IA\ErreurIa;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Socle commun : appel HTTP JSON et classement des erreurs.
 */
abstract class FournisseurHttp implements Fournisseur
{
    public function __construct(
        protected string $modele,
        protected string $cle,
        protected string $libelle,
        protected int $delai = 120,
    ) {
    }

    protected function poster(string $url, array $entetes, array $corps): array
    {
        try {
            $reponse = Http::timeout($this->delai)
                ->connectTimeout(15)
                ->withHeaders($entetes + ['Accept' => 'application/json'])
                ->post($url, $corps);
        } catch (ConnectionException $e) {
            Log::warning('Appel IA : échec réseau', ['fournisseur' => static::class, 'message' => $e->getMessage()]);
            throw ErreurIa::reseau($e->getMessage());
        }

        if ($reponse->failed()) {
            $json = $reponse->json();
            $detail = is_array($json)
                ? (data_get($json, 'error.message') ?? data_get($json, '0.error.message') ?? data_get($json, 'message'))
                : null;
            Log::warning('Appel IA : refus du fournisseur', [
                'fournisseur' => static::class,
                'statut' => $reponse->status(),
                'detail' => is_string($detail) ? mb_substr($detail, 0, 300) : null,
            ]);
            throw ErreurIa::depuisHttp($reponse->status(), $this->libelle, is_string($detail) ? $detail : null);
        }

        $json = $reponse->json();
        if (!is_array($json)) {
            throw ErreurIa::reponseIllisible();
        }

        return $json;
    }

    /** Décode des arguments d'outil (chaîne JSON ou tableau). */
    protected static function arguments($brut): array
    {
        if (is_array($brut)) {
            return $brut;
        }
        if (is_string($brut) && $brut !== '') {
            $d = json_decode($brut, true);
            return is_array($d) ? $d : [];
        }
        return [];
    }
}
