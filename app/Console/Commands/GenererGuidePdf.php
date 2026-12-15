<?php

namespace App\Console\Commands;

use App\Http\Controllers\GuideController;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

/**
 * Régénère le guide PDF servi par le bouton « Télécharger en PDF » de /guide.
 *
 *   php artisan guide:pdf          (ou : npm run guide:pdf)
 *
 * La vue guides.guide_pdf (même contenu et mêmes styles que la page) est écrite en HTML
 * dans storage/app/guide, puis Chromium la rend via tools/guide-pdf.mjs (Playwright,
 * installé dans le projet ou globalement). Le fichier produit,
 * public/assets/guide/guide-comptaflow.pdf, est commité : à relancer après chaque
 * modification du guide ou de ses captures.
 */
class GenererGuidePdf extends Command
{
    protected $signature = 'guide:pdf {--node=node : Exécutable Node.js à utiliser}';

    protected $description = "Génère le PDF du guide d'utilisation (Chromium via Playwright)";

    public function handle(): int
    {
        $dossier = storage_path('app/guide');
        File::ensureDirectoryExists($dossier);
        $html = $dossier . '/guide-pdf.html';
        $sortie = public_path(GuideController::FICHIER_PDF);
        File::ensureDirectoryExists(dirname($sortie));

        $fichier = fn (string $chemin) => 'file://' . str_replace(' ', '%20', $chemin);

        File::put($html, view('guides.guide_pdf', [
            'parties' => GuideController::PARTIES,
            'chapitres' => GuideController::chapitres(),
            'dateEdition' => now()->format('d/m/Y'),
            'police' => fn (string $f) => $fichier(public_path('assets/guide/fonts/' . $f)),
            'image' => fn (string $nom) => $fichier($this->imagePourPdf($nom, $dossier)),
        ])->render());

        $this->info('Rendu du PDF par Chromium…');
        $process = new Process([$this->option('node'), base_path('tools/guide-pdf.mjs'), $html, $sortie], base_path());
        $process->setTimeout(600);
        $code = $process->run(function ($type, $ligne) {
            $type === Process::ERR ? $this->error(rtrim($ligne)) : $this->line(rtrim($ligne));
        });

        if (!$this->output->isVerbose()) {
            File::deleteDirectory($dossier);
        }

        if ($code !== 0) {
            $this->error("Échec de la génération du PDF (code $code).");

            return self::FAILURE;
        }

        $this->info('Guide PDF à jour : ' . $sortie);

        return self::SUCCESS;
    }

    /**
     * Chromium ré-encode les WebP sans perte dans le PDF (fichier très lourd) mais garde
     * les JPEG tels quels : pour le PDF, chaque capture est donc convertie en JPEG.
     */
    private function imagePourPdf(string $nom, string $dossier): string
    {
        $source = public_path('assets/guide/images/' . $nom);
        if (!function_exists('imagecreatefromwebp') || !str_ends_with($nom, '.webp') || !is_file($source)) {
            return $source;
        }

        File::ensureDirectoryExists($dossier . '/images');
        $jpeg = $dossier . '/images/' . substr($nom, 0, -5) . '.jpg';
        $image = imagecreatefromwebp($source);
        imagejpeg($image, $jpeg, 82);
        imagedestroy($image);

        return $jpeg;
    }
}
