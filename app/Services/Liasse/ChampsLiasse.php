<?php

namespace App\Services\Liasse;

use App\Models\Company;
use App\Models\ExerciceComptable;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

/**
 * Saisie directe sur les feuilles de la liasse : chaque zone à renseigner porte
 * un nom de champ, enregistré dès la sortie du champ.
 *
 *  - ident.<clé>                 identification fiscale partagée avec les Paramètres
 *                                (ident.denomination = raison sociale de l'entreprise) ;
 *  - ident.<liste>.<n>.<colonne> lignes des banques, dirigeants, administrateurs, associés ;
 *  - saisie.<clé>[.<chemin>]     saisies de l'exercice (dates, textes de la note 2,
 *                                effectifs, note 37, commentaires, cellules du classeur…) ;
 *  - tft.<ligne>                 lignes FF à FQ saisies du tableau des flux ;
 *  - choix.note.<code> / choix.dgi.<code>  note ou état retenu (case A / N/A).
 */
class ChampsLiasse
{
    /** Saisies dont dépend un calcul : la page est recalculée après l'enregistrement. */
    private const RECALCUL = ['effectifs', 'n37_', 'effectif_n1', 'dividende_propose', 'm_', 'activites', 'selection_'];

    public function __construct(private DossierLiasse $dossier, private IdentificationEntreprise $identite) {}

    /**
     * Zone modifiable d'une feuille : texte simple dans le PDF, élément éditable à l'écran.
     * $opt : type (texte|date|ncc|montant|nombre|email|multi), affiche (texte imprimé différent de la valeur), vide.
     */
    public static function editeur(bool $pdf): \Closure
    {
        return function (string $champ, $valeur, string $vide = '', array $opt = []) use ($pdf) {
            $brut = $valeur === null ? '' : (string) $valeur;
            $affiche = array_key_exists('affiche', $opt) ? (string) $opt['affiche'] : $brut;
            $multi = ($opt['type'] ?? '') === 'multi';
            $txt = fn ($t) => $multi ? nl2br(e($t)) : e($t);
            if ($pdf) {
                return new HtmlString(trim($affiche) === '' ? $vide : $txt($affiche));
            }

            return new HtmlString('<span class="lf-ed" contenteditable="plaintext-only" spellcheck="false" tabindex="0"'
                . ' data-champ="' . e($champ) . '" data-vide="' . e($vide) . '" data-type="' . e($opt['type'] ?? 'texte') . '" data-brut="' . e($brut) . '"'
                . ' title="Cliquez pour saisir">' . (trim($affiche) === '' ? '' : $txt($affiche)) . '</span>');
        };
    }

    /**
     * Enregistre un champ. Retour : valeur normalisée, texte à afficher et
     * besoin de recalculer la liasse. ValidationException si le format est faux.
     */
    public function enregistrer(Company $e, ExerciceComptable $ex, string $regime, string $champ, ?string $valeur): array
    {
        $valeur = $valeur === null ? '' : trim(str_replace("\r", '', $valeur));
        if (mb_strlen($valeur) > 5000) {
            $this->refuser('Texte trop long (5 000 caractères au plus).');
        }
        $p = explode('.', $champ);
        if (count($p) < 2 || count($p) > 5 || preg_grep('/^[A-Za-z0-9_ ()\-]{1,60}$/', $p) !== $p) {
            $this->refuser('Champ inconnu.');
        }

        return match ($p[0]) {
            'ident' => $this->identification($e, array_slice($p, 1), $valeur),
            'saisie' => $this->saisie($e, $ex, $regime, array_slice($p, 1), $valeur),
            'tft' => $this->tft($e, $ex, $p[1] ?? '', $valeur),
            'choix' => $this->choix($e, $ex, $regime, $p[1] ?? '', implode('.', array_slice($p, 2)), $valeur),
            default => $this->refuser('Champ inconnu.'),
        };
    }

    private function refuser(string $message): never
    {
        throw ValidationException::withMessages(['valeur' => $message]);
    }

