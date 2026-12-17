<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * L'adresse de la pièce justificative d'une écriture, une seule règle pour
 * tous les écrans (24/11/2026).
 *
 * Les pièces déversées par Selflow sont rangées hors du dossier public
 * (`private/justificatifs/<dossier>/…`) et ne se servent que par la route
 * `ecriture.justificatif`, qui vérifie le dossier de la session. La liste des
 * écritures construisait pourtant `asset('justificatifs/' . $chemin)` : une
 * adresse publique qui n'existe pas, d'où le « 404 NOT FOUND ».
 */
final class PieceJustificative
{
    /** Seuls formats acceptés pour une pièce : PDF et images. */
    public const EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];

    /** Taille maximale d'une pièce, en kilo-octets (10 Mo). */
    public const TAILLE_MAX_KO = 10240;

    public const TYPES_MIME = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    /**
     * Règle de validation d'une pièce envoyée : PDF ou image, par le contenu
     * ET par l'extension, 10 Mo au plus. Un .php renommé en .pdf (ou un PDF
     * renommé en .php) est refusé.
     */
    public static function regle(bool $obligatoire = false): array
    {
        return [
            $obligatoire ? 'required' : 'nullable',
            'file',
            'mimes:' . implode(',', self::EXTENSIONS),
            'extensions:' . implode(',', self::EXTENSIONS),
            'max:' . self::TAILLE_MAX_KO,
        ];
    }

    public static function messages(string $champ = 'piece_justificatif'): array
    {
        return [
            $champ . '.file' => "La pièce justificative n'a pas été reçue correctement.",
            $champ . '.mimes' => 'La pièce justificative doit être un PDF ou une image (pdf, jpg, jpeg, png, webp).',
            $champ . '.extensions' => 'La pièce justificative doit être un PDF ou une image (pdf, jpg, jpeg, png, webp).',
            $champ . '.max' => 'La pièce justificative ne doit pas dépasser 10 Mo.',
            $champ . '.uploaded' => "La pièce justificative n'a pas pu être envoyée (10 Mo au plus).",
        ];
    }

    /**
     * Message d'erreur en français si le fichier n'est pas une pièce
     * acceptable, null sinon. Pour les écrans qui ne passent pas par
     * $request->validate().
     */
    public static function erreur(mixed $fichier): ?string
    {
        if ($fichier === null) {
            return null;
        }
        if (!$fichier instanceof UploadedFile) {
            return "La pièce justificative n'a pas été reçue correctement.";
        }

        $validation = Validator::make(
            ['piece_justificatif' => $fichier],
            ['piece_justificatif' => self::regle()],
            self::messages()
        );

        return $validation->fails() ? $validation->errors()->first('piece_justificatif') : null;
    }

    /**
     * Range une pièce envoyée hors du dossier public, dans le dossier de la
     * société, sous un nom aléatoire. Renvoie le chemin à enregistrer en base
     * (`private/justificatifs/<société>/<nom>.<ext>`), servi par la route
     * authentifiée `ecriture.justificatif`.
     *
     * L'extension vient du contenu réel du fichier, jamais du nom envoyé.
     */
    public static function ranger(UploadedFile $fichier, int $companyId): string
    {
        if (($erreur = self::erreur($fichier)) !== null) {
            throw new \InvalidArgumentException($erreur);
        }

        $extension = strtolower((string) $fichier->guessExtension());
        if ($extension === 'jpeg') {
            $extension = 'jpg';
        }
        if (!isset(self::TYPES_MIME[$extension])) {
            throw new \InvalidArgumentException('La pièce justificative doit être un PDF ou une image.');
        }

        $relatif = 'private/justificatifs/' . $companyId;
        $repertoire = storage_path('app/' . $relatif);
        if (!is_dir($repertoire) && !mkdir($repertoire, 0755, true) && !is_dir($repertoire)) {
            throw new \RuntimeException('Impossible de créer le dossier des justificatifs.');
        }

        $nom = Str::random(40) . '.' . $extension;
        $fichier->move($repertoire, $nom);

        return $relatif . '/' . $nom;
    }

    /** Type MIME à renvoyer pour un fichier privé, d'après son extension. */
    public static function typeMime(string $chemin): string
    {
        $extension = strtolower(pathinfo($chemin, PATHINFO_EXTENSION));

        return self::TYPES_MIME[$extension] ?? 'application/pdf';
    }

    public static function url(object $ecriture): ?string
    {
        $chemin = (string) ($ecriture->piece_justificatif ?? '');
        if ($chemin === '') {
            return null;
        }

        if (str_starts_with($chemin, 'private/justificatifs/') && !empty($ecriture->id)) {
            return route('ecriture.justificatif', $ecriture->id);
        }

        if (str_starts_with($chemin, 'http://') || str_starts_with($chemin, 'https://')) {
            return $chemin;
        }

        // Les pièces saisies à la main : `justificatifs/x.pdf` ou `x.pdf`.
        return asset(str_starts_with($chemin, 'justificatifs/') ? $chemin : 'justificatifs/' . $chemin);
    }
}
