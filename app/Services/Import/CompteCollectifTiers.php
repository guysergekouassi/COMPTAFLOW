<?php

namespace App\Services\Import;

use App\Models\PlanComptable;
use App\Scopes\TenantScope;
use Illuminate\Support\Collection;

/**
 * Le compte collectif (classe 4) auquel rattacher un tiers importé.
 *
 * L'aperçu de l'import et l'enregistrement passent tous deux par ici, pour
 * qu'un tiers annoncé « prêt » à l'aperçu soit bien rattaché au même compte à
 * l'enregistrement. Jusqu'ici l'aperçu ne vérifiait pas que le compte existait
 * dans le plan du dossier : il affichait « Tiers prêts » puis l'import tombait
 * sur « Aucun compte collectif de classe 4 trouvé ».
 *
 * Ordre de recherche, toujours dans le plan comptable du dossier :
 *  1. le compte indiqué, par son numéro ou son numéro d'origine ;
 *  2. le premier compte qui commence par les 3 premiers chiffres (401…) ;
 *  3. le compte par défaut du type (401 fournisseur, 411 client), s'il est de
 *     la même famille que le compte indiqué ;
 *  4. le premier compte de la même famille (40…, 41…).
 * Jamais un compte d'une autre famille : un fournisseur n'est pas rattaché à
 * un compte de personnel ou d'État faute de mieux.
 */
class CompteCollectifTiers
{
    /** @var Collection<int, PlanComptable> comptes de classe 4, triés */
    private Collection $comptes;

    public function __construct(iterable $comptes, private int $accountDigits = 8)
    {
        $this->comptes = collect($comptes)
            ->filter(fn ($c) => str_starts_with(strtoupper(trim((string) $c->numero_de_compte)), '4'))
            ->sortBy(fn ($c) => strtoupper(trim((string) $c->numero_de_compte)))
            ->values();
    }

    /** Charge les comptes de classe 4 d'un dossier, quel que soit le contexte. */
    public static function pourLaSociete(int $companyId, int $accountDigits = 8): self
    {
        $comptes = PlanComptable::withoutGlobalScope(TenantScope::class)
            ->where('company_id', $companyId)
            ->where('numero_de_compte', 'like', '4%')
            ->get(['id', 'numero_de_compte', 'intitule', 'numero_original']);

        return new self($comptes, $accountDigits);
    }

    public function aucun(): bool
    {
        return $this->comptes->isEmpty();
    }

    /**
     * @param  array<int, string|null>  $numeros  numéro du fichier (et son numéro d'origine)
     */
    public function trouver(array $numeros, ?string $typeTiers = null): ?PlanComptable
    {
        $numeros = array_values(array_filter(array_map(
            fn ($n) => strtoupper(trim((string) $n)), $numeros
        ), fn ($n) => $n !== ''));

        // 1. Le compte indiqué.
        foreach ($numeros as $n) {
            $exact = $this->comptes->first(fn ($c) =>
                strtoupper(trim((string) $c->numero_de_compte)) === $n
                || strtoupper(trim((string) $c->numero_original)) === $n);
            if ($exact) return $exact;
        }

        $reference = $numeros[0] ?? '';
        $famille = str_starts_with($reference, '4') ? substr($reference, 0, 2) : null;

        // 2. Même début de compte (401…).
        if (str_starts_with($reference, '4') && strlen($reference) >= 3) {
            $proche = $this->commencantPar(substr($reference, 0, 3));
            if ($proche) return $proche;
        }

        // 3. Compte par défaut du type de tiers.
        $defaut = $this->prefixeParDefaut($typeTiers);
        if ($defaut && ($famille === null || str_starts_with($defaut, $famille))) {
            $parDefaut = $this->commencantPar($defaut);
            if ($parDefaut) return $parDefaut;
            $famille ??= substr($defaut, 0, 2);
        }

        // 4. Même famille (40…, 41…).
        return $famille ? $this->commencantPar($famille) : null;
    }

    private function commencantPar(string $prefixe): ?PlanComptable
    {
        return $this->comptes->first(fn ($c) =>
            str_starts_with(strtoupper(trim((string) $c->numero_de_compte)), $prefixe));
    }

    private function prefixeParDefaut(?string $typeTiers): ?string
    {
        $type = mb_strtolower(trim((string) $typeTiers));
        if ($type === '') return null;
        if (str_contains($type, 'fourn') || in_array($type, ['frs', 'four'])) return '401';
        if (str_contains($type, 'client') || in_array($type, ['cli', 'clt'])) return '411';
        if (str_contains($type, 'personnel')) return '42';
        if (str_contains($type, 'cnps') || str_contains($type, 'sociaux')) return '43';
        if (str_contains($type, 'impôt') || str_contains($type, 'impot') || str_contains($type, 'état') || str_contains($type, 'etat')) return '44';
        if (str_contains($type, 'associ')) return '46';
        return null;
    }
}