    private function identification(Company $e, array $p, string $v): array
    {
        $cle = $p[0];
        if ($cle === 'denomination') {
            if ($v === '') {
                $this->refuser('La dénomination sociale est obligatoire.');
            }
            $e->forceFill(['company_name' => mb_substr($v, 0, 255)])->save();

            return ['valeur' => $v, 'affiche' => $v, 'recharger' => false];
        }
        if (isset(IdentificationEntreprise::LISTES[$cle])) {
            [$n, $col] = [(int) ($p[1] ?? -1), $p[2] ?? ''];
            if ($n < 0 || $n >= IdentificationEntreprise::MAX_LIGNES[$cle] || !isset(IdentificationEntreprise::LISTES[$cle][$col])) {
                $this->refuser('Ligne inconnue.');
            }
            if ($col === 'nombre') {
                $v = $this->nombre($v);
            }
            if ($col === 'ncc' || $col === 'nif') {
                $v = $this->ncc($v, false);
            }
            $lignes = $this->identite->lire($e)[$cle];
            $avant = count($lignes);
            $lignes = array_pad($lignes, $n + 1, []);
            $lignes[$n][$col] = $v;
            $this->identite->enregistrer($e, [$cle => $lignes]);
            $apres = count($this->identite->lire($e->fresh())[$cle]);

            // Les lignes vides sont retirées : si la position change, la page est relue.
            return ['valeur' => $v, 'affiche' => $v, 'recharger' => $apres !== $avant || $n >= $avant || $col === 'nombre'];
        }
        if (!isset(IdentificationEntreprise::CHAMPS[$cle])) {
            $this->refuser('Champ inconnu.');
        }
        $v = match ($cle) {
            'ncc' => $this->ncc($v, true),
            'email' => $v === '' || filter_var($v, FILTER_VALIDATE_EMAIL) ? $v : $this->refuser('Adresse e-mail invalide.'),
            'capital', 'valeur_nominale' => $this->nombre($v),
            'premiere_annee' => $v === '' || (preg_match('/^(19|20)\d\d$/', $v) && (int) $v <= (int) date('Y')) ? $v : $this->refuser('Année sur 4 chiffres (ex. 2015).'),
            'nb_etab_pays', 'nb_etab_hors' => $v === '' || ctype_digit($v) ? $v : $this->refuser('Nombre entier attendu.'),
            'forme_juridique' => $v === '' || isset(IdentificationEntreprise::FORMES[str_pad($v, 2, '0', STR_PAD_LEFT)]) ? ($v === '' ? '' : str_pad($v, 2, '0', STR_PAD_LEFT)) : $this->refuser('Code forme juridique de la note 36 : 00 à 09.'),
            'regime_fiscal' => $v === '' || isset(IdentificationEntreprise::REGIMES[$v]) ? $v : $this->refuser('Code régime fiscal : 1 (réel normal), 2 (réel simplifié), 3 (synthétique) ou 4 (forfait).'),
            'type_controle' => $v === '' || in_array($v, IdentificationEntreprise::CONTROLES, true) ? $v : $this->refuser('Choisissez : ' . implode(', ', IdentificationEntreprise::CONTROLES) . '.'),
            'ntd' => $v === '' || preg_match('/^[0-9A-Z\- ]{3,20}$/i', $v) ? strtoupper($v) : $this->refuser('N° de télédéclarant : chiffres et lettres uniquement.'),
            default => mb_substr($v, 0, 500),
        };
        $this->identite->enregistrer($e, [$cle => $v]);

        return ['valeur' => $v, 'affiche' => $v, 'recharger' => in_array($cle, ['regime_fiscal', 'capital', 'valeur_nominale'], true)];
    }

    private function saisie(Company $e, ExerciceComptable $ex, string $regime, array $p, string $v): array
    {
        $cle = strtolower($p[0]);
        if (!preg_match('/^[a-z0-9_]{1,60}$/', $cle) || str_starts_with($cle, 'selection_')) {
            $this->refuser('Champ inconnu.');
        }
        $chemin = array_slice($p, 1);
        $feuille = end($p);
        $v = match (true) {
            in_array($cle, ['date_arrete', 'date_signature'], true) => $this->date($v),
            $cle === 'approuve' => in_array($v, ['', 'oui', 'non'], true) ? $v : $this->refuser('Oui ou non.'),
            in_array($cle, ['nb_exemplaires', 'effectif_n1'], true) => $v === '' || ctype_digit($v) ? $v : $this->refuser('Nombre entier attendu.'),
            in_array($cle, ['dividende_propose', 'n37_imf', 'n37_taux'], true), $cle === 'effectifs', $feuille === 'montant' => $this->nombre($v),
            str_starts_with($cle, 'm_') => $this->celluleModele($cle, $v),
            default => $v,
        };
        $s = $this->dossier->lire($e->id, $ex->id, DossierLiasse::PAGE_SAISIES);
        if ($chemin) {
            $j = json_decode((string) ($s[$cle] ?? ''), true);
            $j = is_array($j) ? $j : [];
            if ($cle === 'activites' && !$j) {
                // Première saisie de la fiche R2 : on part des lignes affichées (activité de l'identification).
                $j = $this->dossier->construire($e, $ex, $regime)['activites'];
            }
            $ref = &$j;
            foreach ($chemin as $i => $k) {
                if (!is_array($ref)) {
                    $ref = [];
                }
                if ($i === count($chemin) - 1) {
                    $ref[$k] = $v;
                } else {
                    $ref[$k] ??= [];
                    $ref = &$ref[$k];
                }
            }
            unset($ref);
            $this->dossier->ecrire($e->id, $ex->id, DossierLiasse::PAGE_SAISIES, [$cle => json_encode($j, JSON_UNESCAPED_UNICODE)]);
        } else {
            // Note 2 effacée : le texte reste vide (sans texte, la proposition par défaut est imprimée).
            $stocke = $v === '' && !str_starts_with($cle, 'n2_') ? null : $v;
            $this->dossier->ecrire($e->id, $ex->id, DossierLiasse::PAGE_SAISIES, [$cle => $stocke]);
        }
        $recalcul = false;
        foreach (self::RECALCUL as $r) {
            $recalcul = $recalcul || str_starts_with($cle, $r);
        }

        return ['valeur' => $v, 'affiche' => $v, 'recharger' => $recalcul];
    }

