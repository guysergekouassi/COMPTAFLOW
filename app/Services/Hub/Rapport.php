<?php

namespace App\Services\Hub;

/**
 * La forme commune des rapports du Hub (voir CONTRAT-RAPPORTS.md) : colonnes,
 * lignes, indicateurs. Montants en francs entiers, jamais de chaîne formatée.
 */
final class Rapport
{
    public static function colonne(string $cle, string $libelle, string $format = 'texte'): array
    {
        return ['cle' => $cle, 'libelle' => $libelle, 'format' => $format];
    }

    public static function ligne(string $type, int $niveau, array $valeurs): array
    {
        return ['type' => $type, 'niveau' => $niveau, 'valeurs' => $valeurs];
    }

    public static function indicateur(string $libelle, $valeur, string $format = 'montant', ?string $detail = null): array
    {
        return ['libelle' => $libelle, 'valeur' => $format === 'montant' ? self::fcfa($valeur) : $valeur, 'format' => $format, 'detail' => $detail];
    }

    /** Montant en francs entiers ; null reste null. */
    public static function fcfa($montant): ?int
    {
        if ($montant === null) {
            return null;
        }
        $v = (int) round((float) $montant);

        return $v === 0 ? 0 : $v; // pas de « -0 »
    }

    /** Partie débitrice / créditrice d'un solde (débit − crédit). */
    public static function sens(float $solde): array
    {
        return [self::fcfa(max(0, $solde)), self::fcfa(max(0, -$solde))];
    }

    public static function reponse(string $cle, string $titre, ContexteRapport $ctx, array $contenu): array
    {
        return array_merge([
            'rapport'        => $cle,
            'titre'          => $titre,
            'sous_titre'     => null,
            'entreprise'     => $ctx->company->company_name ?? null,
            'periode'        => $ctx->periodeCumulee(),
            'unite'          => 'FCFA',
            'indicateurs'    => [],
            'tableaux'       => [],
            'graphiques'     => [],
            'pagination'     => null,
        ], $contenu, [
            'avertissements' => array_values(array_unique($ctx->avertissements)),
        ]);
    }
}
