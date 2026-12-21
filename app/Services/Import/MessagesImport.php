<?php

namespace App\Services\Import;

/**
 * Les messages d'erreur de l'import, écrits pour la personne qui importe.
 *
 * Chaque message dit quelle ligne, quelle colonne et quelle valeur posent
 * problème, et quoi faire : compléter, corriger ou supprimer la ligne. Les
 * erreurs techniques (base de données, code) sont traduites ici ; leur texte
 * d'origine reste dans le journal du serveur.
 *
 * Le fichier n'a pas besoin de ligne de titres : il commence directement par
 * les données. Une ligne de titres trouvée au milieu des données est signalée.
 */
class MessagesImport
{
    /** Libellés des colonnes, par champ. */
    public const LIBELLES = [
        'numero_de_tiers'      => 'N° tiers',
        'intitule'             => 'Intitulé',
        'type_de_tiers'        => 'Catégorie',
        'compte_general'       => 'Compte collectif',
        'numero_de_compte'     => 'N° de compte',
        'code_journal'         => 'Code journal',
        'type'                 => 'Type',
        'compte_de_tresorerie' => 'Compte de trésorerie',
    ];

    /**
     * Titres de colonnes usuels, comparés à la cellule entière (sans accents,
     * espaces ni ponctuation) : « N° tiers » devient « ntiers ». Une cellule
     * qui contient seulement un de ces mots, sans chiffre, est un titre ; un
     * intitulé comme « SOCIETE GENERALE » n'en est pas un.
     */
    private const TITRES = [
        'numero', 'numerotiers', 'notiers', 'ntiers', 'tiers', 'codetiers', 'compte', 'comptetiers',
        'intitule', 'intituletiers', 'libelle', 'nom', 'nomtiers', 'raisonsociale', 'designation',
        'comptecollectif', 'comptegeneral', 'collectif', 'cptcollectif', 'cptgeneral', 'rattachement',
        'compterattachement', 'categorie', 'type', 'typetiers', 'typedetiers', 'nature', 'qualite',
        'code', 'codejournal', 'journal', 'numerocompte', 'numerodecompte', 'ncompte', 'nocompte',
        'abrege', 'classe', 'sens', 'telephone', 'adresse', 'ville', 'email', 'contribuable', 'ncc',
    ];

    /** Numéro de ligne affiché : la 1re ligne du fichier est la ligne 1. */
    public static function ligne(int $index): int
    {
        return $index + 1;
    }

    /** « colonne B (Intitulé) », ou « colonne Intitulé » si la colonne n'est pas connue. */
    public static function colonne(array $mapping, string $champ): string
    {
        $libelle = self::LIBELLES[$champ] ?? $champ;
        $index = $mapping[$champ] ?? null;
        if ($index === null || $index === '' || !is_numeric($index)) {
            return "colonne $libelle";
        }
        return 'colonne ' . self::lettre((int) $index) . " ($libelle)";
    }

    public static function lettre(int $index): string
    {
        $lettre = '';
        $n = $index + 1;
        while ($n > 0) {
            $m = ($n - 1) % 26;
            $lettre = chr(65 + $m) . $lettre;
            $n = intdiv($n - 1, 26);
        }
        return $lettre;
    }

    /**
     * Vrai si la ligne ressemble à des titres de colonnes : aucun chiffre, et
     * au moins deux cellules qui sont des titres de colonnes usuels.
     */
    public static function estUneLigneDeTitres(array $cellules): bool
    {
        $titres = 0;
        $remplies = 0;
        foreach ($cellules as $cellule) {
            $texte = trim((string) $cellule);
            if ($texte === '') continue;
            $remplies++;
            if (preg_match('/\d/', $texte)) return false;
            $propre = preg_replace('/[^a-z]/', '', strtolower((string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texte)));
            if (in_array($propre, self::TITRES, true)) $titres++;
        }
        return $remplies >= 2 && $titres >= 2;
    }

