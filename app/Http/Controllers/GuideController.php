<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Support\GuideWord;
use Barryvdh\DomPDF\Facade\Pdf;

class GuideController extends Controller
{
    /**
     * Chapitres du guide administrateur (identifiant => titre).
     * Doit rester aligné avec resources/views/guides/admin_contenu.blade.php.
     */
    public const CHAPITRES_ADMIN = [
        'demarrage' => '1. Bienvenue et premiers pas',
        'parametrage' => '2. Paramétrer la société',
        'saisie' => '3. Saisir les écritures',
        'scan' => '4. Scan intelligent des pièces',
        'import-export' => '5. Importer et exporter des données',
        'corrections' => '6. Corriger des écritures',
        'etats' => '7. États comptables et financiers',
        'analytique' => '8. Comptabilité analytique',
        'gouvernance' => '9. Gouvernance : équipe, droits et contrôle',
        'mon-espace' => '10. Mon Espace',
        'cloture' => "11. Fin d'exercice et bonnes pratiques",
    ];

    private function verifierAccesAdmin(): void
    {
        if (!Auth::user()->isAdmin() && !Auth::user()->isSuperAdmin()) {
            abort(403, 'Accès non autorisé');
        }
    }

    /**
     * Guide administrateur en PDF paginé (A4, couverture, sommaire, en-têtes et pieds de page).
     */
    public function adminPdf()
    {
        $this->verifierAccesAdmin();

        $pdf = Pdf::loadView('guides.admin_pdf', [
            'chapitres' => self::CHAPITRES_ADMIN,
            'dateEdition' => now()->format('d/m/Y'),
        ])->setPaper('a4');
        $pdf->getDomPDF()->getOptions()->setIsPhpEnabled(true);
        $pdf->render();

        $canvas = $pdf->getDomPDF()->getCanvas();
        $police = $pdf->getDomPDF()->getFontMetrics()->getFont('DejaVu Sans');
        $canvas->page_script(function ($numero, $total, $canvas, $metriques) use ($police) {
            if ($numero === 1) {
                return; // pas d'en-tête ni de pied sur la couverture
            }
            $bleu = [0.12, 0.25, 0.69];
            $gris = [0.39, 0.45, 0.55];
            $canvas->text(42, 24, "Flow Compta — Guide d'utilisation", $police, 8, $bleu);
            $canvas->line(42, 36, 553, 36, $gris, 0.5);
            $canvas->line(42, 806, 553, 806, $gris, 0.5);
            $canvas->text(42, 814, 'Guide administrateur', $police, 8, $gris);
            $canvas->text(500, 814, "Page $numero / $total", $police, 8, $gris);
        });

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="guide-utilisation-flow-compta.pdf"',
        ]);
    }

    /**
     * Guide administrateur au format Word (.docx), produit à partir du même contenu.
     */
    public function adminWord()
    {
        $this->verifierAccesAdmin();

        $html = view('guides.admin_contenu')->render();
        $chemin = (new GuideWord())->generer(
            "Guide d'utilisation — Flow Compta",
            'Guide administrateur — édition du ' . now()->format('d/m/Y'),
            $html
        );

        return response()->download($chemin, 'guide-utilisation-flow-compta.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Redirige vers le guide approprié selon le rôle de l'utilisateur
     */
    public function index()
    {
        $user = Auth::user();

        if ($user->isSuperAdmin()) {
            return redirect()->route('guide.superadmin');
        } elseif ($user->isAdmin()) {
            return redirect()->route('guide.admin');
        } else {
            return redirect()->route('guide.comptable');
        }
    }

    /**
     * Affiche le guide SuperAdmin
     */
    public function superadmin()
    {
        // Vérifier que l'utilisateur est bien SuperAdmin
        if (!Auth::user()->isSuperAdmin()) {
            abort(403, 'Accès non autorisé');
        }

        return view('guides.superadmin', [
            'page_title' => 'Guide d\'utilisation - Super Administrateur'
        ]);
    }

    /**
     * Affiche le guide Admin
     */
    public function admin()
    {
        // Vérifier que l'utilisateur est au moins Admin
        if (!Auth::user()->isAdmin() && !Auth::user()->isSuperAdmin()) {
            abort(403, 'Accès non autorisé');
        }

        return view('guides.admin', [
            'page_title' => 'Guide d\'utilisation - Administrateur',
            'chapitres' => self::CHAPITRES_ADMIN,
        ]);
    }

    /**
     * Affiche le guide Comptable
     */
    public function comptable()
    {
        // Tous les utilisateurs authentifiés peuvent voir le guide comptable
        return view('guides.comptable', [
            'page_title' => 'Guide d\'utilisation - Comptable'
        ]);
    }
}
