<?php

namespace App\Services\Liasse;

use Illuminate\Support\Facades\DB;

/**
 * Contrôles de cohérence de la liasse, comme un expert-comptable les fait
 * avant le dépôt : équilibre, raccordements entre états, notes et états de
 * synthèse, trésorerie, régime et renseignements obligatoires de la DGI.
 *
 * Chaque contrôle : code, titre, statut (ok | ecart | alerte | info),
 * attendu / obtenu (montants), où regarder (page) et ce qui corrige l'écart.
 */
class ControlesLiasse
{
    /** Écart toléré (arrondis au franc). */
    public const TOLERANCE = 1.0;

    /** Seuils du système minimal de trésorerie (AUDCIF art. 13), chiffre d'affaires HT en FCFA. */
    public const SEUILS_SMT = ['negoce' => 60_000_000, 'artisanat' => 40_000_000, 'services' => 30_000_000];

    /**
     * Totaux des notes rapprochés des postes qu'elles détaillent :
     * note => [[n° de ligne du total, état, postes, libellé du total]].
     */
    public const RAPPROCHEMENTS = [
        '4' => [[12, 'actif', ['AQ'], 'Total net des immobilisations financières']],
        '6' => [[10, 'actif', ['BB'], 'Total net des stocks']],
        '7' => [[10, 'actif', ['BI'], 'Total net clients']],
        '8' => [[12, 'actif', ['BJ'], 'Total net autres créances']],
        '9' => [[9, 'actif', ['BQ'], 'Total net titres de placement']],
        '10' => [[8, 'actif', ['BR'], 'Total net valeurs à encaisser']],
        '11' => [[14, 'actif', ['BS'], 'Total net disponibilités']],
        '15A' => [[17, 'passif', ['CL', 'CM'], 'Total subventions et provisions réglementées']],
        '16A' => [[10, 'passif', ['DA'], 'Total emprunts et dettes financières'], [16, 'passif', ['DB'], 'Total dettes de location-acquisition'], [30, 'passif', ['DC'], 'Total provisions pour risques et charges']],
        '17' => [[9, 'passif', ['DJ'], 'Total fournisseurs']],
        '18' => [[17, 'passif', ['DK'], 'Total dettes sociales et fiscales']],
        '19' => [[19, 'passif', ['DM'], 'Total autres dettes']],
        '20' => [[9, 'passif', ['DT'], 'Total banques et crédits de trésorerie']],
        '21' => [[27, 'cr', ['XB'], 'Total chiffre d\'affaires']],
        '22' => [[4, 'cr', ['RA'], 'Total achats de marchandises']],
        '23' => [[7, 'cr', ['RG'], 'Total transports']],
        '24' => [[15, 'cr', ['RH'], 'Total services extérieurs']],
        '25' => [[5, 'cr', ['RI'], 'Total impôts et taxes']],
        '26' => [[10, 'cr', ['RJ'], 'Total autres charges']],
        '27A' => [[8, 'cr', ['RK'], 'Total charges de personnel']],
        '30' => [[8, 'cr', ['RP'], 'Sous-total autres charges HAO'], [18, 'cr', ['TO'], 'Sous-total autres produits HAO']],
    ];