    private function tft(Company $e, ExerciceComptable $ex, string $ref, string $v): array
    {
        if (!in_array($ref, LiasseSyscohada::TFT_SAISIES, true)) {
            $this->refuser('Ligne du tableau des flux non modifiable.');
        }
        $v = $this->nombre($v);
        $this->dossier->ecrire($e->id, $ex->id, DossierLiasse::PAGE_TFT, [$ref => $v === '' ? null : str_replace(' ', '', $v)]);

        return ['valeur' => $v, 'affiche' => $v, 'recharger' => true];
    }

    /** Case A / N/A cochée sur la fiche R4 ou la fiche des états DGI : passe en sélection personnalisée. */
    private function choix(Company $e, ExerciceComptable $ex, string $regime, string $type, string $code, string $v): array
    {
        $liste = match ($type) {
            'note' => DossierLiasse::notesSelectionnables($regime),
            'dgi' => DossierLiasse::etatsSelectionnables($regime),
            default => [],
        };
        if (!in_array($code, $liste, true) || !in_array($v, ['A', 'NA'], true)) {
            $this->refuser('Cette ligne ne peut pas être cochée.');
        }
        $d = $this->dossier->construire($e, $ex, $regime);
        $sel = ['mode' => 'perso', 'notes' => $d['notesImprimees'], 'dgi' => $d['dgiRetenus']];
        $k = $type === 'note' ? 'notes' : 'dgi';
        $sel[$k] = array_values(array_diff($sel[$k], [$code]));
        if ($v === 'A') {
            $sel[$k][] = $code;
        }
        $this->dossier->ecrire($e->id, $ex->id, DossierLiasse::PAGE_SAISIES, ['selection_' . $regime => json_encode($sel, JSON_UNESCAPED_UNICODE)]);

        return ['valeur' => $v, 'affiche' => $v, 'recharger' => true];
    }

    // ─── Formats ──────────────────────────────────────────────────────────

    /** NCC ivoirien : 7 chiffres et une lettre (ex. 1216629H), espaces et tirets ignorés. */
    public function ncc(string $v, bool $strict): string
    {
        if ($v === '') {
            return '';
        }
        $n = strtoupper(preg_replace('/[\s\-.]/', '', $v));
        if (preg_match('/^\d{7}[A-Z]$/', $n)) {
            return $n;
        }
        if ($strict) {
            $this->refuser('NCC invalide : 7 chiffres suivis d\'une lettre (ex. 1216629H).');
        }

        return mb_substr($v, 0, 30);
    }

    public function date(string $v): string
    {
        if ($v === '') {
            return '';
        }
        if (preg_match('#^(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{4})$#', $v, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%02d/%02d/%04d', $m[1], $m[2], $m[3]);
        }
        $this->refuser('Date au format jj/mm/aaaa.');
    }

    public function nombre(string $v): string
    {
        if ($v === '') {
            return '';
        }
        $n = str_replace([' ', "\u{00a0}", "\u{202f}", ','], ['', '', '', '.'], $v);
        $n = rtrim($n, '%');
        if (!is_numeric($n)) {
            $this->refuser('Montant ou nombre attendu.');
        }

        return (string) (floor((float) $n) == (float) $n ? (int) $n : (float) $n);
    }

    /** Cellule du classeur modèle : nombre si la saisie en a l'air, texte sinon (commentaires). */
    private function celluleModele(string $cle, string $v): string
    {
        if (!preg_match('/^m_([a-z0-9_]+)_([a-z]{1,3}\d{1,3})$/', $cle, $m)) {
            $this->refuser('Cellule inconnue.');
        }
        $n = str_replace([' ', "\u{00a0}", ','], ['', '', '.'], $v);

        return $v !== '' && is_numeric($n) ? (string) (float) $n : $v;
    }
}
