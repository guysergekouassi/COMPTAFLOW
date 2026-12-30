<?php
// use Illuminate\Support\Facades\Artisan;
// Route::get('/config-clear', function() {
//     Artisan::call('config:clear');
//     Artisan::call('cache:clear');
//     return "Configuration videe !";
// });
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\BalanceController;
use App\Http\Controllers\BalanceTiersController;
use App\Http\Controllers\CompanyController;

use App\Http\Controllers\JournauxSaisisController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Auth\CgaController;
use App\Http\Controllers\PlanComptableController;
use App\Http\Controllers\PlanComptableEcritureController;
use App\Http\Controllers\PlanTiersEcritureController;
use App\Http\Controllers\PlanTiersController;
use App\Http\Controllers\CodeJournalController;
use App\Http\Controllers\EcritureComptableController;
use App\Http\Controllers\EcritureComptableGroupesController;
use App\Http\Controllers\PlanComptableEcritureGroupesController;
use App\Http\Controllers\PlanTiersEcritureGroupesController;
use App\Http\Controllers\ExerciceComptableController;
use App\Http\Controllers\GrandLivreController;
use App\Http\Controllers\GrandLivreTiersController;
use App\Http\Controllers\FluxTresorerieController;
use App\Http\Controllers\RapprochementBancaireController;
use Maatwebsite\Excel\Facades\Excel;
use App\Http\Controllers\TresorerieContro\TresorerieController;
// Contrôleurs Super Admin (l'import était correct, mais la duplication posait problème)
// use App\Http\Controllers\Super\SuperAdminCompanyController;
use App\Http\Controllers\Super\SuperAdminDashboardController;
 use App\Http\Controllers\Super\SuperAdminCompanyController;
use App\Http\Controllers\ComptaAccountController;
use App\Http\Controllers\CompanyAccessController;
use App\Http\Controllers\ComptaDashboardController;
use App\Http\Controllers\AccountingSwitchController;
use App\Http\Controllers\Compte\PosteTresorController;
use App\Http\Controllers\ReportingController;
use App\Http\Controllers\ImmobilisationController;
use App\Http\Controllers\Analytique\AxeAnalytiqueController;
use App\Http\Controllers\Analytique\SectionAnalytiqueController;
use App\Http\Controllers\Analytique\AnalyticalReportController;
use App\Http\Controllers\Analytique\VentilationController;

use App\Http\Controllers\GeminiController;
use App\Http\Controllers\IaController;
use Illuminate\Support\Facades\Http;

// ⚠️ Routes IA déplacées dans le groupe auth (voir ci-dessous)
// Les routes standalone et de test ont été supprimées pour des raisons de sécurité.



















// **********************************************
// ROUTES PUBLIQUES / AUTHENTIFICATION
// **********************************************

// Landing Page & Inscription
Route::get('/', [LandingController::class, 'index'])->name('landing.index');
Route::get('/inscription', [LandingController::class, 'pricing'])->name('landing.pricing');
Route::get('/inscription/formulaire/{type}', [LandingController::class, 'registerForm'])->name('landing.register_form');
Route::post('/inscription/submit', [LandingController::class, 'registerSubmit'])->name('landing.register_submit');

// Pages légales publiques : une seule page, deux ancres (#confidentialite et #cgu).
Route::get('/confidentialite', [LandingController::class, 'confidentialite'])->name('landing.confidentialite');
Route::get('/conditions-utilisation', [LandingController::class, 'conditions'])->name('landing.conditions');
// Guide d'utilisation : public (landing, connexion) et dans l'application.
// Le PDF est un fichier statique : le manuel de l'utilisateur.
Route::get('/guide', [App\Http\Controllers\GuideController::class, 'index'])->name('guide.index');
Route::get('/guide/telecharger', [App\Http\Controllers\GuideController::class, 'telecharger'])->name('guide.telecharger');
// Anciennes adresses des guides par rôle
Route::permanentRedirect('/guide/admin', '/guide')->name('guide.admin');
Route::permanentRedirect('/guide/comptable', '/guide')->name('guide.comptable');
Route::permanentRedirect('/guide/admin/word', '/guide')->name('guide.admin.word');
Route::permanentRedirect('/guide/admin/pdf', '/guide/telecharger')->name('guide.admin.pdf');

Route::get('/login', function () {
    return view('login');
})->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');

Route::get('/cga_connect/{userId}', [CgaController::class, 'connexion'])
    ->whereNumber('userId')
    ->middleware('signed')
    ->name('cga.connect');

Route::post('/login/company', [AuthController::class, 'loginCompany'])->name('login.company');

// Mot de passe oublié : demande d'un lien par email, puis nouveau mot de passe.
// Le contrôleur limite finement (IP, adresse) ; throttle en filet de sécurité.
Route::get('/mot-de-passe/oublie', [\App\Http\Controllers\Auth\MotDePasseOublieController::class, 'demande'])
    ->name('password.request');
Route::post('/mot-de-passe/oublie', [\App\Http\Controllers\Auth\MotDePasseOublieController::class, 'envoyer'])
    ->middleware('throttle:20,1')->name('password.email');
Route::get('/mot-de-passe/reinitialiser/{token}', [\App\Http\Controllers\Auth\MotDePasseOublieController::class, 'formulaire'])
    ->name('password.reset');
Route::post('/mot-de-passe/reinitialiser', [\App\Http\Controllers\Auth\MotDePasseOublieController::class, 'reinitialiser'])
    ->middleware('throttle:20,1')->name('password.update');

// L'activation d'un compte ouvert par `companies/provision`.
//
// Selflow ne transmet aucun mot de passe — l'ancienne route
// `register-enterprise` faisait choisir par le superadministrateur Selflow le
// mot de passe du compte d'un client, et le transportait en clair dans le corps
// de la requête. Le titulaire choisit désormais le sien ici, depuis un lien
// envoyé à son adresse.
Route::get('/activation/{jeton}', [\App\Http\Controllers\ActivationCompteController::class, 'formulaire'])
    ->name('activation.formulaire');
Route::post('/activation/{jeton}', [\App\Http\Controllers\ActivationCompteController::class, 'enregistrer'])
    ->name('activation.enregistrer');

// Routes Google OAuth (Socialite)
// ⚠️ IMPORTANT : le callback DOIT être déclaré AVANT la route dynamique {type}
// pour éviter que Laravel ne capture 'callback' comme valeur de {type}
Route::get('/auth/google/callback', [App\Http\Controllers\GoogleAuthController::class, 'handleGoogleCallback'])->name('google.callback');
// Adresse de retour courte : c'est celle que le serveur de production déclare
// (GOOGLE_REDIRECT_URI) et que la console Google accepte. Sans elle, Google
// renvoyait sur une page 404 après le choix du compte (17/12/2026).
Route::get('/auth/callback', [App\Http\Controllers\GoogleAuthController::class, 'handleGoogleCallback'])->name('google.callback.court');
Route::get('/auth/google/{type}', [App\Http\Controllers\GoogleAuthController::class, 'redirectToGoogle'])->name('google.redirect');

// Suite d'une inscription par Google : nom de l'entreprise, puis choix du pack,
// puis ouverture du compte avec son essai gratuit (comme le formulaire classique).
Route::get('/inscription/google/entreprise', [App\Http\Controllers\InscriptionGoogleController::class, 'entreprise'])->name('inscription.google.entreprise');
Route::post('/inscription/google/entreprise', [App\Http\Controllers\InscriptionGoogleController::class, 'enregistrerEntreprise'])->middleware('throttle:20,1')->name('inscription.google.entreprise.enregistrer');
Route::get('/inscription/google/pack', [App\Http\Controllers\InscriptionGoogleController::class, 'pack'])->name('inscription.google.pack');
Route::post('/inscription/google/pack', [App\Http\Controllers\InscriptionGoogleController::class, 'choisirPack'])->middleware('throttle:10,1')->name('inscription.google.pack.choisir');

// **********************************************
// ROUTES DE L'ESPACE COMPTABLE (MIDDLEWARE 'auth' uniquement)
// **********************************************
// Jeton anti-rejeu frais, et etat de la session.
//
// Hors du groupe « auth » a dessein : deconnectee, la route repondrait par une
// redirection vers la page de connexion, et la page appelante ne saurait pas
// distinguer une session finie d'une coupure reseau. Elle repond donc toujours
// en JSON, avec connecte a false le cas echeant.
Route::get('/jeton-csrf', fn () => response()->json([
    'token' => csrf_token(),
    'connecte' => auth()->check(),
]))->name('jeton.csrf');

Route::middleware(['auth'])->group(function () {
    Route::get('/mon-espace', [App\Http\Controllers\AccountantSpaceController::class, 'index'])->name('accountant.space');
    Route::post('/mon-espace/company', [App\Http\Controllers\AccountantSpaceController::class, 'storeCompany'])->name('accountant.space.company.store');
    Route::post('/mon-espace/assign', [App\Http\Controllers\AccountantSpaceController::class, 'assignUser'])->name('accountant.space.assign');
    Route::post('/mon-espace/remove-user', [App\Http\Controllers\AccountantSpaceController::class, 'removeUser'])->name('accountant.space.remove_user');
    Route::post('/mon-espace/member', [App\Http\Controllers\AccountantSpaceController::class, 'createMember'])->name('accountant.space.member.store');
    // AJAX lookup: trouver un utilisateur par email (utilisé par la modal "Nouveau membre")
    Route::get('/mon-espace/user-by-email', [App\Http\Controllers\AccountantSpaceController::class, 'findUserByEmail'])->name('accountant.space.user.by_email');
    Route::get('/mon-espace/switch/{id}', [App\Http\Controllers\AccountantSpaceController::class, 'switchCompany'])->name('accountant.space.switch');
    Route::post('/mon-espace/fusion', [App\Http\Controllers\AccountantSpaceController::class, 'fusionData'])->name('accountant.space.fusion');
    Route::post('/mon-espace/company/{id}/generate-code', [App\Http\Controllers\AccountantSpaceController::class, 'generateCode'])->name('accountant.space.generate_code');
    Route::post('/mon-espace/bulk-generate-codes', [App\Http\Controllers\AccountantSpaceController::class, 'bulkGenerateCodes'])->name('accountant.space.bulk_generate');
    Route::delete('/mon-espace/company/{id}', [App\Http\Controllers\AccountantSpaceController::class, 'destroyCompany'])->name('accountant.space.company.destroy');
    Route::post('/mon-espace/corbeille/{id}/restaurer', [App\Http\Controllers\AccountantSpaceController::class, 'restaurerCompany'])->whereNumber('id')->name('accountant.space.corbeille.restaurer');
    Route::delete('/mon-espace/corbeille/{id}', [App\Http\Controllers\AccountantSpaceController::class, 'supprimerDefinitivementCompany'])->whereNumber('id')->name('accountant.space.corbeille.supprimer');
    Route::post('/mon-espace/mot-de-passe', [App\Http\Controllers\AccountantSpaceController::class, 'updatePassword'])->name('accountant.space.password');
    
    // Chat & Discussions
    Route::post('/mon-espace/chat/send', [App\Http\Controllers\ChatController::class, 'sendMessage'])->name('accountant.space.chat.send');
    Route::get('/mon-espace/chat/messages', [App\Http\Controllers\ChatController::class, 'getMessages'])->name('accountant.space.chat.messages');
});

    // Redirection vers le dashboard selon rôle après login
    Route::get('/dashboard', function () {
        $user = auth()->user();
        if ($user->isSuperAdmin()) {
            // Si le SuperAdmin a basculé sur une entreprise, le laisser sur le dashboard admin
            if (session('switched_company_id')) {
                return redirect()->route('admin.dashboard');
            }
            return redirect()->route('superadmin.dashboard');
        }

        // Aucune comptabilité ouverte : le gérant de cabinet repart de son
        // espace. Le Pack Entreprise, lui, n'a pas d'espace cabinet et rejoint
        // directement sa comptabilité unique.
        if (!$user->company_id && !session('current_company_id') && $user->aAccesMonEspace()) {
            return redirect()->route('accountant.space');
        }

        // Celui qui tient la comptabilité ouverte va au tableau de bord
        // d'administration : le créateur du dossier en fait partie, même si son
        // compte ne porte aucun rôle. Les autres vont au leur.
        return redirect()->route($user->gereLaComptabiliteCourante()
            ? 'admin.dashboard'
            : 'comptable.comptdashboard');
    })->middleware('auth')->name('app.dashboard');

// **********************************************
// ROUTES PROTÉGÉES (MIDDLEWARE 'auth')
// **********************************************

