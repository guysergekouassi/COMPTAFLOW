<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

/**
 * Guide d'utilisation de ComptaFlow.
 *
 * Une seule page, publique (accessible sans connexion depuis la landing et la
 * page de connexion, et depuis le menu utilisateur dans l'application).
 * Le bouton « Télécharger en PDF » sert un fichier statique commité,
 * public/assets/guide/guide-comptaflow.pdf, produit par Chromium à partir de la vue
 * guides.guide_pdf : le serveur de production n'a pas besoin de navigateur.
 * Régénération : php artisan guide:pdf (voir app/Console/Commands/GenererGuidePdf.php).
 */
class GuideController extends Controller
{
    /** Fichier PDF servi par le bouton « Télécharger en PDF ». */
    public const FICHIER_PDF = 'assets/guide/guide-comptaflow.pdf';

    /** Nom proposé au téléchargement. */
    public const NOM_PDF = 'Guide-ComptaFlow.pdf';

    /**
     * Parties et chapitres du guide (identifiant d'ancre => titre).
     * Doit rester aligné avec resources/views/guides/partials/contenu.blade.php.
     */
    public const PARTIES = [
        'Démarrer' => [
            'inscription' => "Créer son compte et démarrer l'essai",
            'connexion' => 'Se connecter, mot de passe oublié',
            'interface' => "Se repérer dans l'écran",
            'mon-espace' => 'Mon Espace : choisir sa comptabilité',
        ],
        'Configurer le dossier' => [
            'identification' => "Identifier l'entreprise",
            'exercice' => "Créer et activer l'exercice",
            'plan-comptable' => 'Le plan comptable',
            'plan-tiers' => 'Le plan tiers',
            'journaux' => 'Les journaux',
            'postes-tresorerie' => 'Les postes de trésorerie',
            'analytique' => 'Axes, sections et règles analytiques',
            'reprise' => "Importer la balance d'ouverture et les données",
        ],
        'Travailler au quotidien' => [
            'saisie' => 'Passer une écriture (Nouvelle saisie)',
            'ia' => 'Scan IA, imputation par lot et assistants',
            'consultation' => 'Retrouver, valider et reprendre les écritures',
            'corrections' => 'Corriger des écritures',
            'lettrage' => 'Lettrer les tiers',
            'rapprochement' => 'Rapprocher la banque',
            'immobilisations' => 'Immobilisations et amortissements',
        ],
        'Éditer les états' => [
            'etats-comptables' => 'Balance et grand livre',
            'etats-financiers' => 'Bilan, compte de résultat et TFT',
            'plan-tresorerie' => 'Plan de trésorerie par postes',
            'etats-analytiques' => 'États analytiques',
        ],
        'Liasse fiscale' => [
            'liasse' => 'Liasse fiscale SN / SMT',
            'liasse-n1' => "Exercice N-1 absent : reconstruire l'ouverture",
            'xml-dgi' => 'Fichier XML DGI (e-impots)',
        ],
        'Clôturer et organiser' => [
            'cloture' => "Clôturer l'exercice",
            'equipe' => 'Équipe & accès, habilitations',
            'gouvernance' => 'Tâches, audit, corbeille et annulations',
            'notifications' => 'Notifications et messagerie',
            'abonnement' => "Abonnement, essai et options d'IA",
            'cabinet' => 'Cabinet : plusieurs dossiers',
        ],
        'Aide' => [
            'faq' => 'Questions fréquentes et dépannage',
            'glossaire' => 'Glossaire',
        ],
    ];

    /** Chapitres numérotés à plat : ancre => [numéro, titre, partie]. */
    public static function chapitres(): array
    {
        $liste = [];
        $n = 0;
        foreach (self::PARTIES as $partie => $chapitres) {
            foreach ($chapitres as $ancre => $titre) {
                $liste[$ancre] = [++$n, $titre, $partie];
            }
        }

        return $liste;
    }

    /**
     * Le guide, connecté ou non.
     */
    public function index()
    {
        return view('guides.guide', [
            'parties' => self::PARTIES,
            'chapitres' => self::chapitres(),
            'pdfDisponible' => is_file(public_path(self::FICHIER_PDF)),
            'image' => fn (string $nom) => asset('assets/guide/images/' . $nom),
        ]);
    }

    /**
     * Télécharge le PDF commité (rendu Chromium, fidèle à la page).
     */
    public function telecharger()
    {
        $chemin = public_path(self::FICHIER_PDF);
        abort_unless(is_file($chemin), 404, "Le guide PDF n'est pas encore disponible.");

        return response()->download($chemin, self::NOM_PDF, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * Guide du super administrateur (plateforme), inchangé.
     */
    public function superadmin()
    {
        if (!Auth::user()->isSuperAdmin()) {
            abort(403, 'Accès non autorisé');
        }

        return view('guides.superadmin', [
            'page_title' => 'Guide d\'utilisation - Super Administrateur',
        ]);
    }
}