    /**
     * Renseignements exigés par la DGI : champ => [libellé, page, repère sur la page].
     * Le champ est celui de la saisie sur la feuille (un clic sur le contrôle y mène).
     */
    public const OBLIGATOIRES = [
        'ident.denomination' => ['Dénomination sociale', 'GARDE', 'Désignation de l\'entité'],
        'ident.ncc' => ['N° de compte contribuable (NCC)', 'GARDE', 'Désignation de l\'entité'],
        'ident.ntd' => ['N° de télédéclarant (NTD)', 'GARDE', 'Désignation de l\'entité'],
        'ident.adresse' => ['Adresse complète', 'FICHE_R1', 'zone ZL'],
        'ident.centre_depot' => ['Centre de dépôt', 'GARDE', 'Centre de dépôt de'],
        'ident.code_activite' => ['Code activité principale', 'FICHE_R1', 'zone ZI'],
        'ident.activite' => ['Activité principale', 'FICHE_R1', 'zone ZM'],
        'ident.forme_juridique' => ['Forme juridique (code note 36)', 'FICHE_R2', 'zone ZX'],
        'ident.regime_fiscal' => ['Régime fiscal (code note 36)', 'FICHE_R2', 'zone ZY'],
        'ident.signataire' => ['Signataire des états financiers', 'FICHE_R1', 'zone ZT'],
        'ident.qualite_signataire' => ['Qualité du signataire', 'FICHE_R1', 'zone ZU'],
        'saisie.date_signature' => ['Date de signature', 'FICHE_R1', 'zone ZV'],
        'ident.expert_visa' => ['Expert-comptable ayant délivré l\'attestation de visa', 'FICHE_R1', 'zone ZQ'],
        'saisie.nb_exemplaires' => ['Nombre d\'exemplaires déposés', 'GARDE', 'Documents déposés'],
    ];

    public function controler(array $d): array
    {
        $smt = $d['regime'] === 'smt';
        $c = [$this->pieces($d)];
        if ($an = $this->aNouveaux($d)) {
            $c[] = $an;
        }
        $c[] = $this->equilibre($d, $smt);
        $c[] = $this->resultat($d, $smt);
        if ($smt) {
            $c[] = $this->resultatComptable($d);
            $c[] = $this->tresorerieSmt($d);
        } else {
            $c[] = $this->tresorerieTft($d);
            array_push($c, ...$this->immobilisations($d));
            array_push($c, ...$this->notes($d));
        }
        array_push($c, ...$this->regime($d, $smt));
        array_push($c, ...$this->obligatoires($d, $smt));

        return $c;
    }

    /** Synthèse : nombre de contrôles par statut. */
    public static function synthese(array $controles): array
    {
        $s = ['ok' => 0, 'ecart' => 0, 'alerte' => 0, 'info' => 0];
        foreach ($controles as $c) {
            $s[$c['statut']]++;
        }

        return $s;
    }

    private static function ligne(string $code, string $titre, ?float $attendu, ?float $obtenu, string $page, string $ou, string $correction, string $statutEcart = 'ecart', ?string $champ = null): array
    {
        $ecart = $attendu === null || $obtenu === null ? null : round($obtenu - $attendu, 2);

        return [
            'code' => $code, 'titre' => $titre, 'attendu' => $attendu, 'obtenu' => $obtenu, 'ecart' => $ecart,
            'statut' => $ecart === null || abs($ecart) <= self::TOLERANCE ? 'ok' : $statutEcart,
            'page' => $page, 'ou' => $ou, 'correction' => $correction, 'champ' => $champ,
        ];
    }

    private static function net(array $etat, array $refs, string $col = 'net'): float
    {
        return array_sum(array_map(fn ($r) => (float) ($etat[$r][$col] ?? 0), $refs));
    }

    private function equilibre(array $d, bool $smt): array
    {
        if ($smt) {
            // HA est déduit pour équilibrer le bilan SMT : on le rapproche des capitaux propres de la comptabilité.
            $p = $d['bilan']['passif'];
            $comptables = (float) $p['CP']['net'] - (float) $p['CJ']['net'];

            return self::ligne('equilibre', 'Bilan équilibré : capitaux propres hors résultat (HA) = capitaux propres comptables hors résultat', $comptables, (float) $d['smt']['passif']['HA'][2], 'SMT_BILAN',
                'Bilan, ligne HA (capital, réserves, report à nouveau)', 'HA équilibre le bilan : un écart avec les comptes 10 à 15 traduit un résultat de trésorerie (HB) différent du résultat comptable. Voyez le contrôle du résultat ci-dessous.');
        }
        $l = self::ligne('equilibre', 'Bilan équilibré (actif BZ = passif DZ)', (float) $d['bilan']['actif']['BZ']['net'], (float) $d['bilan']['passif']['DZ']['net'], 'BILAN', 'Bilan, lignes BZ et DZ',
            'Vérifiez que la balance est équilibrée et que tous les comptes sont rattachés à un poste du bilan.');
        if (!empty($d['bilan']['nonRattaches'])) {
            $l['statut'] = 'ecart';
            $l['correction'] = 'Comptes non rattachés à un poste : ' . implode(', ', array_slice(array_column($d['bilan']['nonRattaches'], 'numero'), 0, 8)) . '. Reclassez-les dans le plan comptable.';
        }

        return $l;
    }