Route::middleware(['auth', 'exercice.context'])->group(function () {
    // Déconnexion
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // *** ROUTES IA - SCAN DE FACTURES (Sécurisées) ***
    // IA activée par le Super Admin pour l'entreprise (middleware ia.active).
    Route::post('/ia-traitement', [IaController::class, 'traiterFacture'])->name('ia.traiter')->middleware('ia.active');
    Route::post('/ia-correction', [IaController::class, 'enregistrerCorrection'])->name('ia.correction')->middleware('ia.active');
    // Lignes proposées par l'IA puis modifiées par le comptable avant validation.
    Route::post('/ia/usages/{usage}/corrections', [IaController::class, 'enregistrerLignesCorrigees'])->name('ia.usage.corrections')->whereNumber('usage');
    
    // *** NOUVELLE INTERFACE AGENTS IA PREMIUM ***
    Route::get('/admin/ia/chat', [App\Http\Controllers\AssistantIaController::class, 'index'])->name('admin.ia.chat')->middleware('ia.active');
    // Conversations IA (une par expert) et propositions à valider par l'utilisateur
    Route::prefix('ia')->name('ia.')->middleware('ia.active')->group(function () {
        Route::get('/conversation', [App\Http\Controllers\AssistantIaController::class, 'conversation'])->name('conversation');
        Route::get('/conversations', [App\Http\Controllers\AssistantIaController::class, 'liste'])->name('conversations');
        Route::post('/messages', [App\Http\Controllers\AssistantIaController::class, 'envoyer'])->name('messages');
        Route::delete('/conversations/{id}', [App\Http\Controllers\AssistantIaController::class, 'vider'])->name('conversations.vider');
        Route::post('/propositions/{id}/valider', [App\Http\Controllers\AssistantIaController::class, 'valider'])->name('propositions.valider');
        Route::post('/propositions/{id}/rejeter', [App\Http\Controllers\AssistantIaController::class, 'rejeter'])->name('propositions.rejeter');
        Route::post('/corrections', [App\Http\Controllers\AssistantIaController::class, 'corrections'])->name('corrections');
    });
    // Vidage du cache applicatif : réservé au Super Admin (tout utilisateur
    // connecté pouvait auparavant déclencher un config:clear + cache:clear).
    Route::get('/clear-config', function() {
        \Illuminate\Support\Facades\Artisan::call('config:clear');
        \Illuminate\Support\Facades\Artisan::call('cache:clear');
        return "Configuration et Cache nettoyés !";
    })->name('ia.clear-config')->middleware('superadmin');

    // *** ROUTES MODULE ANALYSE COMPTABLE IA (Multi-fichiers Excel/PDF/CSV + Chat + Projets) ***
    Route::prefix('excel-ia')->name('excel_ia.')->middleware('ia.active')->group(function () {
        Route::get('/', [\App\Http\Controllers\ExcelIaController::class, 'index'])->name('index');
        Route::get('/donnees', [\App\Http\Controllers\ExcelIaController::class, 'donnees'])->name('donnees');
        Route::post('/export-txt', [\App\Http\Controllers\ExcelIaController::class, 'exportTxt'])->name('export_txt');
        Route::get('/historique', fn () => redirect()->route('excel_ia.index', ['onglet' => 'historique']))->name('historique');
        Route::get('/historique/{id}', [\App\Http\Controllers\ExcelIaController::class, 'historiqueShow'])->name('historique.show');

        // Projets
        Route::get('/projets', fn () => redirect()->route('excel_ia.index', ['onglet' => 'projets']))->name('projets.index');
        Route::post('/projets', [\App\Http\Controllers\ExcelIaProjetController::class, 'store'])->name('projets.store');
        Route::get('/projets/{id}', [\App\Http\Controllers\ExcelIaProjetController::class, 'show'])->name('projets.show');
        Route::put('/projets/{id}', [\App\Http\Controllers\ExcelIaProjetController::class, 'update'])->name('projets.update');
        Route::delete('/projets/{id}', [\App\Http\Controllers\ExcelIaProjetController::class, 'destroy'])->name('projets.destroy');
        Route::post('/projets/{id}/fichiers', [\App\Http\Controllers\ExcelIaProjetController::class, 'uploadFichier'])->name('projets.fichiers.upload');
        Route::delete('/projets/fichiers/{id}', [\App\Http\Controllers\ExcelIaProjetController::class, 'deleteFichier'])->name('projets.fichiers.destroy');
        Route::post('/projets/{id}/instructions', [\App\Http\Controllers\ExcelIaProjetController::class, 'updateInstructions'])->name('projets.instructions.update');
    });




    // Pages principales
    Route::get('/app', function () { return redirect()->route('app.dashboard'); })->name('index');
    Route::get('/index', function () { return redirect()->route('app.dashboard'); })->name('index_page');
    // NB : la route GET /accounting_balance déclarée ici renvoyait directement la
    // vue, sans passer par BalanceController@index. Comme Laravel retient la
    // PREMIÈRE route enregistrée pour une même URI, elle masquait la vraie route
    // (plus bas, section "GESTION DE LA BALANCE") : la page s'affichait vide,
    // sans balances ni comptes. Supprimée.
    Route::get('/accounting_entry', function () { return view('accounting_entry'); })->name('accounting_entry');
    Route::get('/file_management', function () { return view('file_management'); })->name('file_management');
    Route::get('/financial_statements', function () { return view('financial_statements'); })->name('financial_statements');
    Route::get('/reporting/bilan', [ReportingController::class, 'bilan'])->name('reporting.bilan');
    Route::get('/reporting/resultat', [ReportingController::class, 'resultat'])->name('reporting.resultat');
    Route::get('/reporting/tft', [ReportingController::class, 'tft'])->name('reporting.tft');
    Route::get('/reporting/bilan/export', [ReportingController::class, 'exportBilan'])->name('reporting.bilan.export');
    Route::get('/reporting/resultat/export', [ReportingController::class, 'exportResultat'])->name('reporting.resultat.export');
    Route::get('/reporting/tft/export', [ReportingController::class, 'exportTFT'])->name('reporting.tft.export');
    Route::get('/reporting/tft-personalized', [ReportingController::class, 'tftPersonalized'])->name('reporting.tft_personalized');
    Route::get('/reporting/tft-personalized/export', [ReportingController::class, 'exportPersonalizedTFT'])->name('reporting.tft_personalized.export');
    Route::get('/reporting/monthly-resultat', [ReportingController::class, 'monthlyResultat'])->name('reporting.monthly_resultat');
    Route::get('/reporting/monthly-resultat/export', [ReportingController::class, 'exportMonthlyResultat'])->name('reporting.monthly_resultat.export');

    // Immobilisations
    Route::resource('immobilisations', ImmobilisationController::class)
        ->middlewareFor(['store', 'update', 'destroy'], 'permission:immobilisations.index');
    Route::post('/immobilisations/generer-dotations', [ImmobilisationController::class, 'genererDotations'])->name('immobilisations.generer_dotations')->middleware('permission:immobilisations.index');
    Route::get('/immobilisations/{id}/tableau', [ImmobilisationController::class, 'exportTableau'])->name('immobilisations.export_tableau');
    Route::post('/immobilisations/{id}/ceder', [ImmobilisationController::class, 'ceder'])->name('immobilisations.ceder')->middleware('permission:immobilisations.index');
    Route::post('/immobilisations/{id}/recalculer-plan', [ImmobilisationController::class, 'recalculerPlan'])->name('immobilisations.recalculer_plan')->middleware('permission:immobilisations.index');

    // ***************** ROUTES PROFIL & PARAMETRES *****************
    Route::get('/profile', [UserController::class, 'profile'])->name('user.profile');
    Route::get('/settings', [UserController::class, 'settings'])->name('user.settings');
    Route::put('/settings/account', [UserController::class, 'updateAccount'])->name('user.settings.account');
    Route::put('/settings/password', [UserController::class, 'updatePassword'])->name('user.settings.password');
    Route::post('/settings/avatar', [UserController::class, 'updateAvatar'])->name('user.settings.avatar');
    Route::get('/profile/photo', [UserController::class, 'photo'])->name('user.profile.photo');
    Route::post('/profile/sessions/fermer-les-autres', [UserController::class, 'deconnecterAutresSessions'])->name('user.profile.sessions.fermer');

    // ROUTES NOTIFICATIONS INTERNES
    Route::get('/notifications', [App\Http\Controllers\InternalNotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications', [App\Http\Controllers\InternalNotificationController::class, 'store'])->name('notifications.store');
    Route::post('/notifications/{id}/read', [App\Http\Controllers\InternalNotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/tout-lire', [App\Http\Controllers\InternalNotificationController::class, 'toutLire'])->name('notifications.tout_lire');
    Route::get('/notifications/poll', [App\Http\Controllers\InternalNotificationController::class, 'poll'])->name('notifications.poll');
    Route::post('/notifications/messages', [App\Http\Controllers\InternalNotificationController::class, 'envoyer'])->name('notifications.envoyer');
    Route::get('/notifications/conversation/{userId}', [App\Http\Controllers\InternalNotificationController::class, 'conversation'])->whereNumber('userId')->name('notifications.conversation');
    Route::get('/api/notifications/unread-count', [App\Http\Controllers\InternalNotificationController::class, 'unreadCount'])->name('api.notifications.unread_count');

    // Guide du super administrateur (le guide d'utilisation est public, plus haut)
    Route::get('/guide/superadmin', [App\Http\Controllers\GuideController::class, 'superadmin'])->name('guide.superadmin');

    // *****************ROUTE GESTION DE COMPANY
    // La fiche entreprise vit désormais dans Paramètres (onglet Entreprise).
    Route::get('/compagny_information', fn () => redirect()->route('user.settings', ['onglet' => 'entreprise']))->name('compagny_information');
    Route::put('/compagny_information/{company}', [CompanyController::class, 'update'])->name('compagny_information.update')->middleware('permission:compagny_information');
    Route::get('/compagny_information/{id}/logo', [CompanyController::class, 'logo'])->name('compagny_information.logo');

    // *****************ÉQUIPE & ACCÈS (Gouvernance)
    // Une seule page à onglets : Membres (user_management), Habilitations
    // (admin.habilitations.index), Ajouter un utilisateur (admin.admins.create).
    // Tout est limité à l'entreprise ouverte (App\Support\EquipeDossier).
    Route::get('/user_management', [App\Http\Controllers\Admin\EquipeController::class, 'index'])
        ->name('user_management')->middleware('permission:user_management,admin.habilitations.index,admin.admins.create');
    Route::middleware('permission:user_management')->group(function () {
        Route::put('/users/{id}', [App\Http\Controllers\Admin\EquipeController::class, 'modifier'])->name('users.update');
        Route::delete('/users/{id}', [App\Http\Controllers\Admin\EquipeController::class, 'supprimer'])->name('users.destroy');
    });
    Route::middleware('permission:admin.admins.create')->group(function () {
        Route::post('/admin/admins', [App\Http\Controllers\Admin\EquipeController::class, 'store'])->name('admin.admins.store');
        Route::post('/users', [App\Http\Controllers\Admin\EquipeController::class, 'store'])->name('users.store');
    });
    Route::put('/admin/habilitations/{user}', [App\Http\Controllers\Admin\EquipeController::class, 'updateHabilitations'])
        ->name('admin.habilitations.update')->middleware('permission:admin.habilitations.index');
    // Anciennes adresses, regroupées dans « Équipe & accès ».
    Route::redirect('/admin/habilitations', '/user_management?onglet=habilitations')->name('admin.habilitations.index');
    Route::redirect('/admin/admins/create', '/user_management?onglet=ajouter')->name('admin.admins.create');
    Route::redirect('/admin/users/create', '/user_management?onglet=ajouter');
    Route::redirect('/admin/secondary-admins/create', '/user_management?onglet=ajouter&type=admin_secondaire');


    //api route gemini 
    Route::post('/gemini/generate', [GeminiController::class, 'generateText'])->middleware('ia.active');
    Route::get('/gemini/list-models', function () {
    $apiKey = env('GEMINI_API_KEY');

    $response = Http::withHeaders([
        'Content-Type' => 'application/json',
    ])->get("https://generativelanguage.googleapis.com/v1beta/models?key={$apiKey}");

    return $response->json();
})->middleware('superadmin'); // appel sortant avec la clé du serveur : super admin seulement


    // *****************ROUTE GESTION DES PLAN COMPTABLES
    // Ancienne page du plan comptable retirée : le plan se gère dans « Modèle de Plan ».
    Route::get('/plan_comptable', fn () => redirect()->route('admin.config.plan_comptable'))->name('plan_comptable');
    Route::post('/plan_comptable', [PlanComptableController::class, 'store'])->name('plan_comptable.store')->middleware('permission:admin.config.plan_comptable,modal_saisie_direct');
    Route::post('/plan_comptable/use-default', [PlanComptableController::class, 'useDefault'])->name('plan_comptable.defaut')->middleware('permission:admin.config.plan_comptable');
    Route::post('/plan_comptable/verifierNumeroCompte', [PlanComptableController::class, 'verifierNumeroCompte'])->name('verifierNumeroCompte');
    Route::post('/plan_comptable/analytique/deduire', [PlanComptableController::class, 'deduireAnalytique'])->name('plan_comptable.analytique.deduire')->middleware('permission:admin.config.plan_comptable');
    Route::put('/plan_comptable/{id}', [PlanComptableController::class, 'update'])->name('plan_comptable.update')->middleware('permission:admin.config.plan_comptable');
    Route::delete('/plan_comptable/{id}', [PlanComptableController::class, 'destroy'])->name('plan_comptable.destroy')->middleware('permission:admin.config.plan_comptable');
    Route::get('/plan_comptable_ecritures', [PlanComptableEcritureController::class, 'index'])->name('plan_comptable_ecritures');
    Route::put('/plan_comptable_ecritures/{id}', [PlanComptableEcritureController::class, 'update'])->name('plan_comptable_ecritures.update')->middleware('permission:accounting_entry_list');
    Route::get('/plan_tiers_ecritures', [PlanTiersEcritureController::class, 'index'])->name('plan_tiers_ecritures');
    Route::put('/plan_tiers_ecritures/{id}', [PlanTiersEcritureController::class, 'update'])->name('plan_tiers_ecritures.update')->middleware('permission:accounting_entry_list');

    // *****************ROUTE GESTION DES PLAN TIERS
    // Ancienne page des tiers retirée : les tiers se gèrent dans « Modèle de Tiers ».
    Route::get('/plan_tiers', fn () => redirect()->route('admin.config.plan_tiers'))->name('plan_tiers');
    Route::get('/plan_tiers/view/{plan_tier}', [PlanTiersController::class, 'show'])->name('plan_tiers.show');
    Route::get('/plan_tiers/{racine}', [PlanTiersController::class, 'getDernierNumero'])->name('getDernierNumero');
    Route::post('/plan_tiers', [PlanTiersController::class, 'store'])->name('plan_tiers.store')->middleware('permission:admin.config.plan_tiers,plan_tiers,modal_saisie_direct');
    Route::put('/plan_tiers/{id}', [PlanTiersController::class, 'update'])->name('plan_tiers.update')->middleware('permission:admin.config.plan_tiers,plan_tiers');
    Route::get('/tiers/hub', [PlanTiersController::class, 'hub'])->name('plan_tiers.hub');
    Route::delete('/plan_tiers/{id}', [PlanTiersController::class, 'destroy'])->name('plan_tiers.destroy')->middleware('permission:admin.config.plan_tiers,plan_tiers');

    // *****************ROUTE GESTION DES CODE JOURNAL
    // Ancienne page des journaux retirée : les journaux se gèrent dans « Modèle des Journaux ».
    Route::get('/accounting_journals', fn () => redirect()->route('admin.config.journals'))->name('accounting_journals')->middleware(['auth', 'company.session']);
    Route::post('/accounting_journals', [CodeJournalController::class, 'store'])->name('accounting_journals.store')->middleware(['auth', 'company.session', 'permission:admin.config.journals,modal_saisie_direct']);
    Route::put('/accounting_journals/{id}', [CodeJournalController::class, 'update'])->name('accounting_journals.update')->middleware(['auth', 'company.session', 'permission:admin.config.journals']);
    Route::delete('/accounting_journals/{id}', [CodeJournalController::class, 'destroy'])->name('accounting_journals.destroy')->middleware(['auth', 'company.session', 'permission:admin.config.journals']);

    // *****************ROUTE GESTION DES ECRITURES COMPTABLE
    Route::get('/accounting_entry_real', [EcritureComptableController::class, 'index'])->name('accounting_entry_real');
    Route::get('/ecriture/{id}', [EcritureComptableController::class, 'show'])->whereNumber('id')->name('ecriture.show');
    Route::get('/ecriture/{id}/justificatif', [\App\Http\Controllers\Api\ExternalJustificatifController::class, 'telechargerPourUtilisateur'])
        ->middleware('company.session')
        ->name('ecriture.justificatif');
    // Rapports générés à la demande (aperçus, agent IA) : hors du dossier
    // public, servis seulement pour la société ouverte et accessible.
    Route::get('/rapports/{fichier}', [\App\Http\Controllers\RapportPriveController::class, 'web'])
        ->middleware('company.session')
        ->where('fichier', '[A-Za-z0-9]{40}\.(pdf|html|xlsx)')
        ->name('rapport.prive');
    Route::get('/ecritures/hub', [EcritureComptableController::class, 'journalHub'])->name('ecriture.hub');
    Route::get('/accounting_entry_list', [EcritureComptableController::class, 'list'])->name('accounting_entry_list');
    // Écritures rejetées + brouillons : une seule page « À reprendre ».
    Route::get('/ecritures/a-reprendre', [App\Http\Controllers\EcrituresAReprendreController::class, 'index'])
        ->middleware('permission:ecriture.rejected,brouillons.index')
        ->name('ecriture.a_reprendre');
    Route::get('/ecritures/rejetees', fn () => redirect()->route('ecriture.a_reprendre', ['section' => 'rejetees']));
    Route::post('/ecritures/update-approval', [EcritureComptableController::class, 'updateFromApproval'])->name('ecriture.update_approval')->middleware('permission:admin.approvals');
    Route::get('/ecritures/check-reference', [EcritureComptableController::class, 'checkReference'])->name('ecriture.check_reference');
    Route::get('/ecritures/soldes-journal', [EcritureComptableController::class, 'soldesJournal'])->name('ecriture.soldes_journal');

    Route::delete('/ecritures/saisie/{n_saisie}', [EcritureComptableController::class, 'deleteBySaisie'])->name('ecriture.delete_saisie')->middleware('permission:accounting_entry_list,modal_saisie_direct');
    Route::delete('/ecritures/delete-all', [EcritureComptableController::class, 'deleteAll'])->name('ecriture.delete_all')->middleware('permission:accounting_entry_list');

    // --- CORRECTION ÉCRITURE ---
    Route::prefix('adjustment')->name('adjustment.')->group(function () {
        Route::get('/duplicates', [App\Http\Controllers\AdjustmentController::class, 'duplicates'])->name('duplicates');
        Route::get('/bulk-edit', [App\Http\Controllers\AdjustmentController::class, 'bulkEdit'])->name('bulk_edit');
        Route::post('/bulk-update', [App\Http\Controllers\AdjustmentController::class, 'bulkUpdate'])->name('bulk_update');
        Route::get('/search-references', [App\Http\Controllers\AdjustmentController::class, 'searchReferences'])->name('search_references');
        // Recopier des ecritures vers un autre journal, et vers d'autres mois :
        // ce qui revient a l'identique chaque mois ne se ressaisit plus.
        Route::get('/copie', [App\Http\Controllers\AdjustmentController::class, 'copie'])->name('copie');
        Route::post('/copie/apercu', [App\Http\Controllers\AdjustmentController::class, 'apercuDeLaCopie'])->name('copie.apercu');
        Route::post('/copie', [App\Http\Controllers\AdjustmentController::class, 'appliquerLaCopie'])->name('copie.appliquer');
        Route::get('/reimputation', [App\Http\Controllers\AdjustmentController::class, 'reimputation'])->name('reimputation');
        Route::post('/reimputation/apply', [App\Http\Controllers\AdjustmentController::class, 'applyReimputation'])->name('reimputation.apply');
    });

    // Brouillons
    Route::get('/brouillons', fn (\Illuminate\Http\Request $request) => redirect()->route('ecriture.a_reprendre', array_filter(['section' => 'brouillons', 'success' => $request->query('success')])));
    Route::post('/api/brouillons', [App\Http\Controllers\BrouillonController::class, 'store'])->name('api.brouillons.store')->middleware('permission:modal_saisie_direct,brouillons.index');
    Route::get('/api/brouillons/{batchId}', [App\Http\Controllers\BrouillonController::class, 'load'])->name('api.brouillons.load');
    Route::delete('/brouillons/{batchId}', [App\Http\Controllers\BrouillonController::class, 'destroy'])->name('brouillons.destroy')->middleware('permission:modal_saisie_direct,brouillons.index');
    
    Route::middleware(['auth'])->group(function () {
        Route::post('/accounting_entry_real', [EcritureComptableController::class, 'storeMultiple'])->name('storeMultiple.storeMultiple')->middleware('permission:modal_saisie_direct');
        Route::post('/superadmin/switch/return', [\App\Http\Controllers\Super\SuperAdminSwitchController::class, 'returnToSuperAdmin'])->name('superadmin.switch.return');
    });
    
    // POST /api/ecritures et POST /ecriture (une ligne seule, sans contrôle
    // d'équilibre possible) sont retirées : aucun écran ne les appelle, toute
    // saisie passe par storeMultiple (pièce complète, contrôle commun).
    Route::delete('/ecriture-delete-by-saisie/{n_saisie?}', [EcritureComptableController::class, 'deleteBySaisie'])->name('ecriture.delete-by-saisie')->middleware('permission:accounting_entry_list,modal_saisie_direct');
    Route::get('/ecriture-scan', [EcritureComptableController::class, 'scanIndex'])->name('ecriture.scan')->middleware('ia.active');
    Route::get('/bulk-scan', [App\Http\Controllers\ImputationLotController::class, 'index'])->name('ecriture.bulk-scan')->middleware('ia.active');
    Route::post('/bulk-scan/preparer', [App\Http\Controllers\ImputationLotController::class, 'preparer'])->name('ecriture.bulk-scan.preparer')->middleware('ia.active');
    Route::post('/bulk-scan/enregistrer', [App\Http\Controllers\ImputationLotController::class, 'enregistrer'])->name('ecriture.bulk-scan.enregistrer')->middleware('ia.active');
    // Route::post('/ecriture/store/multiple', [EcritureComptableController::class, 'storeMultiple'])->name('ecriture.store.multiple');
   Route::post('/ecritures-comptables/store', [EcritureComptableController::class, 'storeMultiple'])
     ->name('ecritures-comptables.store-multiple')->middleware('permission:modal_saisie_direct');
    // Route de test pour vérifier que le contrôleur fonctionne
    Route::get('/ecriture/get-next-saisie', [EcritureComptableController::class, 'getNextSaisieNumber'])
        ->name('ecriture.get-next-saisie');
    
    // Alias pour l'API (utilisé par le frontend)
    Route::get('/api/next-saisie-number', [EcritureComptableController::class, 'getNextSaisieNumber'])
        ->name('api.next-saisie-number');

    Route::get('/api/journal/compte-treso/{id}', [CodeJournalController::class, 'getCompteTreso'])
        ->name('api.journal.compte-treso');

    Route::post('/api/ecritures/multiple', [EcritureComptableController::class, 'storeMultiple'])
        ->name('api.ecriture.storeMultiple')
        ->middleware('permission:modal_saisie_direct');

    Route::get('/ecriture/{ecriture}/edit', [EcritureComptableController::class, 'edit'])->name('ecriture.edit');
    Route::get('/api/ecriture/load-by-saisie/{n_saisie}', [EcritureComptableController::class, 'loadBySaisie'])->name('api.ecriture.load-by-saisie');
    // PUT et DELETE /ecriture/{ecriture} sont retirées : les méthodes update et
    // destroy n'existent pas (erreur 500). On modifie une pièce par la grille
    // (miseAJourMassive) et on la supprime par delete-by-saisie, sous contrôle commun.

    Route::post('/postetresorerie/store-quick', [App\Http\Controllers\Compte\PosteTresorController::class, 'storeQuickAJAX'])->name('postetresorerie.store_quick')->middleware('permission:admin.config.tresorerie_posts,accounting_entry_list,modal_saisie_direct');
    Route::post('/postetresorerie/repair', [App\Http\Controllers\Compte\PosteTresorController::class, 'repairLinks'])->name('postetresorerie.repair')->middleware('permission:admin.config.tresorerie_posts');

    // *****************ROUTE GESTION DES ECRITURES COMPTABLE GROUPES
    Route::get('/accounting_entry_real_goupes', [EcritureComptableGroupesController::class, 'index'])->name('accounting_entry_real_goupes');
    Route::put('/accounting_entry_real_goupes/{id}', [EcritureComptableGroupesController::class, 'update'])->name('accounting_entry_real_goupes.update')->middleware('permission:accounting_entry_list');
    Route::post('/accounting_entry_real_goupes', [EcritureComptableGroupesController::class, 'miseAJourMassive'])->name('accounting_entry_real_goupes.miseAJourMassive')->middleware('permission:accounting_entry_list,modal_saisie_direct');
    Route::delete('/accounting_entry_real_goupes/supprimer/{nSaisie}', [EcritureComptableGroupesController::class, 'supprimerGroupe'])
        ->name('accounting_entry_real_goupes.supprimerGroupe')
        ->where('nSaisie', '.*')
        ->middleware('permission:accounting_entry_list');

    // *****************ROUTE GESTION DES MODÈLES DE SAISIE (récurrente, type "Appeler un modèle")
    Route::prefix('ecriture-modeles')->name('ecriture_modeles.')->group(function () {
        Route::get('/', [\App\Http\Controllers\EcritureModeleController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\EcritureModeleController::class, 'store'])->name('store')->middleware('permission:modal_saisie_direct');
        Route::delete('/{id}', [\App\Http\Controllers\EcritureModeleController::class, 'destroy'])->name('destroy')->middleware('permission:modal_saisie_direct');
    });

    // *****************ROUTE GESTION DES ECRITURES COMPTABLE GROUPES VIA PLAN COMPTABLES
    Route::get('/plan_comptable_ecritures_groupes', [PlanComptableEcritureGroupesController::class, 'index'])->name('plan_comptable_ecritures_groupes');
    // PUT …_ecritures_groupes/{id} retirée : la méthode update n'existe pas (erreur 500), aucun écran ne l'appelle.
    Route::post('/plan_comptable_ecritures_groupes', [PlanComptableEcritureGroupesController::class, 'miseAJourMassive'])->name('plan_comptable_ecritures_groupes.miseAJourMassive')->middleware('permission:accounting_entry_list');

    // *****************ROUTE GESTION DES ECRITURES COMPTABLE GROUPES VIA PLAN TIERS
    Route::get('/plan_tiers_ecritures_groupes', [PlanTiersEcritureGroupesController::class, 'index'])->name('plan_tiers_ecritures_groupes');
    // PUT …_ecritures_groupes/{id} retirée : la méthode update n'existe pas (erreur 500), aucun écran ne l'appelle.
    Route::post('/plan_tiers_ecritures_groupes', [PlanTiersEcritureGroupesController::class, 'miseAJourMassive'])->name('plan_tiers_ecritures_groupes.miseAJourMassive')->middleware('permission:accounting_entry_list');

    // *****************ROUTE GESTION DES EXERCICES COMPTABLE
    Route::get('/exercice_comptable', [ExerciceComptableController::class, 'index'])->name('exercice_comptable')->middleware('permission:exercice_comptable');
    Route::get('/exercice_comptable/data', [ExerciceComptableController::class, 'getData'])->name('exercice_comptable.data')->middleware('permission:exercice_comptable');
    Route::get('/exercice_comptable/{exercice_comptable}', [ExerciceComptableController::class, 'show'])->name('exercice_comptable.show');
    Route::get('/exercice_comptable/{exercice_comptable}/edit', [ExerciceComptableController::class, 'edit'])->name('exercice_comptable.edit');
    Route::post('/exercice_comptable', [ExerciceComptableController::class, 'store'])->name('exercice_comptable.store')->middleware('permission:exercice_comptable');
    Route::put('/exercice_comptable/{exercice_comptable}', [ExerciceComptableController::class, 'update'])->name('exercice_comptable.update')->middleware('permission:exercice_comptable');
    Route::delete('/exercice_comptable/{exercice_comptable}', [ExerciceComptableController::class, 'destroy'])->name('exercice_comptable.destroy')->middleware('permission:exercice_comptable');
    Route::get('/exercice_comptable/{id}/switch', [ExerciceComptableController::class, 'switch'])->name('exercice_comptable.switch');
    Route::patch('/exercice_comptable/{exercice_comptable}', [ExerciceComptableController::class, 'cloturer'])->name('exercice_comptable.cloturer')->middleware('permission:exercice_comptable');
    Route::patch('/exercice_comptable/{exercice_comptable}/resultat', [ExerciceComptableController::class, 'passerResultat'])->name('exercice_comptable.resultat')->middleware('permission:exercice_comptable');
    Route::patch('/exercice_comptable/{exercice_comptable}/reouvrir', [ExerciceComptableController::class, 'reouvrir'])->name('exercice_comptable.reouvrir')->middleware('permission:exercice_comptable');
    Route::post('/exercice_comptable/{exercice_comptable}/activate', [ExerciceComptableController::class, 'activate'])->name('exercice_comptable.activate')->middleware('permission:exercice_comptable');

    // *****************ROUTE GESTION DES JOURNAUX DE SAISIS
    Route::get('/journaux_saisis', [JournauxSaisisController::class, 'index'])->name('journaux_saisis');
    Route::get('/journaux_saisis/find', [JournauxSaisisController::class, 'find'])->name('journaux_saisis.find');

    // *****************ROUTE GESTION DES GRANDS LIVRES
    Route::get('/accounting_ledger', [GrandLivreController::class, 'index'])->name('accounting_ledger');
    Route::post('accounting_ledger', [GrandLivreController::class, 'generateGrandLivre'])->name('accounting_ledger.generateGrandLivre')->middleware('permission:accounting_ledger');
    Route::post('accounting_ledger/previsualisation', [GrandLivreController::class, 'previewGrandLivre'])->name('accounting_ledger.previewGrandLivre')->middleware('permission:accounting_ledger');
    Route::delete('/accounting_ledger/{id}', [GrandLivreController::class, 'destroy'])->name('accounting_ledger.destroy')->middleware('permission:accounting_ledger');

    // *****************ROUTE GESTION DES GRANDS LIVRES DES TIERS
    Route::get('/accounting_ledger_tiers', [GrandLivreTiersController::class, 'index'])->name('accounting_ledger_tiers');
    Route::post('accounting_ledger_tiers', [GrandLivreTiersController::class, 'generateGrandLivre'])->name('accounting_ledger_tiers.generateGrandLivre')->middleware('permission:accounting_ledger');
    Route::post('accounting_ledger_tiers/previsualisation', [GrandLivreTiersController::class, 'previewGrandLivreTiers'])->name('accounting_ledger_tiers.previewGrandLivreTiers')->middleware('permission:accounting_ledger');
    Route::delete('/accounting_ledger_tiers/{id}', [GrandLivreTiersController::class, 'destroy'])->name('accounting_ledger_tiers.destroy')->middleware('permission:accounting_ledger');

    // *****************ROUTE GESTION DE LA BALANCE
    Route::get('/accounting_balance', [BalanceController::class, 'index'])->name('accounting_balance');
    Route::post('accounting_balance', [BalanceController::class, 'generateBalance'])->name('accounting_balance.generateBalance')->middleware('permission:accounting_balance');
    Route::post('accounting_balance/previsualisation', [BalanceController::class, 'previewBalance'])->name('accounting_balance.previewBalance')->middleware('permission:accounting_balance');
    Route::delete('/accounting_balance/{id}', [BalanceController::class, 'destroy'])->name('accounting_balance.destroy')->middleware('permission:accounting_balance');

    // *****************ROUTE GESTION DE LA BALANCE DES TIERS
    Route::get('/accounting_balance_tiers', [BalanceTiersController::class, 'index'])->name('accounting_balance_tiers');
    Route::post('accounting_balance_tiers', [BalanceTiersController::class, 'generateBalance'])->name('accounting_balance_tiers.generateBalance')->middleware('permission:accounting_balance');
    Route::post('accounting_balance_tiers/previsualisation', [BalanceTiersController::class, 'previewBalanceTiers'])->name('accounting_balance_tiers.previewBalanceTiers')->middleware('permission:accounting_balance');
    Route::delete('/accounting_balance_tiers/{id}', [BalanceTiersController::class, 'destroy'])->name('accounting_balance_tiers.destroy')->middleware('permission:accounting_balance');

    // *****************ROUTE RAPPROCHEMENT BANCAIRE
    Route::prefix('rapprochement')->name('rapprochement.')->group(function () {
        Route::get('/',                         [RapprochementBancaireController::class, 'index'])    ->name('index');
        Route::post('/fichier',                 [RapprochementBancaireController::class, 'fichier'])  ->name('fichier');
        Route::post('/apercu',                  [RapprochementBancaireController::class, 'apercu'])   ->name('apercu');
        Route::post('/lancer',                  [RapprochementBancaireController::class, 'lancer'])   ->name('lancer');
        Route::get('/{id}',                     [RapprochementBancaireController::class, 'show'])     ->whereNumber('id')->name('show');
        Route::post('/{id}/pointer',            [RapprochementBancaireController::class, 'pointer'])  ->whereNumber('id')->name('pointer');
        Route::delete('/{id}/pointage/{pointage}', [RapprochementBancaireController::class, 'depointer'])->whereNumber('id')->name('depointer');
        Route::post('/{id}/relancer',           [RapprochementBancaireController::class, 'relancer']) ->whereNumber('id')->name('relancer');
        Route::post('/{id}/solde',              [RapprochementBancaireController::class, 'solde'])    ->whereNumber('id')->name('solde');
        Route::get('/{id}/export/{format}',     [RapprochementBancaireController::class, 'export'])   ->whereNumber('id')->whereIn('format', ['pdf', 'excel'])->name('export');
        Route::delete('/{id}',                  [RapprochementBancaireController::class, 'destroy'])  ->whereNumber('id')->name('destroy');
    });

    // Ancienne « gestion de la trésorerie » (types de flux, table jamais créée) :
    // retirée, l'adresse mène aux postes de trésorerie.
    Route::get('/gestion_tresorerie', fn () => redirect()->route('admin.config.tresorerie_posts'))->name('gestion_tresorerie');

    // *****************ROUTE COMPTE-COMPTA
    Route::get('/compta-accounts', [ComptaAccountController::class, 'index'])->name('compta_accounts.index');
    Route::post('/compta-accounts', [ComptaAccountController::class, 'store'])->name('compta_accounts.store');
    Route::put('/compta-accounts/{id}', [ComptaAccountController::class,'update'])->name('compta_accounts.update');
    Route::delete('/compta-accounts/{id}', [ComptaAccountController::class, 'destroy'])->name('compta_accounts.destroy');
    Route::get('/access/company/{companyId}', [CompanyAccessController::class, 'accessCompany'])
        ->name('compta_accounts.access');
    Route::post('/leave/company', [CompanyAccessController::class, 'leaveCompany'])
        ->name('compta_accounts.leave');
Route::get('/dashboard-compta', [ComptaDashboardController::class, 'index'])->name('compta.dashboard')->middleware(['auth']);



    Route::get('/switch-to-account/{comptaAccountId}', [AccountingSwitchController::class, 'switchToAccount'])
         ->name('compta.switch');

    // Route pour effacer l'état du compte comptable et revenir à l'admin dashboard
    Route::get('/clear-account', [AccountingSwitchController::class, 'clearAccount'])
         ->name('compta.clear');







    // *****************ROUTE FLUX DE TRESORERIE
    Route::get('/flux_tresorerie', [FluxTresorerieController::class, 'index'])->name('flux_tresorerie');

    // Dashboard Admin (Performance par défaut)
    Route::get('/admin/dashboard', [App\Http\Controllers\Admin\PerformanceController::class, 'index'])
        ->name('admin.dashboard')
        ->middleware('permission:admin.performance');

    // Administration Avancée
    // NB : chaque route porte l'habilitation correspondante (config/accounting_permissions.php),
    // afin que le contrôle serveur soit identique au filtrage affiché dans la sidebar.
    Route::prefix('admin')->name('admin.')->group(function() {
        // Validation des écritures (onglet « Validations » de Tâches & validations)
        Route::middleware('permission:admin.approvals')->group(function () {
            Route::post('/approvals/{id}/approve', [App\Http\Controllers\Admin\ApprovalController::class, 'approve'])->name('approvals.approve');
            Route::post('/approvals/{id}/reject', [App\Http\Controllers\Admin\ApprovalController::class, 'reject'])->name('approvals.reject');
            Route::get('/approvals/{id}/details', [App\Http\Controllers\Admin\ApprovalController::class, 'getDetails'])->name('approvals.details');
        });

        // Contrôle & audit : journal d'activité, audit de l'IA, éléments supprimés.
        Route::middleware('permission:admin.audit')->group(function () {
            Route::get('/controle', [App\Http\Controllers\Admin\ControleController::class, 'index'])->name('controle');
            Route::get('/controle/export', [App\Http\Controllers\Admin\ControleController::class, 'export'])->name('controle.export');
            // Anciennes adresses : renvoient vers l'onglet correspondant.
            Route::get('/audit', fn (\Illuminate\Http\Request $r) => redirect()->route('admin.controle', ['onglet' => 'journal'] + $r->query()));
            Route::get('/ia-dashboard', fn () => redirect()->route('admin.controle', ['onglet' => 'ia']));
            Route::get('/archives', fn (\Illuminate\Http\Request $r) => redirect()->route('admin.controle', ['onglet' => 'supprimes'] + $r->query()));
        });

        // Annulation d'imports : retire les écritures d'imports validés (Gouvernance).
        Route::middleware('permission:admin.audit')->group(function () {
            Route::get('/annulation-imports', [App\Http\Controllers\Admin\AnnulationImportController::class, 'index'])->name('imports.annulation');
            Route::post('/annulation-imports/apercu', [App\Http\Controllers\Admin\AnnulationImportController::class, 'apercu'])->name('imports.annulation.apercu');
            Route::post('/annulation-imports/annuler', [App\Http\Controllers\Admin\AnnulationImportController::class, 'annuler'])->name('imports.annulation.annuler');
        });

        // Contrôle d'Accès
        Route::middleware('permission:admin.access')->group(function () {
            Route::get('/access-control', [App\Http\Controllers\Admin\AccessController::class, 'index'])->name('access');
            Route::post('/access/{id}/{action}', [App\Http\Controllers\Admin\AccessController::class, 'action'])
                ->whereNumber('id')->name('access.action');
        });

        // Performance (Tableau de bord Admin)
        Route::get('/performance', [App\Http\Controllers\Admin\PerformanceController::class, 'index'])
            ->name('performance')
            ->middleware('permission:admin.performance');

        // « Switch Comptabilité » retiré : on change de comptabilité depuis Mon Espace.
        Route::get('/switch', fn () => redirect()->route('accountant.space', ['page' => 'companies']));

        // Paramétrage comptable (modèles de plan, tiers, journaux)
        // Règle NB4 : la configuration d'entreprise est réservée à l'administrateur
        // (principal ou habilité) — jamais accessible à un comptable par URL directe.
        Route::prefix('config')->group(function() {
            // Routes avec préfixe de nom 'admin.' (déjà préfixé par le groupe parent).
            // Chaque import relève de la page qui le propose.
            Route::post('/import-accounts', [App\Http\Controllers\Admin\AdminConfigController::class, 'importAccounts'])->name('import_accounts')->middleware('permission:admin.config.plan_comptable');
            Route::post('/import-tiers', [App\Http\Controllers\Admin\AdminConfigController::class, 'importTiers'])->name('import_tiers')->middleware('permission:admin.config.plan_tiers');
            Route::post('/import-journals', [App\Http\Controllers\Admin\AdminConfigController::class, 'importJournals'])->name('import_journals')->middleware('permission:admin.config.journals');
        });

        // Seule l'habilitation de chaque page fait foi : ni le role du compte,
        // ni le fait d'etre responsable du dossier n'ajoutent de verrou.
        Route::prefix('config')->name('config.')->group(function() {
            // L'ancien « Dossier de Configuration » : sa liaison est dans Paramètres.
            Route::get('/hub', fn () => redirect()->route('user.settings', ['onglet' => 'liaison']))->name('hub');
            Route::get('/plan-comptable', [App\Http\Controllers\Admin\AdminConfigController::class, 'planComptable'])
                ->name('plan_comptable')->middleware('permission:admin.config.plan_comptable');
            Route::get('/plan-tiers', [App\Http\Controllers\Admin\AdminConfigController::class, 'planTiers'])
                ->name('plan_tiers')->middleware('permission:admin.config.plan_tiers');
            Route::get('/journals', [App\Http\Controllers\Admin\AdminConfigController::class, 'journals'])
                ->name('journals')->middleware('permission:admin.config.journals');
            Route::get('/external-import', [App\Http\Controllers\Admin\AdminConfigController::class, 'externalImport'])
                ->name('external_import')->middleware('permission:admin.config.external_import');
            
            Route::post('/charge-imports', [App\Http\Controllers\Admin\AdminConfigController::class, 'chargeImports'])->name('charge_imports')->middleware('permission:admin.config.external_import');
            Route::post('/update-settings', [App\Http\Controllers\Admin\AdminConfigController::class, 'updateSettings'])->name('update_settings')->middleware('permission:admin.config.plan_comptable,admin.config.plan_tiers,admin.config.journals');
            // Pas de route vers loadSyscohadaPlan : la méthode est `private`,
            // l'appeler donnait une 500. Les trois routes ci-dessous couvrent
            // les trois formats en passant par des méthodes publiques.
            Route::post('/load-syscohada-4',[App\Http\Controllers\Admin\AdminConfigController::class, 'loadSyscohada4'])->name('load_syscohada4')->middleware('permission:admin.config.plan_comptable');
            Route::post('/load-syscohada-6', [App\Http\Controllers\Admin\AdminConfigController::class, 'loadSyscohada6'])->name('load_syscohada6')->middleware('permission:admin.config.plan_comptable');
            Route::post('/load-syscohada-8', [App\Http\Controllers\Admin\AdminConfigController::class, 'loadSyscohada8'])->name('load_syscohada8')->middleware('permission:admin.config.plan_comptable');
            Route::post('/generate-custom-plan', [App\Http\Controllers\Admin\AdminConfigController::class, 'generateCustomPlan'])->name('generate_custom')->middleware('permission:admin.config.plan_comptable');
            
            Route::post('/reset-plan', [App\Http\Controllers\Admin\AdminConfigController::class, 'resetPlanComptable'])->name('reset_plan')->middleware('permission:admin.config.plan_comptable');
            Route::post('/reset-tiers', [App\Http\Controllers\Admin\AdminConfigController::class, 'resetPlanTiers'])->name('reset_tiers')->middleware('permission:admin.config.plan_tiers');
            Route::post('/reset-journals', [App\Http\Controllers\Admin\AdminConfigController::class, 'resetJournals'])->name('master_reset_journals')->middleware('permission:admin.config.journals');

            Route::post('/store-account', [App\Http\Controllers\Admin\AdminConfigController::class, 'storeAccount'])->name('store_account')->middleware('permission:admin.config.plan_comptable');
            Route::put('/update-account/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'updateAccount'])->name('update_account')->middleware('permission:admin.config.plan_comptable');
            Route::delete('/delete-account/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'deleteAccount'])->name('delete_account')->middleware('permission:admin.config.plan_comptable');
            
            Route::post('/load-standard-journals', [App\Http\Controllers\Admin\AdminConfigController::class, 'loadStandardJournals'])->name('master_load_journals')->middleware('permission:admin.config.journals');
            Route::post('/store-tier', [App\Http\Controllers\Admin\AdminConfigController::class, 'storeTier'])->name('store_tier')->middleware('permission:admin.config.plan_tiers');
            Route::put('/update-tier/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'updateTier'])->name('update_tier')->middleware('permission:admin.config.plan_tiers');
            Route::delete('/delete-tier/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'deleteTier'])->name('delete_tier')->middleware('permission:admin.config.plan_tiers');
            // Journaux Master
            Route::post('/store-journal', [App\Http\Controllers\Admin\AdminConfigController::class, 'storeJournal'])->name('master_store_journal')->middleware('permission:admin.config.journals');
            Route::put('/update-journal/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'updateJournal'])->name('master_update_journal')->middleware('permission:admin.config.journals');
            Route::delete('/delete-journal/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'deleteJournal'])->name('master_delete_journal')->middleware('permission:admin.config.journals');
            
            Route::get('/get-next-tier', [App\Http\Controllers\Admin\AdminConfigController::class, 'getNextTierNumber'])->name('get_next_tier');
            Route::get('/get-next-journal-code', [App\Http\Controllers\CodeJournalController::class, 'getNextSequentialCode'])->name('get_next_journal_code');

            // Postes de Trésorerie (Admin)
            Route::get('/tresorerie-posts', [App\Http\Controllers\Admin\AdminConfigController::class, 'tresoreriePosts'])->name('tresorerie_posts');
            Route::post('/store-tresorerie-post', [App\Http\Controllers\Admin\AdminConfigController::class, 'storeTresoreriePost'])->name('store_tresorerie_post')->middleware('permission:admin.config.tresorerie_posts');
            Route::put('/update-tresorerie-post/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'updateTresoreriePost'])->name('update_tresorerie_post')->middleware('permission:admin.config.tresorerie_posts');
            Route::delete('/delete-tresorerie-post/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'deleteTresoreriePost'])->name('delete_tresorerie_post')->middleware('permission:admin.config.tresorerie_posts');


        });

        // --- MODULE EXPORTATION (DÉPLACÉ HORS CONFIG) ---
        // NB : l'ancienne "route de secours" déclarée ici pointait sur
        // /admin/admin/export/hub (double préfixe) tout en réutilisant le nom
        // 'admin.export.hub'. Elle écrasait/dupliquait le nom sans jamais être
        // atteignable : supprimée.
        Route::middleware('permission:admin.export.hub')->group(function () {
            Route::get('/export/hub', [App\Http\Controllers\Admin\AdminConfigController::class, 'exportHub'])->name('export.hub');
            Route::post('/export/process', [App\Http\Controllers\Admin\AdminConfigController::class, 'exportProcess'])->name('export.process');
        });

        // --- NOUVEAUX TUNNEL D'IMPORTATION (DÉPLACÉ HORS CONFIG) ---
        Route::get('/import/hub', [App\Http\Controllers\Admin\AdminConfigController::class, 'importHub'])->name('import.hub');
        Route::post('/import/upload', [App\Http\Controllers\Admin\AdminConfigController::class, 'importUpload'])->name('import.upload')->middleware('permission:admin.config.external_import');
        // Dossier Sage 100 complet (.mae), lu dans le navigateur et envoyé par lots.
        Route::prefix('import/dossier-sage')->name('import.sage.')->middleware('permission:admin.config.external_import')->group(function () {
            Route::post('/etat', [App\Http\Controllers\Admin\ImportDossierSageController::class, 'etat'])->name('etat');
            Route::post('/ouvrir', [App\Http\Controllers\Admin\ImportDossierSageController::class, 'ouvrir'])->name('ouvrir');
            Route::post('/{id}/ecritures', [App\Http\Controllers\Admin\ImportDossierSageController::class, 'ecritures'])->whereNumber('id')->name('ecritures');
            Route::post('/{id}/terminer', [App\Http\Controllers\Admin\ImportDossierSageController::class, 'terminer'])->whereNumber('id')->name('terminer');
            Route::post('/{id}/{nature}', [App\Http\Controllers\Admin\ImportDossierSageController::class, 'referentiel'])
                ->whereNumber('id')->whereIn('nature', ['comptes', 'tiers', 'journaux', 'sections'])->name('referentiel');
        });
        Route::get('/import/mapping/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'importMapping'])->name('import.mapping');
        Route::post('/import/process-mapping/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'processMapping'])->name('import.process_mapping')->middleware('permission:admin.config.external_import');
        Route::get('/import/staging/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'importStaging'])->name('import.staging');
        Route::post('/import/commit/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'commitImport'])->name('import.commit')->middleware('permission:admin.config.external_import');
        Route::get('/import/status/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'importJobStatus'])->name('import.job.status');
        Route::get('/import/report/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'importReportView'])->name('import.report.view');
        Route::delete('/import/cancel/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'cancelImport'])->name('import.cancel')->middleware('permission:admin.config.external_import');
        Route::post('/import/quick-account', [App\Http\Controllers\Admin\AdminConfigController::class, 'quickAccountCreate'])->name('import.quick_account')->middleware('permission:admin.config.external_import');
        Route::post('/import/quick-tier', [App\Http\Controllers\Admin\AdminConfigController::class, 'quickTierCreate'])->name('import.quick_tier')->middleware('permission:admin.config.external_import');
        Route::post('/import/quick-journal', [App\Http\Controllers\Admin\AdminConfigController::class, 'quickJournalCreate'])->name('import.quick_journal')->middleware('permission:admin.config.external_import');
        Route::get('/import/suggest-number', [App\Http\Controllers\Admin\AdminConfigController::class, 'suggestNextNumber'])->name('import.suggest_number');
        Route::post('/import/update-row/{id}/{index}', [App\Http\Controllers\Admin\AdminConfigController::class, 'updateRow'])->name('import.update_row')->middleware('permission:admin.config.external_import');
        Route::delete('/import/delete-row/{id}/{index}', [App\Http\Controllers\Admin\AdminConfigController::class, 'deleteRow'])->name('import.delete_row')->middleware('permission:admin.config.external_import');
        Route::post('/import/add-row/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'addRow'])->name('import.add_row')->middleware('permission:admin.config.external_import');
        Route::post('/import/delete-rows/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'deleteMultipleRows'])->name('import.delete_rows')->middleware('permission:admin.config.external_import');
        Route::post('/import/delete-errors/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'bulkDeleteErrors'])->name('import.delete_errors')->middleware('permission:admin.config.external_import');
        Route::get('/import/export-errors/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'exportErrors'])->name('import.export_errors');
        Route::get('/import/export-existing/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'exportExisting'])->name('import.export_existing');
        Route::post('/import/standardize/{id}', [App\Http\Controllers\Admin\AdminConfigController::class, 'standardizeImportAccounts'])->name('import.standardize')->middleware('permission:admin.config.external_import');
    });

    // Dashboard Comptable
    // NB : une closure `return view('comptable.comptdashboard')` était déclarée
    // juste avant celle-ci sur la MÊME URI. Laravel servant la première route
    // enregistrée, le tableau de bord comptable s'affichait sans aucune des
    // données calculées par ComptaDashboardController@index. Closure supprimée.
    Route::get('/comptable/dashboard', [ComptaDashboardController::class, 'index'])->name('comptable.comptdashboard');






        // Routes Tresorerie (ressource complète)
// 1. Routes Statiques Spécifiques (ex: /tresorerie/plan, /tresorerie/create, /tresorerie/store, /journal-tresorerie/defaut)

// Anciennes pages de trésorerie sans vue ni méthode : elles mènent aux postes de trésorerie.
Route::get('/plan/poste', fn () => redirect()->route('admin.config.tresorerie_posts'))->name('generate_cash_flow_plan');
Route::get('/previsualisation/poste', [PosteTresorController::class, 'previewCashFlowPdf'])->name('preview_cash_flow_pdf');
Route::get('/pdf/poste', [PosteTresorController::class, 'generatePdf'])
    ->name('generate_cash_flow_pdf');
Route::get('/tresorerie/create', fn () => redirect()->route('admin.config.tresorerie_posts'))->name('createtresorerie');
Route::post('/tresorerie/store', [TresorerieController::class, 'store'])->name('storetresorerie')->middleware('permission:admin.config.tresorerie_posts');
Route::post('/journal-tresorerie/defaut', [TresorerieController::class, 'loadDefaultTresorerie'])->name('journal_tresorerie.defaut')->middleware('permission:admin.config.tresorerie_posts');
Route::put('/postetresorerie/{id}', [PosteTresorController::class, 'update'])->name('postetresorerie.update.id')->middleware('permission:admin.config.tresorerie_posts');





// La route pour générer le plan doit être maintenue car elle gère l'affichage initial du tableau HTML

// Garder la route d'export existante
Route::get('/tresorerie/plan/export-csv', [PosteTresorController::class, 'exportCashFlowCsv'])->name('export_cash_flow_csv');




// 2. Route Index (Racine)

// Rediriger l'ancienne page trésorerie vers la page journaux unifiée
Route::get('/tresorerie', fn () => redirect()->route('admin.config.tresorerie_posts'))->name('indextresorerie');

// 3. Routes Paramétrées (celles qui ont /{id}) - DOIVENT être à la fin
Route::get('/tresorerie/{id}', fn () => redirect()->route('admin.config.tresorerie_posts'))->name('showtresorerie');
Route::get('/tresorerie/{id}/edit', fn () => redirect()->route('admin.config.tresorerie_posts'))->name('editresorerie');
Route::put('/tresorerie/{id}', [TresorerieController::class, 'update'])->name('update_tresorerie')->middleware('permission:admin.config.tresorerie_posts');
Route::delete('/tresorerie/{id}', [TresorerieController::class, 'destroy'])->name('destroy_tresorerie')->middleware('permission:admin.config.tresorerie_posts');


// ROUTE DE POSTE DE TRESORERIE
Route::get('/poste',[PosteTresorController::class, 'index'])->name('postetresorerie.index');

// Affiche le formulaire de création d'un NOUVEAU POSTE de trésorerie
Route::get('/poste/create', [PosteTresorController::class, 'create'])->name('postetresorerie.create');

// Lignes de trésorerie sans poste (ligne « Non affecté » du plan mensuel), avant /poste/{compte}
Route::get('/poste/non-affectes', [PosteTresorController::class, 'nonAffectes'])->name('postetresorerie.non_affectes');

// Affiche le détail des mouvements pour un compte spécifique (Journal)
Route::get('/poste/{compte}', [PosteTresorController::class, 'show'])->name('postetresorerie.show');

// Traite la soumission du formulaire et enregistre le NOUVEAU POSTE (CompteTresorerie)
Route::post('/poste/creer', [PosteTresorController::class, 'storeCompteTresorerie'])->name('postetresorerie.store_poste')->middleware('permission:admin.config.tresorerie_posts,modal_saisie_direct');

// Traite la soumission du formulaire et enregistre le NOUVEAU MOUVEMENT (MouvementTresorerie)
Route::post('/mouvement/store', [PosteTresorController::class, 'storeMouvement'])->name('mouvement.store')->middleware('permission:admin.config.tresorerie_posts');

// L'ancienne route 'Route::post('/poste', [PosteTresorController::class, 'store'])->name('postetresorerie.store');' est supprimée.
Route::put('/poste/{compte}', [PosteTresorController::class, 'update'])->name('postetresorerie.update')->middleware('permission:admin.config.tresorerie_posts');
Route::delete('/poste/{id}', [PosteTresorController::class, 'deleteCompteTresorerie'])->name('postetresorerie.delete')->middleware('permission:admin.config.tresorerie_posts');







    // *****************ROUTE GESTION DU LETTRAGE
    Route::get('/comptabilite/lettrage', [App\Http\Controllers\Comptabilite\LettrageController::class, 'index'])->name('lettrage.index');
    Route::post('/comptabilite/lettrage', [App\Http\Controllers\Comptabilite\LettrageController::class, 'store'])->name('lettrage.store')->middleware('permission:accounting_entry_list');
    Route::delete('/comptabilite/lettrage/{id}', [App\Http\Controllers\Comptabilite\LettrageController::class, 'destroy'])->name('lettrage.destroy')->middleware('permission:accounting_entry_list');


    // Assurez-vous que cette ligne existe si vous utilisez 'companies.store'
    Route::get('/switch-company/{company_id}', [UserController::class, 'switchCompany'])->name('switch_company');

    // ***************** ROUTES COMPTABILITÉ ANALYTIQUE *****************
    Route::group(['prefix' => 'analytique', 'as' => 'analytique.'], function () {
        Route::get('/axes', [AxeAnalytiqueController::class, 'index'])->name('axes.index');
        Route::post('/axes', [AxeAnalytiqueController::class, 'store'])->name('axes.store')->middleware('permission:analytique.axes.index');
        Route::put('/axes/{id}', [AxeAnalytiqueController::class, 'update'])->name('axes.update')->middleware('permission:analytique.axes.index');
        Route::delete('/axes/{id}', [AxeAnalytiqueController::class, 'destroy'])->name('axes.destroy')->middleware('permission:analytique.axes.index');
        Route::get('/axes/{id}/sections', [AxeAnalytiqueController::class, 'getSectionsByAxe'])->name('axes.sections');

        Route::get('/sections', [SectionAnalytiqueController::class, 'index'])->name('sections.index');
        Route::post('/sections', [SectionAnalytiqueController::class, 'store'])->name('sections.store')->middleware('permission:analytique.sections.index');
        Route::post('/sections/import', [SectionAnalytiqueController::class, 'import'])->name('sections.import')->middleware('permission:analytique.sections.index');
        Route::get('/sections/export', [SectionAnalytiqueController::class, 'export'])->name('sections.export');
        Route::get('/sections/modele', [SectionAnalytiqueController::class, 'modele'])->name('sections.modele');
        Route::put('/sections/{id}', [SectionAnalytiqueController::class, 'update'])->name('sections.update')->middleware('permission:analytique.sections.index');
        Route::delete('/sections/{id}', [SectionAnalytiqueController::class, 'destroy'])->name('sections.destroy')->middleware('permission:analytique.sections.index');

        Route::get('/regles', [VentilationController::class, 'rulesIndex'])->name('regles.index');
        Route::post('/regles', [VentilationController::class, 'storeRule'])->name('regles.store')->middleware('permission:analytique.regles.index');
        Route::get('/sections/api/list', [AxeAnalytiqueController::class, 'apiList'])->name('sections.api_list');
        Route::get('/regles/check/{accountId}', [VentilationController::class, 'getRules'])->name('regles.check');
        Route::get('/regles/get/{accountId}', [VentilationController::class, 'getRules'])->name('regles.get');
        Route::get('/balance', [AnalyticalReportController::class, 'balance'])->name('balance');
        Route::post('/balance/generate', [AnalyticalReportController::class, 'generateBalance'])->name('balance.generate')->middleware('permission:analytique.balance');
        Route::post('/balance/preview', [AnalyticalReportController::class, 'previewBalance'])->name('balance.preview')->middleware('permission:analytique.balance');
        Route::post('/balance/apercu', [AnalyticalReportController::class, 'apercuBalance'])->name('balance.apercu')->middleware('permission:analytique.balance');
        Route::delete('/balance/{id}', [AnalyticalReportController::class, 'destroyBalance'])->name('balance.destroy')->middleware('permission:analytique.balance');

        Route::get('/grand-livre', [AnalyticalReportController::class, 'grandLivre'])->name('grand_livre');
        Route::post('/grand-livre/generate', [AnalyticalReportController::class, 'generateGrandLivre'])->name('grand_livre.generate')->middleware('permission:analytique.grand_livre');
        Route::post('/grand-livre/preview', [AnalyticalReportController::class, 'previewGrandLivre'])->name('grand_livre.preview')->middleware('permission:analytique.grand_livre');
        Route::post('/grand-livre/apercu', [AnalyticalReportController::class, 'apercuGrandLivre'])->name('grand_livre.apercu')->middleware('permission:analytique.grand_livre');
        Route::delete('/grand-livre/{id}', [AnalyticalReportController::class, 'destroyGrandLivre'])->name('grand_livre.destroy')->middleware('permission:analytique.grand_livre');

        Route::get('/resultat', [AnalyticalReportController::class, 'resultat'])->name('resultat');
        Route::get('/resultat/excel', [AnalyticalReportController::class, 'exportResultatExcel'])->name('resultat.excel');
        Route::get('/resultat/pdf', [AnalyticalReportController::class, 'exportResultatPdf'])->name('resultat.pdf');

        // Rapport analytique : affichages A (grand tableau), B (tous les axes), C (tableau de bord)
        Route::get('/rapport', [\App\Http\Controllers\Analytique\RapportAnalytiqueController::class, 'index'])->name('rapport');
        Route::get('/rapport/pdf', [\App\Http\Controllers\Analytique\RapportAnalytiqueController::class, 'pdf'])->name('rapport.pdf');

        // États analytiques : page regroupée par onglets, et chaque état sur sa page
        Route::get('/etats', [\App\Http\Controllers\Analytique\EtatsAnalytiquesController::class, 'index'])->name('etats');
        Route::get('/etats/pdf', [\App\Http\Controllers\Analytique\EtatsAnalytiquesController::class, 'pdf'])->name('etats.pdf');
        Route::get('/etats/{etat}', [\App\Http\Controllers\Analytique\EtatsAnalytiquesController::class, 'show'])->name('etat')
            ->whereIn('etat', ['balance', 'grand_livre', 'exploitation', 'resultat', 'bilan', 'tft']);
    });


    // ***************** ROUTES LIASSE FISCALE *****************
    Route::group(['prefix' => 'reporting/liasse', 'as' => 'reporting.liasse.'], function () {
        // Redirect legacy root URL to SN
        // Le régime fiscal de l'entreprise décide de la liasse (SN ou SMT).
        Route::get('/', [App\Http\Controllers\Reporting\LiasseFiscaleController::class, 'accueil'])->name('index');

        // Routes paramétrées par régime : sn ou smt
        Route::get('/{regime}', [App\Http\Controllers\Reporting\LiasseFiscaleController::class, 'index'])
            ->where('regime', 'sn|smt')
            ->name('regime');
        // Fichier XML de télédéclaration (EDI e-impots).
        Route::get('/xml', [App\Http\Controllers\Reporting\LiasseXmlController::class, 'accueil'])->name('xml.accueil');
        Route::get('/xml/historique/{id}', [App\Http\Controllers\Reporting\LiasseXmlController::class, 'telecharger'])
            ->whereNumber('id')->name('xml.telecharger');
        Route::get('/{regime}/xml', [App\Http\Controllers\Reporting\LiasseXmlController::class, 'index'])
            ->where('regime', 'sn|smt')->name('xml');
        Route::post('/{regime}/xml', [App\Http\Controllers\Reporting\LiasseXmlController::class, 'generer'])
            ->where('regime', 'sn|smt')->name('xml.generer')->middleware('permission:bilan');
        Route::get('/{regime}/pdf', [App\Http\Controllers\Reporting\LiasseFiscaleController::class, 'pdf'])
            ->where('regime', 'sn|smt')->name('pdf');
        Route::post('/{regime}/tft', [App\Http\Controllers\Reporting\LiasseFiscaleController::class, 'tft'])
            ->where('regime', 'sn|smt')->name('tft')->middleware('permission:bilan');
        Route::post('/{regime}/annexe/{type}', [App\Http\Controllers\Reporting\LiasseFiscaleController::class, 'deposer'])
            ->where(['regime' => 'sn|smt', 'type' => '301|302'])->name('annexe.deposer')->middleware('permission:bilan');
        Route::delete('/{regime}/annexe/{type}', [App\Http\Controllers\Reporting\LiasseFiscaleController::class, 'retirer'])
            ->where(['regime' => 'sn|smt', 'type' => '301|302'])->name('annexe.retirer')->middleware('permission:bilan');
        Route::get('/{regime}/annexe/{type}', [App\Http\Controllers\Reporting\LiasseFiscaleController::class, 'voirAnnexe'])
            ->where(['regime' => 'sn|smt', 'type' => '301|302'])->name('annexe.voir');
        Route::post('/{regime}/donnees', [App\Http\Controllers\Reporting\LiasseFiscaleController::class, 'donnees'])
            ->where('regime', 'sn|smt')->name('donnees')->middleware('permission:bilan');
        Route::post('/{regime}/proposition', [App\Http\Controllers\Reporting\LiasseFiscaleController::class, 'proposition'])
            ->where('regime', 'sn|smt')->name('proposition')->middleware('permission:bilan');
        Route::post('/{regime}/champ', [App\Http\Controllers\Reporting\LiasseFiscaleController::class, 'champ'])
            ->where('regime', 'sn|smt')->name('champ')->middleware('permission:bilan');
        // Colonne N-1 reconstruite à partir des à-nouveaux (exercice précédent absent).
        Route::post('/{regime}/ouverture', [App\Http\Controllers\Reporting\LiasseFiscaleController::class, 'ouvertureReconstruire'])
            ->where('regime', 'sn|smt')->name('ouverture.reconstruire')->middleware('permission:liasse.ouverture.reconstruire');
        Route::delete('/{regime}/ouverture', [App\Http\Controllers\Reporting\LiasseFiscaleController::class, 'ouvertureAnnuler'])
            ->where('regime', 'sn|smt')->name('ouverture.annuler')->middleware('permission:liasse.ouverture.reconstruire');
    });
    // Identification fiscale de l'entreprise (partagée liasse / paramètres)
    Route::post('/parametres/identification-fiscale', [App\Http\Controllers\Parametres\IdentificationFiscaleController::class, 'enregistrer'])
        ->name('parametres.identification_fiscale.enregistrer')->middleware('permission:compagny_information,bilan');
});

Route::middleware(['auth'])->group(function () {
    // Tâches
    Route::prefix('admin')->name('admin.')->group(function () {
        // Tâches & validations : une seule page à onglets. Confier une tâche est
        // réservé aux habilités ; les tâches reçues restent ouvertes aux
        // comptables (tasks.view_daily) ; les validations exigent admin.approvals.
        Route::get('/taches', [App\Http\Controllers\Admin\TaskController::class, 'index'])
            ->name('taches')->middleware('permission:tasks.view_daily,tasks.assign,admin.tasks.index,admin.approvals');
        Route::post('/tasks/store', [App\Http\Controllers\Admin\TaskController::class, 'store'])
            ->name('tasks.store')->middleware('permission:tasks.assign,admin.tasks.index');
        Route::patch('/tasks/{task}/statut', [App\Http\Controllers\Admin\TaskController::class, 'changerStatut'])->name('tasks.statut');
        Route::delete('/tasks/{task}', [App\Http\Controllers\Admin\TaskController::class, 'destroy'])->name('tasks.destroy');
        // Anciennes adresses : renvoient vers l'onglet correspondant.
        Route::get('/tasks/assign', fn () => redirect()->route('admin.taches', ['onglet' => 'confiees']));
        Route::get('/tasks/daily', fn () => redirect()->route('admin.taches', ['onglet' => 'mes-taches']));
        Route::get('/approvals', fn () => redirect()->route('admin.taches', ['onglet' => 'validations']));

    });

    // Routes de context switching pour l'Admin
    Route::get('/admin/context/reset', [UserController::class, 'resetContext'])->name('admin.context.reset');

    // Sortie d'impersonation : accessible au compte impersonné (donc pas de
    // middleware 'admin' ici — c'est la session qui porte l'admin d'origine).
    Route::get('/impersonate/leave', [UserController::class, 'leaveImpersonation'])->name('admin.leave_impersonation');

    // La création d'utilisateurs se fait dans « Équipe & accès » (onglet Ajouter).

    // Creation de sous-entreprise retiree : une comptabilite se cree depuis Mon Espace.

    // Ouverture d'un exercice (Style SuperAdmin)
    Route::middleware('permission:compta.create')->group(function () {
        Route::get('/admin/companies/create', [ComptaAccountController::class, 'create'])->name('compta.create');
        Route::post('/admin/companies', [ComptaAccountController::class, 'storeExercice'])->name('compta.store');
    });
});

// **********************************************
// ROUTES SUPER ADMIN (MIDDLEWARE 'superadmin')
// **********************************************

Route::middleware(['auth', 'superadmin'])->group(function () {

    Route::get('/superadmin/payloads', [\App\Http\Controllers\Super\SuperAdminPayloadController::class, 'index'])->name('superadmin.payloads.index');

    Route::get('/superadmin/payloads/{type}', [\App\Http\Controllers\Super\SuperAdminPayloadController::class, 'telecharger'])->name('superadmin.payloads.download');

    // Tableau de Bord Super Admin (Statistiques Globales)
    Route::get('/superadmin/dashboard', [SuperAdminDashboardController::class, 'index'])->name('superadmin.dashboard');

    // Liaisons SELFLOW ↔ COMPTAFLOW
    Route::get('/superadmin/liaisons', [\App\Http\Controllers\Super\SuperAdminLiaisonController::class, 'index'])->name('superadmin.liaisons.index');
    Route::post('/superadmin/liaisons', [\App\Http\Controllers\Super\SuperAdminLiaisonController::class, 'store'])->name('superadmin.liaisons.store');
    Route::post('/superadmin/liaisons/creer-sur-selflow', [\App\Http\Controllers\Super\SuperAdminLiaisonController::class, 'creerSurSelflow'])->name('superadmin.liaisons.creerSurSelflow');
    Route::post('/superadmin/liaisons/lier', [\App\Http\Controllers\Super\SuperAdminLiaisonController::class, 'lierManuellement'])->name('superadmin.liaisons.lier');
    Route::delete('/superadmin/liaisons/{id}', [\App\Http\Controllers\Super\SuperAdminLiaisonController::class, 'destroy'])->name('superadmin.liaisons.destroy');

    // Applications & liaisons : apps maison (Suite FLOW) et apps externes sur une seule page.
    Route::get('/superadmin/applications', [\App\Http\Controllers\Super\SuperAdminIntegrationController::class, 'index'])->name('superadmin.applications.index');
    Route::post('/superadmin/applications', [\App\Http\Controllers\Super\SuperAdminIntegrationController::class, 'store'])->name('superadmin.applications.store');
    Route::put('/superadmin/applications/{id}', [\App\Http\Controllers\Super\SuperAdminIntegrationController::class, 'update'])->name('superadmin.applications.update');
    Route::delete('/superadmin/applications/{id}', [\App\Http\Controllers\Super\SuperAdminIntegrationController::class, 'supprimerApplication'])->name('superadmin.applications.delete');
    Route::post('/superadmin/applications/{id}/code', [\App\Http\Controllers\Super\SuperAdminIntegrationController::class, 'genererCodeLiaison'])->name('superadmin.applications.code');
    Route::post('/superadmin/applications/{id}/code-partenaire', [\App\Http\Controllers\Super\SuperAdminIntegrationController::class, 'enregistrerCodePartenaire'])->name('superadmin.applications.partner_code');
    Route::get('/superadmin/applications/{id}/dossiers-partenaire', [\App\Http\Controllers\Super\SuperAdminIntegrationController::class, 'entreprisesPartenaire'])->name('superadmin.applications.partner_companies');
    Route::post('/superadmin/applications/{id}/dossiers', [\App\Http\Controllers\Super\SuperAdminIntegrationController::class, 'lier'])->name('superadmin.applications.link');
    Route::delete('/superadmin/applications/{id}/dossiers/{companyId}', [\App\Http\Controllers\Super\SuperAdminIntegrationController::class, 'delier'])->name('superadmin.applications.unlink');
    Route::post('/superadmin/applications/{id}/dossier-dedie', [\App\Http\Controllers\Super\SuperAdminIntegrationController::class, 'creerEntrepriseEtLier'])->name('superadmin.applications.company_create');
    Route::post('/superadmin/applications/{id}/secret', [\App\Http\Controllers\Super\SuperAdminIntegrationController::class, 'renouvelerSecret'])->name('superadmin.applications.secret');
    Route::post('/superadmin/applications/{id}/revoquer', [\App\Http\Controllers\Super\SuperAdminIntegrationController::class, 'revoquer'])->name('superadmin.applications.revoke');
    Route::post('/superadmin/applications/demandes/{requestId}/accepter', [\App\Http\Controllers\Super\SuperAdminIntegrationController::class, 'validerDemandeEntreprise'])->name('superadmin.applications.requests.approve');
    Route::post('/superadmin/applications/demandes/{requestId}/rejeter', [\App\Http\Controllers\Super\SuperAdminIntegrationController::class, 'rejeterDemandeEntreprise'])->name('superadmin.applications.requests.reject');
    // Anciennes adresses de la console COMPTA-APK : redirigées vers la page unique.
    Route::get('/superadmin/liaison-compta-apk', fn () => redirect()->route('superadmin.applications.index'))->name('superadmin.liaison_compta.index');
    Route::get('/superadmin/liaison-compta-apk/maison', fn (\Illuminate\Http\Request $r) => redirect()->route('superadmin.applications.index', array_filter(['application' => $r->integer('application') ?: null])))->name('superadmin.liaison_compta.maison');
    Route::get('/superadmin/liaison-compta-apk/externe', fn () => redirect()->route('superadmin.applications.index', ['onglet' => 'externes']))->name('superadmin.liaison_compta.externe');

    // Bibliothèque documentaire des intégrations — accessible uniquement au Super Admin.
    Route::get('/superadmin/documentation-integrations', [\App\Http\Controllers\Super\SuperAdminIntegrationDocumentationController::class, 'index'])->name('superadmin.integration-docs.index');
    Route::get('/superadmin/documentation-integrations/{slug}', [\App\Http\Controllers\Super\SuperAdminIntegrationDocumentationController::class, 'show'])->name('superadmin.integration-docs.show');
    Route::get('/superadmin/documentation-integrations/{slug}/telecharger', [\App\Http\Controllers\Super\SuperAdminIntegrationDocumentationController::class, 'download'])->name('superadmin.integration-docs.download');

    // Abonnements (remplace « Honoraires & abonnements », supprimée : ses
    // anciennes adresses mènent ici). Activation, réabonnement, réactivation,
    // blocage manuel ; échéances et revenus attendus.
    Route::get('/superadmin/abonnements', [\App\Http\Controllers\Super\SuperAdminAbonnementController::class, 'index'])->name('superadmin.abonnements.index');
    Route::post('/superadmin/abonnements/activer', [\App\Http\Controllers\Super\SuperAdminAbonnementController::class, 'activer'])->name('superadmin.abonnements.activer');
    Route::post('/superadmin/abonnements/basculer', [\App\Http\Controllers\Super\SuperAdminAbonnementController::class, 'basculer'])->name('superadmin.abonnements.basculer');
    Route::post('/superadmin/abonnements/{abonnement}/renouveler', [\App\Http\Controllers\Super\SuperAdminAbonnementController::class, 'renouveler'])->whereNumber('abonnement')->name('superadmin.abonnements.renouveler');
    Route::post('/superadmin/abonnements/{abonnement}/bloquer', [\App\Http\Controllers\Super\SuperAdminAbonnementController::class, 'bloquer'])->whereNumber('abonnement')->name('superadmin.abonnements.bloquer');
    Route::post('/superadmin/abonnements/{abonnement}/debloquer', [\App\Http\Controllers\Super\SuperAdminAbonnementController::class, 'debloquer'])->whereNumber('abonnement')->name('superadmin.abonnements.debloquer');
    Route::redirect('/superadmin/honoraires', '/superadmin/abonnements')->name('superadmin.honoraires');
    Route::redirect('/superadmin/honoraires-parametrage', '/superadmin/offres');
    Route::redirect('/superadmin/honoraires/{companyId}', '/superadmin/abonnements');

    // Gouvernance › Entreprises : entreprises et exercices comptables (onglets)
    // Entreprises + Exercices comptables : une page, deux onglets. /entities reste une ancienne adresse.
    Route::get('/superadmin/entreprises', [\App\Http\Controllers\Super\SuperAdminEntrepriseController::class, 'index'])->name('superadmin.entreprises.index');
    Route::get('/entities', fn (\Illuminate\Http\Request $r) => redirect()->route('superadmin.entreprises.index', $r->query()))->name('superadmin.entities');

    // Archive des suppressions, tous dossiers confondus.
    //
    // L'ecran d'entreprise ne montre que le dossier ouvert : les archives d'un
    // dossier SUPPRIME n'etaient donc joignables par personne, alors qu'on les
    // annonce recuperables trente jours.
    // Mon compte : archives des suppressions + corbeille + mot de passe, une page à trois sections.
    Route::get('/superadmin/mon-compte', [\App\Http\Controllers\Super\SuperAdminMonCompteController::class, 'index'])->name('superadmin.mon_compte');
    Route::get('/superadmin/archives', [\App\Http\Controllers\Super\SuperAdminArchiveController::class, 'index'])->name('superadmin.archives');
    // Remettre en place : on annoncait la donnee recuperable, il faut donc
    // pouvoir la recuperer. L'apercu dit d'abord si c'est possible, et pourquoi.
    Route::get('/superadmin/archives/{id}/apercu-restauration', [\App\Http\Controllers\Super\SuperAdminArchiveController::class, 'apercuRestauration'])->name('superadmin.archives.apercu_restauration');
    Route::post('/superadmin/archives/{id}/restaurer', [\App\Http\Controllers\Super\SuperAdminArchiveController::class, 'restaurer'])->name('superadmin.archives.restaurer');
    Route::post('/superadmin/archives/lot/restaurer', [\App\Http\Controllers\Super\SuperAdminArchiveController::class, 'restaurerLeLot'])->name('superadmin.archives.restaurer_lot');
    Route::get('/superadmin/archives/{id}', [\App\Http\Controllers\Super\SuperAdminArchiveController::class, 'show'])->name('superadmin.archives.show');

    // Gestion des Entreprises
    // Anciennes URL : la création passe par « Nouvelle entreprise », la modification par la fenêtre de la page Entreprises.
    Route::get('/superadmin/companies/create', fn () => redirect()->route('superadmin.creation.entreprise'))->name('superadmin.companies.create');
    Route::get('/superadmin/companies/{id}/edit', fn ($id) => redirect()->route('superadmin.entities', ['modifier' => (int) $id]))->name('superadmin.companies.edit');
    Route::put('/{company}/toggle', [\App\Http\Controllers\Super\SuperAdminCompanyController::class, 'toggleStatus'])->name('toggle');
    Route::put('/companies/{company}/update', [\App\Http\Controllers\Super\SuperAdminCompanyController::class, 'update'])->name('superadmin.companies.update');
    // Ce que la suppression va emporter, pour l'annoncer avant de la faire.
    Route::get('/companies/{company}/apercu-suppression', [\App\Http\Controllers\Super\SuperAdminCompanyController::class, 'apercuSuppression'])->name('superadmin.companies.apercu_suppression');
    Route::delete('/companies/{company}', [\App\Http\Controllers\Super\SuperAdminCompanyController::class, 'destroy'])->name('superadmin.companies.destroy');

    // Corbeille : une entreprise supprimee reste recuperable trente jours.
    // Mot de passe du compte connecte.
    Route::get('/superadmin/mot-de-passe', [\App\Http\Controllers\Super\SuperAdminMotDePasseController::class, 'formulaire'])->name('superadmin.mot_de_passe');
    Route::post('/superadmin/mot-de-passe', [\App\Http\Controllers\Super\SuperAdminMotDePasseController::class, 'enregistrer'])->name('superadmin.mot_de_passe.enregistrer');

    // Affectations : rattacher des personnes a des comptabilites et a des cabinets.
    Route::get('/superadmin/affectations', [\App\Http\Controllers\Super\SuperAdminAffectationController::class, 'index'])->name('superadmin.affectations');
    Route::post('/superadmin/affectations/comptabilite', [\App\Http\Controllers\Super\SuperAdminAffectationController::class, 'affecterAUneComptabilite'])->name('superadmin.affectations.comptabilite');
    Route::delete('/superadmin/affectations/comptabilite', [\App\Http\Controllers\Super\SuperAdminAffectationController::class, 'retirerDUneComptabilite'])->name('superadmin.affectations.comptabilite.retirer');
    Route::post('/superadmin/affectations/cabinet', [\App\Http\Controllers\Super\SuperAdminAffectationController::class, 'affecterAUnCabinet'])->name('superadmin.affectations.cabinet');
    Route::delete('/superadmin/affectations/cabinet', [\App\Http\Controllers\Super\SuperAdminAffectationController::class, 'retirerDUnCabinet'])->name('superadmin.affectations.cabinet.retirer');
    Route::post('/superadmin/affectations/personne', [\App\Http\Controllers\Super\SuperAdminAffectationController::class, 'creerUnePersonne'])->name('superadmin.affectations.personne');
    Route::post('/superadmin/affectations/adresse', [\App\Http\Controllers\Super\SuperAdminAffectationController::class, 'changerLAdresse'])->name('superadmin.affectations.adresse');
    // Un compte cree par simple adresse n'avait aucun mot de passe connu :
    // la connexion lui etait refusee sans que rien ne dise pourquoi.
    Route::post('/superadmin/affectations/mot-de-passe', [\App\Http\Controllers\Super\SuperAdminAffectationController::class, 'definirLeMotDePasse'])->name('superadmin.affectations.mot_de_passe');
    Route::post('/superadmin/affectations/cabinet/dossiers', [\App\Http\Controllers\Super\SuperAdminAffectationController::class, 'affecterDesDossiersDuCabinet'])->name('superadmin.affectations.cabinet.dossiers');

    Route::get('/superadmin/corbeille', [\App\Http\Controllers\Super\SuperAdminCompanyController::class, 'corbeille'])->name('superadmin.corbeille');
    Route::post('/superadmin/corbeille/{id}/restaurer', [\App\Http\Controllers\Super\SuperAdminCompanyController::class, 'restaurer'])->name('superadmin.corbeille.restaurer');
    Route::delete('/superadmin/corbeille/{id}', [\App\Http\Controllers\Super\SuperAdminCompanyController::class, 'supprimerDefinitivement'])->name('superadmin.corbeille.definitif');

    // Modification des habilitations : onglet de « Nouvel utilisateur »
    Route::get('/superadmin/habilitations', fn () => redirect()->route('superadmin.creation.utilisateur', ['onglet' => 'habilitations']))->name('superadmin.habilitations.index');
    Route::post('/superadmin/habilitations/update/{user}', [\App\Http\Controllers\Super\SuperAdminCreationController::class, 'enregistrerHabilitations'])->name('superadmin.habilitations.update');

    // Gouvernance › Création : deux pages seulement
    Route::get('/superadmin/creation/entreprise', [\App\Http\Controllers\Super\SuperAdminCreationController::class, 'entreprise'])->name('superadmin.creation.entreprise');
    Route::post('/superadmin/creation/entreprise', [\App\Http\Controllers\Super\SuperAdminCreationController::class, 'enregistrerEntreprise'])->name('superadmin.creation.entreprise.enregistrer');
    Route::get('/superadmin/creation/utilisateur', [\App\Http\Controllers\Super\SuperAdminCreationController::class, 'utilisateur'])->name('superadmin.creation.utilisateur');
    Route::post('/superadmin/creation/utilisateur', [\App\Http\Controllers\Super\SuperAdminCreationController::class, 'enregistrerUtilisateur'])->name('superadmin.creation.utilisateur.enregistrer');

    // Exercices comptables (onglet de la page Entreprises)
    Route::get('/superadmin/accounting', [\App\Http\Controllers\Super\SuperAdminComptaController::class, 'index'])->name('superadmin.accounting.index');
    Route::get('/superadmin/accounting/create', [\App\Http\Controllers\Super\SuperAdminComptaController::class, 'create'])->name('superadmin.accounting.create');
    Route::post('/superadmin/accounting', [\App\Http\Controllers\Super\SuperAdminComptaController::class, 'store'])->name('superadmin.accounting.store');
    Route::get('/superadmin/accounting/{id}/edit', [\App\Http\Controllers\Super\SuperAdminComptaController::class, 'edit'])->name('superadmin.accounting.edit');
    Route::get('/superadmin/accounting/{id}/apercu-suppression', [\App\Http\Controllers\Super\SuperAdminComptaController::class, 'apercuSuppression'])->name('superadmin.accounting.apercu_suppression');
    Route::put('/superadmin/accounting/{id}', [\App\Http\Controllers\Super\SuperAdminComptaController::class, 'update'])->name('superadmin.accounting.update');
    Route::delete('/superadmin/accounting/{id}', [\App\Http\Controllers\Super\SuperAdminComptaController::class, 'destroy'])->name('superadmin.accounting.destroy');

    // Administration des Utilisateurs
    Route::get('/superadmin/users', [\App\Http\Controllers\Super\SuperAdminUserController::class, 'index'])->name('superadmin.users');
    Route::get('/superadmin/users/create', [\App\Http\Controllers\Super\SuperAdminUserController::class, 'create'])->name('superadmin.users.create');
    Route::get('/superadmin/users/{id}/edit', [\App\Http\Controllers\Super\SuperAdminUserController::class, 'edit'])->name('superadmin.users.edit');
    Route::get('/superadmin/users/{id}/apercu-suppression', [\App\Http\Controllers\Super\SuperAdminUserController::class, 'apercuSuppression'])->name('superadmin.users.apercu_suppression');
    Route::put('/superadmin/users/{id}', [\App\Http\Controllers\Super\SuperAdminUserController::class, 'update'])->name('superadmin.users.update');
    Route::delete('/superadmin/users/{id}', [\App\Http\Controllers\Super\SuperAdminUserController::class, 'destroy'])->name('superadmin.users.destroy');

    // Ancienne URL « Créer administrateur » : redirige vers « Nouvel utilisateur »
    Route::get('/superadmin/admins/create', [\App\Http\Controllers\Super\SuperAdminUserController::class, 'createAdmin'])->name('superadmin.admins.create');

    // Activité & performance (remplace « Suivi des activités » et « Rapports performance »)
    Route::get('/superadmin/activite-performance', [\App\Http\Controllers\Super\SuperAdminActivitePerformanceController::class, 'index'])->name('superadmin.activite');
    Route::post('/superadmin/notifications/annonce', [\App\Http\Controllers\Super\SuperAdminNotificationController::class, 'annoncer'])->name('superadmin.notifications.annonce');
    Route::get('/superadmin/activities', fn () => redirect()->route('superadmin.activite', ['onglet' => 'activite']))->name('superadmin.activities');
    Route::get('/superadmin/reports', fn () => redirect()->route('superadmin.activite', ['onglet' => 'performance']))->name('superadmin.reports');

    // Erreurs serveur & mode maintenance (Pilotage)
    Route::get('/superadmin/erreurs', [\App\Http\Controllers\Super\SuperAdminErreurController::class, 'index'])->name('superadmin.erreurs.index');
    Route::get('/superadmin/erreurs/{erreur}', [\App\Http\Controllers\Super\SuperAdminErreurController::class, 'show'])->whereNumber('erreur')->name('superadmin.erreurs.show');
    Route::post('/superadmin/erreurs/{erreur}/resoudre', [\App\Http\Controllers\Super\SuperAdminErreurController::class, 'resoudre'])->whereNumber('erreur')->name('superadmin.erreurs.resoudre');
    Route::post('/superadmin/erreurs/{erreur}/rouvrir', [\App\Http\Controllers\Super\SuperAdminErreurController::class, 'rouvrir'])->whereNumber('erreur')->name('superadmin.erreurs.rouvrir');
    Route::post('/superadmin/erreurs/purger', [\App\Http\Controllers\Super\SuperAdminErreurController::class, 'purger'])->name('superadmin.erreurs.purger');
    Route::post('/superadmin/maintenance/activer', [\App\Http\Controllers\Super\SuperAdminErreurController::class, 'activerMaintenance'])->name('superadmin.maintenance.activer');
    Route::post('/superadmin/maintenance/desactiver', [\App\Http\Controllers\Super\SuperAdminErreurController::class, 'desactiverMaintenance'])->name('superadmin.maintenance.desactiver');

    // Switch Entreprise/Utilisateur
    Route::get('/superadmin/switch', [\App\Http\Controllers\Super\SuperAdminSwitchController::class, 'index'])->name('superadmin.switch');
    Route::post('/superadmin/switch/company/{id}', [\App\Http\Controllers\Super\SuperAdminSwitchController::class, 'switchToCompany'])->name('superadmin.switch.company');
    Route::post('/superadmin/switch/user/{id}', [\App\Http\Controllers\Super\SuperAdminSwitchController::class, 'switchToUser'])->name('superadmin.switch.user');

    // Offres souscrites (Pack Entreprise / Pack Cabinet)
    Route::get('/superadmin/offres', [\App\Http\Controllers\Super\SuperAdminPackController::class, 'index'])->name('superadmin.packs');
    Route::post('/superadmin/offres/catalogue', [\App\Http\Controllers\Super\SuperAdminPackController::class, 'storeOffre'])->name('superadmin.offres.store');
    Route::put('/superadmin/offres/catalogue/{offre}', [\App\Http\Controllers\Super\SuperAdminPackController::class, 'updateOffre'])->whereNumber('offre')->name('superadmin.offres.update');
    Route::post('/superadmin/offres/{id}', [\App\Http\Controllers\Super\SuperAdminPackController::class, 'update'])->whereNumber('id')->name('superadmin.packs.update');

    // Contrôle d'accès : activer, désactiver, suspendre, révoquer
    Route::get('/superadmin/access-control', [\App\Http\Controllers\Super\SuperAdminAccessController::class, 'index'])->name('superadmin.access');
    Route::post('/superadmin/access/compte/{id}/{action}', [\App\Http\Controllers\Super\SuperAdminAccessController::class, 'compte'])->whereIn('action', ['activer', 'desactiver', 'suspendre', 'revoquer'])->name('superadmin.access.compte');
    Route::post('/superadmin/access/entreprise/{id}/{action}', [\App\Http\Controllers\Super\SuperAdminAccessController::class, 'entreprise'])->whereIn('action', ['activer', 'desactiver', 'suspendre'])->name('superadmin.access.entreprise');

    // Gestion des Super Admins Secondaires (Réservé au SA Primaire)
    Route::get('/superadmin/secondary-admins', [\App\Http\Controllers\Super\SuperAdminSecondaryController::class, 'index'])->name('superadmin.secondary.index');
    Route::get('/superadmin/secondary-admins/create', [\App\Http\Controllers\Super\SuperAdminSecondaryController::class, 'create'])->name('superadmin.secondary.create');
    Route::post('/superadmin/secondary-admins', [\App\Http\Controllers\Super\SuperAdminSecondaryController::class, 'store'])->name('superadmin.secondary.store');
    Route::put('/superadmin/secondary-admins/{id}', [\App\Http\Controllers\Super\SuperAdminSecondaryController::class, 'update'])->name('superadmin.secondary.update');
    Route::delete('/superadmin/secondary-admins/{id}', [\App\Http\Controllers\Super\SuperAdminSecondaryController::class, 'destroy'])->name('superadmin.secondary.destroy');
    Route::get('/superadmin/secondary-admins/{id}/apercu-suppression', [\App\Http\Controllers\Super\SuperAdminSecondaryController::class, 'apercuSuppression'])->name('superadmin.secondary.apercu_suppression');


    // Centre Super Admin : visibilité des pages
    // Configuration : visibilité des pages + intelligence artificielle, une page à deux sections.
    Route::get('/superadmin/configuration', [\App\Http\Controllers\Super\SuperAdminConfigurationController::class, 'index'])->name('superadmin.configuration');
    Route::get('/superadmin/controle-pages', [\App\Http\Controllers\Super\SuperAdminConfigurationController::class, 'index'])->defaults('onglet', 'pages')->name('superadmin.pages.index');
    Route::post('/superadmin/controle-pages/regles', [\App\Http\Controllers\Super\SuperAdminPageControlController::class, 'savePageRules'])->name('superadmin.pages.rules.store');
    Route::delete('/superadmin/controle-pages/regles/{rule}', [\App\Http\Controllers\Super\SuperAdminPageControlController::class, 'deletePageRule'])->name('superadmin.pages.rules.delete');

    // Centre Super Admin : intelligence artificielle (modèles & clés, entreprises, consignes)
    Route::get('/superadmin/ia', [\App\Http\Controllers\Super\SuperAdminConfigurationController::class, 'index'])->defaults('onglet', 'ia')->name('superadmin.ia.index');
    Route::post('/superadmin/cles-ia', [\App\Http\Controllers\Super\SuperAdminIaController::class, 'storeCredential'])->name('superadmin.ai-credentials.store');
    Route::put('/superadmin/cles-ia/{credential}', [\App\Http\Controllers\Super\SuperAdminIaController::class, 'updateCredential'])->name('superadmin.ai-credentials.update');
    Route::post('/superadmin/cles-ia/{credential}/activer', [\App\Http\Controllers\Super\SuperAdminIaController::class, 'toggleCredential'])->name('superadmin.ai-credentials.toggle');
    Route::post('/superadmin/cles-ia/{credential}/tester', [\App\Http\Controllers\Super\SuperAdminIaController::class, 'testCredential'])->name('superadmin.ai-credentials.test');
    Route::delete('/superadmin/cles-ia/{credential}', [\App\Http\Controllers\Super\SuperAdminIaController::class, 'deleteCredential'])->name('superadmin.ai-credentials.delete');
    Route::post('/superadmin/ia/entreprises/{company}', [\App\Http\Controllers\Super\SuperAdminIaController::class, 'saveEntreprise'])->name('superadmin.ia.entreprises.save')->whereNumber('company');
    Route::post('/superadmin/ia/consignes', [\App\Http\Controllers\Super\SuperAdminIaController::class, 'saveConsignes'])->name('superadmin.ia.consignes.save');

    // Ancienne page de packs fictifs : les offres se gèrent désormais dans « Offres ».
    Route::redirect('/activation', '/superadmin/offres')->name('pricing.show');


});



// Grands livres, balances et rapports analytiques enregistrés : même adresse
// qu'avant (/grand_livres/<fichier>…), mais hors de public et servis à la
// seule société qui les a générés (App\Support\RapportsEnregistres).
Route::get('/{dossier}/{fichier}', [\App\Http\Controllers\RapportEnregistreController::class, 'telecharger'])
    ->middleware('auth')
    ->where('dossier', 'grand_livres|grand_livres_tiers|balances|balances_tiers|rapports_analytiques')
    ->where('fichier', '[^/]+')
    ->name('rapport.enregistre');
