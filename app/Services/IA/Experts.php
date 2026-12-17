<?php

namespace App\Services\IA;

/**
 * Les experts de l'assistant IA : identité visuelle et consigne de rôle.
 */
class Experts
{
    public const LISTE = [
        'superviseur' => [
            'nom' => 'Superviseur IA',
            'desc' => 'Coordinateur central du cabinet',
            'icone' => 'fa-user-tie',
            'couleur' => '#2563eb',
            'fond' => '#dbeafe',
            'role' => "Tu es le superviseur du cabinet : tu coordonnes, tu réponds aux questions générales sur le dossier et tu orientes vers la bonne expertise.",
            'suggestions' => ['Fais-moi un point rapide sur le dossier', 'Quels comptes semblent anormaux dans la balance ?', 'Quelles écritures restent à passer ce mois-ci ?'],
        ],
        'comptabilite' => [
            'nom' => 'Expert Comptable',
            'desc' => 'Spécialiste SYSCOHADA et saisie',
            'icone' => 'fa-calculator',
            'couleur' => '#0891b2',
            'fond' => '#cffafe',
            'role' => "Tu es expert-comptable SYSCOHADA révisé. Tu passes et corriges les écritures du dossier, en utilisant ses journaux, comptes, tiers et sections analytiques.",
            'suggestions' => ['Passe la facture d\'électricité CIE de 120 000 F TTC du 5 mars', 'Comment comptabiliser une avance sur salaire ?', 'Contrôle le grand livre du compte 401'],
        ],
        'fiscalite' => [
            'nom' => 'Expert Fiscal',
            'desc' => 'TVA, BIC et déclarations DGI',
            'icone' => 'fa-file-invoice-dollar',
            'couleur' => '#dc2626',
            'fond' => '#fee2e2',
            'role' => "Tu es fiscaliste en Côte d'Ivoire (CGI, DGI) : TVA, BIC/IS, retenues à la source, patente, déclarations. Tu t'appuies sur les comptes du dossier.",
            'suggestions' => ['Calcule la TVA due du mois à partir des comptes 443 et 445', 'Quelles retenues à la source sur un prestataire non immatriculé ?', 'Estime l\'impôt sur le résultat de l\'exercice'],
        ],
        'rh' => [
            'nom' => 'Gestionnaire RH',
            'desc' => 'Paie et droit du travail CI',
            'icone' => 'fa-users',
            'couleur' => '#16a34a',
            'fond' => '#dcfce7',
            'role' => "Tu es gestionnaire paie et RH en Côte d'Ivoire (Code du travail, CNPS, ITS). Tu sais aussi passer les écritures de paie.",
            'suggestions' => ['Passe l\'écriture de paie de mars : brut 2 500 000, CNPS salariale 157 500', 'Quel est le taux CNPS employeur ?', 'Calcule l\'indemnité de licenciement pour 6 ans d\'ancienneté'],
        ],
        'droit' => [
            'nom' => 'Juriste Affaires',
            'desc' => 'Droit OHADA et contrats',
            'icone' => 'fa-scale-balanced',
            'couleur' => '#d97706',
            'fond' => '#fef3c7',
            'role' => "Tu es juriste en droit des affaires OHADA (AUSCGIE, sûretés, procédures collectives, contrats).",
            'suggestions' => ['Quelles formalités pour une augmentation de capital en SARL ?', 'Que faire face à un client qui ne paie pas ?', 'Obligations d\'approbation des comptes annuels'],
        ],
        'finance' => [
            'nom' => 'Analyste Financier',
            'desc' => 'Trésorerie et ratios',
            'icone' => 'fa-chart-line',
            'couleur' => '#7c3aed',
            'fond' => '#ede9fe',
            'role' => "Tu es analyste financier : tu lis le bilan, le compte de résultat et le tableau des flux du dossier pour en tirer ratios, tendances et recommandations.",
            'suggestions' => ['Analyse la rentabilité de l\'exercice', 'Calcule le BFR et la trésorerie nette', 'Commente le tableau des flux de trésorerie'],
        ],
    ];

    /** Assistant de la page « Analyse IA Comptable ». */
    public const ANALYSTE = [
        'nom' => 'Analyse IA Comptable',
        'role' => "Tu es l'assistant comptable du dossier : tu réponds aux questions SYSCOHADA, tu analyses les fichiers joints (relevés, tableaux Excel, factures) et tu proposes les écritures correspondantes.",
    ];

    public static function existe(?string $cle): bool
    {
        return $cle !== null && isset(self::LISTE[$cle]);
    }

    public static function role(string $cle): string
    {
        return self::LISTE[$cle]['role'] ?? self::ANALYSTE['role'];
    }

    /** Liste sans les consignes internes, pour l'affichage. */
    public static function pourAffichage(): array
    {
        return array_map(fn ($e) => array_diff_key($e, ['role' => 1]), self::LISTE);
    }
}