    private function resultat(array $d, bool $smt): array
    {
        if ($smt) {
            return self::ligne('resultat', 'Résultat du bilan (HB) = résultat du compte de résultat (KZC)', (float) $d['smt']['resultat']['KZC'], (float) $d['smt']['passif']['HB'][2], 'SMT_RESULTAT',
                'Bilan ligne HB et compte de résultat ligne KZC', 'Le résultat du bilan vient de la balance (classes 6 et 7, compte 13) : vérifiez les écritures de détermination du résultat et les variations de stocks.');
        }

        return self::ligne('resultat', 'Résultat du bilan (CJ) = résultat net du compte de résultat (XI)', (float) $d['cr']['XI']['montant'], (float) $d['bilan']['passif']['CJ']['net'], 'RESULTAT',
            'Bilan passif ligne CJ et compte de résultat ligne XI', 'Si le compte 13 est déjà soldé ou si des comptes 6/7 sont hors du compte de résultat, l\'écart apparaît ici : contrôlez le compte 13 et les comptes de gestion non classés.');
    }

    /** SMT : le résultat de trésorerie corrigé (KZC) doit retrouver le résultat de la comptabilité d'engagement. */
    private function resultatComptable(array $d): array
    {
        return self::ligne('resultat_comptable', 'Résultat SMT (KZC) = résultat de la comptabilité (classes 6 et 7)', (float) $d['cr']['XI']['montant'], (float) $d['smt']['resultat']['KZC'], 'SMT_RESULTAT',
            'Compte de résultat SMT, ligne KZC', 'Recettes et dépenses viennent des pièces de caisse et de banque : une vente, un achat ou une charge réglé sans passer par un compte de tiers, ou une écriture de trésorerie sans contrepartie, crée l\'écart. Contrôlez le journal de trésorerie (note 7).', 'alerte');
    }

    /** Chaque pièce doit être équilibrée (débit = crédit). */
    private function pieces(array $d): array
    {
        $rows = DB::table('ecriture_comptables')
            ->where('company_id', $d['entreprise']->id)
            ->where('exercices_comptables_id', $d['exercice']->id)
            ->groupBy('n_saisie')
            ->havingRaw('ABS(SUM(debit) - SUM(credit)) > 0.5')
            ->selectRaw('n_saisie, SUM(debit) - SUM(credit) as ecart')
            ->orderBy('n_saisie')
            ->get();
        $l = self::ligne('pieces', 'Écritures équilibrées pièce par pièce (débit = crédit)', 0.0, (float) $rows->sum('ecart'), '', 'Journaux de l\'exercice',
            '');
        if ($rows->isNotEmpty()) {
            $l['statut'] = 'ecart';
            $l['attendu'] = $l['obtenu'] = $l['ecart'] = null;
            $l['correction'] = $rows->count() . ' pièce(s) déséquilibrée(s) : ' . $rows->take(6)->pluck('n_saisie')->implode(', ') . ($rows->count() > 6 ? '…' : '')
                . '. Corrigez-les dans la saisie des écritures : tous les états en dépendent (journal de trésorerie, TFT).';
        }

        return $l;
    }