    /** Les premières cellules d'une ligne, pour la citer dans un message. */
    public static function extrait(array $cellules, int $nombre = 3): string
    {
        $vals = array_slice(array_values(array_filter(
            array_map(fn ($c) => trim((string) $c), $cellules),
            fn ($c) => $c !== ''
        )), 0, $nombre);
        return implode(', ', array_map(fn ($v) => '« ' . mb_strimwidth($v, 0, 30, '…') . ' »', $vals));
    }

    public static function ligneDeTitres(array $cellules, string $quoi = 'les tiers'): string
    {
        return "Cette ligne contient des titres de colonnes (" . self::extrait($cellules) . "), pas des données. "
            . "Le fichier doit commencer directement par $quoi : supprimez cette ligne.";
    }

    /**
     * Traduit une erreur rencontrée à l'enregistrement d'une ligne.
     */
    public static function depuisException(\Throwable $e, int $ligne, array $donnees = []): string
    {
        $m = $e->getMessage();
        $debut = "Ligne $ligne : ";

        // Déjà un message écrit pour l'utilisateur (nos propres exceptions).
        if (!($e instanceof \PDOException) && !($e instanceof \Illuminate\Database\QueryException)
            && !preg_match('/SQLSTATE|Undefined|Call to|must be of type|on null|Exception/i', $m)) {
            return $debut . $m;
        }

        // Doublon : « Duplicate entry 'X' for key '...numero_de_tiers...' ».
        if (preg_match("/Duplicate entry '([^']*)'/i", $m, $x) || preg_match('/UNIQUE constraint failed/i', $m)) {
            $valeur = $x[1] ?? ($donnees['numero_de_tiers'] ?? $donnees['numero_de_compte'] ?? $donnees['code_journal'] ?? '');
            $valeur = preg_replace('/-\d+$/', '', (string) $valeur);
            return $debut . "le numéro « $valeur » existe déjà dans ce dossier. Changez ce numéro ou supprimez la ligne du fichier.";
        }

        // Texte trop long : « Data too long for column 'intitule' ».
        if (preg_match("/Data too long for column '([^']+)'/i", $m, $x)) {
            $libelle = self::LIBELLES[$x[1]] ?? $x[1];
            return $debut . "le texte de la colonne $libelle est trop long. Raccourcissez-le (255 caractères au plus).";
        }

        // Colonne obligatoire vide : « Column 'x' cannot be null » / « NOT NULL constraint failed: t.x ».
        if (preg_match("/Column '([^']+)' cannot be null/i", $m, $x) || preg_match('/NOT NULL constraint failed: \w+\.(\w+)/i', $m, $x)) {
            $libelle = self::LIBELLES[$x[1]] ?? $x[1];
            return $debut . "la colonne $libelle est vide. Complétez-la ou supprimez la ligne du fichier.";
        }

        // Caractères que la base ne sait pas lire (encodage).
        if (preg_match('/Incorrect string value|Malformed UTF-8|invalid byte sequence/i', $m)) {
            return $debut . "certains caractères sont illisibles (accents ou symboles spéciaux). "
                . "Enregistrez le fichier en UTF-8, ou retirez ces caractères, puis réimportez.";
        }

        // Valeur mal formée : « Incorrect integer value », « Invalid datetime format ».
        if (preg_match("/Incorrect (\w+) value: '([^']*)' for column '([^']+)'/i", $m, $x)) {
            $libelle = self::LIBELLES[$x[3]] ?? $x[3];
            return $debut . "la valeur « {$x[2]} » de la colonne $libelle n'est pas au bon format. Corrigez-la ou supprimez la ligne.";
        }

        return $debut . "cette ligne n'a pas pu être enregistrée. Vérifiez qu'elle contient bien les colonnes attendues, "
            . "sans titre ni total, ou supprimez-la du fichier.";
    }

    /** Message d'une erreur qui arrête tout l'import (le détail va au journal). */
    public static function erreurGenerale(int $importId): string
    {
        return "L'import n'a pas pu aller au bout et rien n'a été enregistré. "
            . "Vérifiez que le fichier ne contient que les lignes attendues (sans titres ni totaux), puis relancez. "
            . "Si le problème continue, transmettez le numéro d'import $importId au support.";
    }
}