    /**
     * Les à-nouveaux de l'exercice reprennent la trésorerie de clôture de l'exercice précédent.
     * Sans exercice N-1 : la colonne N-1 reconstruite doit correspondre aux à-nouveaux
     * actuels ; si elle n'existe pas, le point est signalé (ZA et bilan N-1 à zéro).
     */
    private function aNouveaux(array $d): ?array
    {
        $page = $d['regime'] === 'smt' ? 'SMT_BILAN' : 'TFT';
        $n1 = $d['n1'] ?? ['etat' => $d['bilanN1'] ? 'exercice' : 'absent', 'an' => null];
        $fmt = fn ($v) => number_format((float) $v, 0, ',', ' ');

        if ($n1['etat'] === 'reconstruit') {
            $rec = $n1['reconstruction'];
            $an = $n1['an'];
            $l = self::ligne('a_nouveaux', 'À-nouveaux : trésorerie d\'ouverture N = trésorerie du N-1 reconstruit le ' . $rec['le']->format('d/m/Y'), $rec['tresorerie'], (float) $an['tresorerie'], $page,
                'Comptes 50 à 58 des à-nouveaux ; ' . ($d['regime'] === 'smt' ? 'note 7 (trésorerie d\'ouverture)' : 'TFT ligne ZA'), 'Les à-nouveaux ont changé depuis la reconstruction : relancez-la (encadré « N-1 reconstruit » en tête de la liasse).');
            if ($l['statut'] === 'ok' && !$n1['a_jour']) {
                $l['statut'] = 'alerte';
                $l['correction'] = 'La trésorerie est inchangée mais d\'autres à-nouveaux ont été modifiés depuis le ' . $rec['le']->format('d/m/Y') . ' : relancez la reconstruction pour mettre à jour la colonne N-1 du bilan.';
            } elseif ($l['statut'] === 'ok') {
                $l['correction'] = '';
            }
            if (!$an['exploitables']) {
                $l['statut'] = 'ecart';
                $l['correction'] = $an['nb_ecritures'] ? 'Les à-nouveaux sont maintenant déséquilibrés (écart ' . $fmt($an['ecart']) . ') : corrigez-les puis relancez la reconstruction, ou annulez-la et importez la balance N-1.'
                    : 'Les à-nouveaux ont été supprimés : annulez la reconstruction ou importez la balance (ou les à-nouveaux) des exercices précédents.';
            }

            return $l;
        }

        if ($n1['etat'] === 'absent') {
            $an = $n1['an'] ?? null;
            $correction = $an && $an['exploitables']
                ? 'Reconstruisez l\'ouverture à partir des à-nouveaux (' . $an['nb_ecritures'] . ' écriture(s) équilibrées) depuis l\'encadré en tête de la liasse, ou importez la balance de l\'exercice précédent.'
                : ($an && $an['nb_ecritures'] ? 'Les à-nouveaux de l\'exercice sont déséquilibrés (écart ' . $fmt($an['ecart']) . ') : la reconstruction n\'est pas fiable. Importez la balance (ou les à-nouveaux) des exercices précédents.'
                    : 'Aucun à-nouveau dans l\'exercice : importez la balance (ou les à-nouveaux) des exercices précédents.');

            return ['code' => 'a_nouveaux', 'titre' => 'Exercice N-1 absent : bilan N-1 et trésorerie d\'ouverture du TFT (ZA) à zéro', 'statut' => 'alerte',
                'attendu' => null, 'obtenu' => null, 'ecart' => null, 'page' => $page, 'ou' => 'Colonnes N-1 du bilan ; TFT ligne ZA et variations du BFR', 'correction' => $correction, 'champ' => null];
        }

        if (!$d['bilanN1']) {
            return null;
        }
        $ouverture = 0.0;
        foreach (['52', '53', '54', '55', '56', '57', '58'] as $p) {
            foreach ($d['balance'] as $num => $a) {
                if (str_starts_with((string) $num, $p)) {
                    $ouverture += (float) $a['solde'];
                }
            }
            $ouverture -= $d['mvt']($p, 'debit') - $d['mvt']($p, 'credit');
        }
        $cloture = (float) $d['bilanN1']['actif']['BT']['net'] - (float) $d['bilanN1']['passif']['DT']['net'];

        return self::ligne('a_nouveaux', 'À-nouveaux : trésorerie d\'ouverture N = trésorerie de clôture N-1', $cloture, $ouverture, $page,
            'Comptes 52 à 58 (écritures d\'à-nouveaux) ; TFT ligne ZA', 'Les à-nouveaux de l\'exercice ne reprennent pas le bilan de clôture N-1 : générez ou corrigez les reports à nouveau (clôture de l\'exercice précédent), sinon le TFT et la note 7 ne se raccordent pas.');
    }

    private function tresorerieTft(array $d): array
    {
        $tft = $d['tft'];
        $l = self::ligne('tresorerie', 'Trésorerie de clôture du TFT (ZH) = trésorerie actif − trésorerie passif du bilan (BT − DT)', (float) $tft['controle'], (float) $tft['lignes']['ZH'], 'TFT',
            'Tableau des flux, ligne ZH', 'Le TFT part de la trésorerie N-1 (ZA) : vérifiez le bilan N-1, puis les lignes d\'investissement et de financement saisies (FF à FQ, en bleu sur le tableau).');
        $etat = $d['n1']['etat'] ?? ($d['bilanN1'] ? 'exercice' : 'absent');
        if ($etat === 'reconstruit') {
            $l['ou'] .= ' (ZA : N-1 reconstruit à partir des à-nouveaux le ' . $d['n1']['reconstruction']['le']->format('d/m/Y') . ')';
            if ($l['statut'] !== 'ok') {
                $l['correction'] .= ' Le bilan N-1 vient des à-nouveaux : si les à-nouveaux ont changé, relancez la reconstruction.';
            }
        } elseif ($etat === 'absent' && $l['statut'] !== 'ok') {
            $l['correction'] .= ' Sans exercice précédent, ZA est à zéro : reconstruisez l\'ouverture à partir des à-nouveaux ou importez la balance N-1.';
        }

        return $l;
    }

    /** Note 3A / 3C raccordées au bilan et aux dotations du compte de résultat. */
    private function immobilisations(array $d): array
    {
        $a = $d['bilan']['actif'];
        $out = [];
        $brut = self::net($a, ['AD', 'AI', 'AP', 'AQ'], 'brut');
        $out[] = self::ligne('note_3a', 'Note 3A : immobilisations brutes à la clôture = actif immobilisé brut du bilan (AZ)', $brut, (float) ($d['notes']['3A']['total']['d'] ?? 0), 'NOTE_3A',
            'Note 3A, colonne « montant brut à la clôture », ligne total', 'Un écart signale des comptes 20 à 27 absents du tableau : vérifiez les numéros de compte des immobilisations (sous-comptes non standards).');

        $depreciations = NotesLiasse::montant($d['balance'], ['291', '292', '293', '294', '2919'], 'CD');
        $amort = self::net($a, ['AD', 'AI'], 'amort') - $depreciations;
        $out[] = self::ligne('note_3c', 'Note 3C : amortissements cumulés = amortissements de l\'actif (AD + AI, hors dépréciations 29)', $amort, (float) ($d['notes']['3C']['total']['d'] ?? 0), 'NOTE_3C',
            'Note 3C, colonne « cumul à la clôture »', 'Vérifiez que les amortissements sont aux comptes 281 à 284 et les dépréciations aux comptes 29.');

        $dotations = NotesLiasse::montant($d['balance'], ['6812', '6813'], 'DC');
        $out[] = self::ligne('dotations', 'Note 3C : dotations de l\'exercice = dotations aux amortissements du compte de résultat (comptes 6812 et 6813)', $dotations, (float) ($d['notes']['3C']['total']['b'] ?? 0), 'NOTE_3C',
            'Note 3C, colonne « augmentations : dotations » ; compte de résultat ligne RL', 'Une dotation passée sans le compte 28 correspondant (ou l\'inverse) crée l\'écart : contrôlez l\'écriture de dotation (débit 681x, crédit 28x).', 'alerte');

        return $out;
    }

    /** Totaux des notes imprimées = postes du bilan et du compte de résultat qu'elles détaillent. */
    private function notes(array $d): array
    {
        $out = [];
        foreach (self::RAPPROCHEMENTS as $note => $liste) {
            $note = (string) $note;
            $n = $d['notes'][$note] ?? null;
            if (!$n || !in_array($note, $d['notesImprimees'], true)) {
                continue;
            }
            foreach ($liste as [$i, $etat, $refs, $lib]) {
                $total = (float) ($n['lignes'][$i]['n'] ?? 0);
                $poste = $etat === 'cr'
                    ? array_sum(array_map(fn ($r) => (float) ($d['cr'][$r]['montant'] ?? 0), $refs))
                    : self::net($d['bilan'][$etat], $refs);
                if ($etat === 'cr') {
                    // Charges en négatif au compte de résultat : on compare les valeurs absolues.
                    [$total, $poste] = [abs($total), abs($poste)];
                }
                $page = $etat === 'cr' ? 'RESULTAT' : ($etat === 'actif' ? 'BILAN_ACTIF' : 'BILAN_PASSIF');
                $out[] = self::ligne('note_' . strtolower($note) . '_' . $i, 'Note ' . $note . ' : ' . mb_strtolower($lib) . ' = ' . ($etat === 'cr' ? 'compte de résultat' : 'bilan') . ' ' . implode(' + ', $refs), $poste, $total, 'NOTE_' . $note,
                    'Note ' . $note . ' (ligne « ' . $lib . ' ») et ' . ($etat === 'cr' ? 'compte de résultat' : 'bilan') . ' ligne ' . implode(' + ', $refs),
                    'Les deux sont calculés depuis la balance : un écart vient d\'un compte rangé sur un autre poste (préfixe non prévu par la note). Vérifiez les sous-comptes concernés ; la note ' . $note . ' liste ses comptes ligne par ligne.', 'alerte');
            }
        }

        return $out;
    }

    /** Note 7 SMT : recettes − dépenses du journal de trésorerie = variation de la trésorerie (caisse et banques). */
    private function tresorerieSmt(array $d): array
    {
        $mvt = $d['mvt'];
        $variation = 0.0;
        foreach (['52', '53', '54', '55', '57', '58'] as $p) {
            $variation += $mvt($p, 'debit') - $mvt($p, 'credit');
        }
        $journal = $d['smt']['journal'];
        $solde = array_sum(array_column($journal, 'recette')) - array_sum(array_column($journal, 'depense'));

        return self::ligne('note7', 'Note 7 : recettes − dépenses du journal de trésorerie = variation de la trésorerie de l\'exercice', $variation, $solde, 'SMT_NOTE_7',
            'Journal de trésorerie (note 7) et comptes 52 à 58', 'Une pièce de trésorerie sans contrepartie (ou déséquilibrée) n\'entre pas dans le journal : contrôlez les pièces de caisse et de banque de l\'exercice.');
    }

    /** Régime déclaré et chiffre d'affaires. */
    private function regime(array $d, bool $smt): array
    {
        $ca = abs((float) ($d['cr']['XB']['montant'] ?? 0));
        $code = (string) ($d['ident']['regime_fiscal'] ?? '');
        $fmt = fn ($v) => number_format($v, 0, ',', ' ');
        $out = [];
        $base = ['code' => 'regime', 'attendu' => null, 'obtenu' => $ca, 'ecart' => null, 'page' => 'FICHE_R2', 'ou' => 'Fiche R2, zone ZY (régime fiscal) ; compte de résultat ligne XB', 'champ' => 'ident.regime_fiscal'];
        if ($smt && $ca > self::SEUILS_SMT['negoce']) {
            $out[] = $base + ['titre' => 'Chiffre d\'affaires compatible avec le système minimal de trésorerie', 'statut' => 'ecart',
                'correction' => 'Chiffre d\'affaires de ' . $fmt($ca) . ' FCFA : au-delà de 60 millions (négoce), le SMT n\'est plus permis (AUDCIF art. 13). Passez au système normal (régime fiscal 1 ou 2 dans la fiche R2).'];
        } elseif ($smt && $ca > self::SEUILS_SMT['services']) {
            $out[] = $base + ['titre' => 'Chiffre d\'affaires compatible avec le système minimal de trésorerie', 'statut' => 'alerte',
                'correction' => 'Chiffre d\'affaires de ' . $fmt($ca) . ' FCFA : le SMT est limité à 30 millions pour les services et 40 millions pour l\'artisanat. Vérifiez la nature de l\'activité (seuil de 60 millions pour le négoce).'];
        } elseif (!$smt && $ca > 0 && $ca <= self::SEUILS_SMT['services']) {
            $out[] = $base + ['titre' => 'Système normal pour un petit chiffre d\'affaires', 'statut' => 'info',
                'correction' => 'Chiffre d\'affaires de ' . $fmt($ca) . ' FCFA : l\'entité pourrait relever du système minimal de trésorerie. Le système normal reste possible : rien à corriger si c\'est un choix.'];
        } else {
            $out[] = $base + ['titre' => 'Régime ' . ($smt ? 'SMT' : 'SN') . ' cohérent avec le chiffre d\'affaires (' . $fmt($ca) . ' FCFA)', 'statut' => 'ok', 'correction' => ''];
        }
        if (in_array($code, ['1', '2'], true) && $smt || in_array($code, ['3', '4'], true) && !$smt) {
            // Régime fiscal : 1 réel normal, 2 réel simplifié (système normal), 3 synthétique, 4 forfait (SMT possible).
            $out[] = ['code' => 'regime_liasse'] + $base + ['titre' => 'Liasse conforme au régime fiscal déclaré', 'statut' => 'ecart',
                'correction' => 'Le régime fiscal ' . $code . ' (' . (IdentificationEntreprise::REGIMES[$code] ?? '') . ') appelle la liasse ' . ($smt ? 'du système normal' : 'du système minimal de trésorerie') . '.'];
        }

        return $out;
    }

    /** Renseignements obligatoires de la DGI encore vides. */
    private function obligatoires(array $d, bool $smt): array
    {
        $id = $d['ident'];
        $out = [];
        $vide = fn ($v) => $v === null || trim((string) $v) === '';
        foreach (self::OBLIGATOIRES as $champ => [$lib, $page, $repere]) {
            [$src, $cle] = explode('.', $champ, 2);
            if ($smt && $cle === 'expert_visa') {
                continue; // Le visa de l'expert-comptable n'est exigé que pour le système normal.
            }
            $v = $src === 'ident' ? ($id[$cle] ?? null) : ($d['saisies'][$cle] ?? null);
            if ($vide($v)) {
                $out[] = ['code' => 'manque_' . $cle, 'titre' => 'À renseigner : ' . $lib, 'statut' => 'ecart', 'attendu' => null, 'obtenu' => null, 'ecart' => null,
                    'page' => $page, 'ou' => $repere, 'correction' => 'Cliquez sur la zone surlignée de la page et saisissez la valeur ; elle est enregistrée automatiquement.', 'champ' => $champ];
            }
        }
        if (!$id['dirigeants']) {
            $out[] = ['code' => 'manque_dirigeants', 'titre' => 'À renseigner : au moins un dirigeant (fiche R3)', 'statut' => 'ecart', 'attendu' => null, 'obtenu' => null, 'ecart' => null,
                'page' => 'FICHE_R3', 'ou' => 'Fiche R3, tableau des dirigeants', 'correction' => 'Saisissez le nom, la qualité et le NIF du dirigeant sur la première ligne du tableau.', 'champ' => 'ident.dirigeants.0.nom'];
        }
        if (!$smt && abs((float) ($d['cr']['RK']['montant'] ?? 0)) >= 0.5 && !array_sum($d['notes']['27B']['totEff'] ?? [])) {
            $out[] = ['code' => 'manque_effectifs', 'titre' => 'Note 27B : effectifs à renseigner (des charges de personnel sont comptabilisées)', 'statut' => 'alerte', 'attendu' => null, 'obtenu' => null, 'ecart' => null,
                'page' => 'NOTE_27B', 'ou' => 'Note 27B, tableau des effectifs', 'correction' => 'Saisissez les effectifs par qualification dans les cases bleues de la note 27B.', 'champ' => 'saisie.effectifs.eff.a.nm'];
        }

        return $out;
    }
}
