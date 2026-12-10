@php
    $isInAccountantSpace = request()->routeIs('accountant.space');
    $isSwitched = session('switched_company_id') || session('is_super_admin_bypassing');

    // Responsable de la comptabilite ouverte : createur, admin de l'entreprise
    // ou personne affectee comme admin. Il doit pouvoir ouvrir un exercice,
    // sans quoi la comptabilite reste inutilisable.
    $estResponsableCompta = isset($currentCompany) && $currentCompany
        ? $currentCompany->estResponsable(auth()->user())
        : false;

    if ($isInAccountantSpace) {
        $currentCompany = null;
        $isComptaAccountActive = false;
    }
@endphp

@if(!$isInAccountantSpace)
    {{-- Menu replié : appliqué avant que le menu ne soit dessiné, pour qu'il
         n'apparaisse pas ouvert puis se referme sous les yeux. --}}
    <script>
        try { if (localStorage.getItem('flowcompta_sidebar_collapsed') === 'true') document.body.classList.add('sidebar-collapsed'); } catch (e) {}
    </script>
@endif


<style>
    /* Styles pour le nouveau design */
    .sidebar-new {
        position: fixed;
        left: 0;
        top: 0;
        width: 288px;
        height: 100vh;
        background: white;
        border-right: 1px solid #e5e7eb;
        display: flex;
        flex-direction: column;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
        z-index: 1000;
    }

    .sidebar-header {
        padding: 24px;
        border-bottom: 1px solid #e5e7eb;
    }

    .brand-container {
        display: flex;
        align-items: center;
    }

    .brand-logo {
        width: 40px;
        height: 40px;
        background: #1e40af;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .brand-logo-image { width: 48px; height: 48px; object-fit: contain; flex-shrink: 0; }

    .brand-logo i {
        color: white;
        font-size: 20px;
    }

    .brand-text {
        margin-left: 12px;
    }

    .brand-title {
        font-size: 20px;
        font-weight: 700;
        color: #111827;
        font-family: 'Inter', sans-serif;
    }

    .brand-subtitle {
        font-size: 12px;
        color: #6b7280;
        margin-top: 2px;
        font-family: 'Inter', sans-serif;
    }

    .sidebar-nav {
        flex: 1;
        overflow-y: auto;
        padding: 16px 12px;
        height: calc(100vh - 80px) !important;
        max-height: calc(100vh - 80px) !important;
        scrollbar-width: thin;
        scrollbar-color: rgba(148, 163, 184, 0.5) transparent;
    }

    .sidebar-nav::-webkit-scrollbar {
        width: 6px;
    }

    .sidebar-nav::-webkit-scrollbar-track {
        background: transparent;
    }

    .sidebar-nav::-webkit-scrollbar-thumb {
        background: rgba(148, 163, 184, 0.5);
        border-radius: 4px;
    }

    .sidebar-nav::-webkit-scrollbar-thumb:hover {
        background: rgba(148, 163, 184, 0.8);
    }

    .menu-section {
        margin-bottom: 24px;
    }

    .menu-section-header {
        padding: 8px 16px;
        font-size: 12px;
        font-weight: 600;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .menu-link-new {
        display: flex;
        align-items: center;
        padding: 12px 16px;
        color: #374151;
        border-radius: 8px;
        margin-bottom: 4px;
        text-decoration: none;
        transition: all 0.2s;
        font-family: 'Inter', sans-serif;
    }

    .menu-link-new:hover {
        background: #eff6ff;
        color: #1e40af;
    }

    .menu-link-new.active {
        background: #1e40af;
        color: white;
    }

    .menu-link-quick {
        display: flex;
        align-items: center;
        padding: 10px 16px;
        color: #374151;
        border-radius: 8px;
        margin-bottom: 6px;
        text-decoration: none;
        transition: all 0.2s;
        font-family: 'Inter', sans-serif;
        font-weight: 500;
        font-size: 13px;
    }

    .menu-link-quick:hover {
        background: #eff6ff;
        color: #1e40af;
    }

    .menu-link-quick.active {
        background: #1e40af;
        color: white;
    }

    .menu-link-new i {
        width: 20px;
        margin-right: 12px;
        font-size: 18px;
    }

    .sidebar-footer {
        padding: 16px;
        border-top: 1px solid #e5e7eb;
        background: #f9fafb;
    }

    .user-profile-mini {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 8px;
        border-radius: 8px;
        transition: background 0.2s;
        text-decoration: none;
        color: inherit;
    }

    .user-profile-mini:hover {
        background: #f3f4f6;
    }

    .user-avatar-sidebar {
        width: 36px;
        height: 36px;
        background: #1e40af;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 600;
        font-size: 14px;
    }

    .user-info-sidebar {
        flex: 1;
        min-width: 0;
    }

    .user-name-sidebar {
        font-size: 13px;
        font-weight: 600;
        color: #111827;
        display: block;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .user-role-sidebar {
        font-size: 11px;
        color: #6b7280;
        display: block;
    }

    .logout-btn-sidebar {
        color: #dc2626;
        padding: 8px;
        border-radius: 6px;
        transition: background 0.2s;
    }

    .logout-btn-sidebar:hover {
        background: #fef2f2;
    }

    .help-box {
        background: #eff6ff;
        border-radius: 8px;
        padding: 12px;
    }

    .help-box-content {
        display: flex;
        align-items: flex-start;
    }

    .help-box i {
        color: #1e40af;
        font-size: 18px;
        margin-top: 4px;
    }

    .help-box-text {
        margin-left: 12px;
    }

    .help-box-title {
        font-size: 12px;
        font-weight: 500;
        color: #111827;
        margin-bottom: 4px;
    }

    .help-box-desc {
        font-size: 12px;
        color: #6b7280;
    }

    .menu-param a { color:#0d6efd !important; }
    .menu-param a:hover { background:#e7f1ff !important; border-radius:8px; }
    .menu-trait a { color:#fd7e14 !important; }
    .menu-trait a:hover { background:#fff3e6 !important; border-radius:8px; }
    .menu-rapport a { color:#198754 !important; }
    .menu-rapport a:hover { background:#e9f7ef !important; border-radius:8px; }

    .company-name-sidebar {
        font-size: 0.75rem;
        color: #64748b;
        margin-top: 2px;
        font-weight: 600;
        display: block;
        line-height: 1.2;
    }

    .role-badge-sidebar {
        font-size: 0.65rem;
        color: #1e40af;
        background: #eff6ff;
        padding: 2px 8px;
        border-radius: 4px;
        text-transform: uppercase;
        font-weight: 700;
        letter-spacing: 0.025em;
        display: inline-block;
        margin-top: 4px;
    }

    .layout-menu {
        display: none;
    }

    /* Bouton « Mon espace » : retour clair vers la liste des entreprises */
    .sb-retour-espace-zone { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; }
    .sb-retour-espace {
        display: flex; align-items: center; gap: 10px;
        padding: 9px 12px; border-radius: 12px;
        background: #ffffff; border: 1px solid #dbe3ef;
        color: #1e293b; text-decoration: none;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        transition: border-color .15s, box-shadow .15s, background .15s;
    }
    .sb-retour-espace:hover, .sb-retour-espace:focus-visible {
        border-color: #2563eb; background: #f8fbff; color: #1e293b;
        box-shadow: 0 4px 12px -6px rgba(37, 99, 235, 0.45);
    }
    .sb-retour-espace:focus-visible { outline: 3px solid rgba(37, 99, 235, 0.25); outline-offset: 2px; }
    .sb-retour-espace-icone {
        width: 30px; height: 30px; flex: 0 0 30px; border-radius: 9px;
        display: flex; align-items: center; justify-content: center;
        background: #eff6ff; color: #1e40af; font-size: 0.8rem;
        transition: transform .15s;
    }
    .sb-retour-espace:hover .sb-retour-espace-icone { transform: translateX(-2px); background: #2563eb; color: #fff; }
    .sb-retour-espace-texte { display: flex; flex-direction: column; line-height: 1.15; min-width: 0; }
    .sb-retour-espace-titre { font-size: 0.82rem; font-weight: 700; color: #0f172a; }
    .sb-retour-espace-sous { font-size: 0.68rem; color: #64748b; font-weight: 500; margin-top: 2px; }
</style>

<!-- Nouveau Sidebar Design -->
{{-- Le menu est rendu ici, puis préparé avant l'envoi (voir App\Support\MenuLateral) :
     rubrique courante, onglets du haut et liens masqués sont décidés par le serveur. --}}
@php ob_start(); @endphp

@if (auth()->check() && auth()->user()->isSuperAdmin() && !$isSwitched)
    @include('components.superadmin_sidebar')
@else
<div class="sidebar-new" id="sidebar-navigation">
    <div class="sidebar-header">
        <div class="brand-container">
            <img src="data:image/png;base64,{{ trim(file_get_contents(public_path('assets/img/comptaflow-logo.png.b64'))) }}" alt="Logo officiel COMPTAFLOW" class="brand-logo-image" width="52" height="52" style="width:52px;height:52px;object-fit:contain;display:block;flex-shrink:0;">
            <div class="brand-text">
                <h1 class="brand-title">Flow Compta</h1>
                {{-- Seule l'entreprise ouverte est nommée ici. Le cabinet qui tient sa
                     comptabilité est indiqué dans les Paramètres et le profil. --}}
                @if ($currentCompany)
                    <div class="company-name-sidebar" title="{{ $currentCompany->company_name }}">
                        {{ $currentCompany->company_name }}
                    </div>
                    <div class="role-badge-sidebar">
                        @if($isSwitched && auth()->user()->isSuperAdmin())
                            Administrateur
                        @else
                            {{-- Ce qu'on est SUR CE DOSSIER : le créateur l'administre, même sans rôle enregistré. --}}
                            {{ auth()->user()->titreSurLaComptabiliteCourante() }}
                        @endif
                    </div>
                @else
                    @php
                        $roleLabel = match(auth()->user()->role) {
                            'admin'       => 'Gérant',
                            'super_admin' => '',   // Ne jamais afficher "Super Admin" ici
                            // Aucun rôle enregistré : on n'invente pas de titre.
                            default       => '',
                        };
                    @endphp
                    @if($roleLabel)
                        <div class="role-badge-sidebar mt-1">{{ $roleLabel }}</div>
                    @endif
                @endif
            </div>
        </div>
    </div>

    {{-- Retour à Mon Espace : un vrai bouton, qui dit où il mène. --}}
    @if(auth()->user()->aAccesMonEspace() && !$isInAccountantSpace)
    <div class="sb-retour-espace-zone">
        <a href="{{ route('accountant.space') }}" class="sb-retour-espace" title="Revenir à Mon espace et à la liste de mes entreprises">
            <span class="sb-retour-espace-icone"><i class="fa-solid fa-arrow-left"></i></span>
            <span class="sb-retour-espace-texte">
                <span class="sb-retour-espace-titre">Mon espace</span>
                <span class="sb-retour-espace-sous">Retour à mes entreprises</span>
            </span>
        </a>
    </div>
    @endif

    <nav class="sidebar-nav">
        @if(!$isInAccountantSpace)
        {{-- SÉLECTEUR D'EXERCICE (NOUVEAU) --}}
        @if(isset($exercices) && $exercices->count() > 0 && $isComptaAccountActive)
            <div class="px-3 mb-4">
                <div class="dropdown">
                    @php
                        $exerciceEnContexte = session('current_exercice_id') ? true : false;
                    @endphp
                    <button class="btn btn-white w-100 text-start d-flex align-items-center justify-content-between border shadow-sm rounded-lg py-2 px-3 {{ $exerciceEnContexte ? 'border-primary' : '' }}" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.85rem;">
                        <div class="d-flex align-items-center">
                            <i class="fa-solid fa-calendar-check {{ $exerciceEnContexte ? 'text-primary' : 'text-primary' }} me-2"></i>
                            <div class="d-flex flex-column">
                                <span class="fw-bold text-dark">{{ $exerciceActif->intitule ?? 'Exercice non défini' }}</span>
                                {{-- <span class="text-muted" style="font-size: 0.7rem;">
                                    @if($exerciceEnContexte)
                                        <i class="fa-solid fa-lock me-1"></i>Exercice Sélectionné
                                    @else
                                        Exercice Actif (Défaut)
                                    @endif
                                </span> --}}
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-down text-muted" style="font-size: 0.7rem;"></i>
                    </button>
                    <ul class="dropdown-menu w-100 shadow-lg border-0 rounded-lg p-2">
                        <li class="px-2 py-1 text-xs text-muted font-bold text-uppercase">Changer d'exercice</li>
                        @foreach($exercices as $exo)
                            <li>
                                <a class="dropdown-item rounded-md py-2 d-flex align-items-center justify-content-between {{ ($exerciceActif && $exerciceActif->id === $exo->id) ? 'active bg-primary text-white' : '' }}" 
                                   href="{{ route('exercice_comptable.switch', $exo->id) }}"
                                   data-exercice-switch="{{ $exo->id }}">
                                   <span>{{ $exo->intitule }}</span>
                                   @if($exerciceActif && $exerciceActif->id === $exo->id)
                                       {{-- Exercice actuellement sélectionné (session ou actif) --}}
                                       <span class="badge bg-success text-white ms-2" style="font-size: 0.6rem;">ACTIVÉ</span>
                                   @elseif($exo->is_active)
                                       {{-- Exercice par défaut global (non sélectionné actuellement) --}}
                                       <span class="badge bg-warning text-dark ms-2" style="font-size: 0.6rem;">PAR DÉFAUT</span>
                                   @endif
                                </a>
                            </li>
                        @endforeach
                        @if($exerciceEnContexte)
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-success font-bold rounded-md py-2" 
                                   href="{{ route('exercice_comptable.switch', 0) }}"
                                   data-exercice-switch="0">
                                    <i class="fa-solid fa-arrow-rotate-left me-2"></i> Quitter le contexte
                                </a>
                            </li>
                        @endif
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-primary font-bold" href="{{ route('exercice_comptable') }}">
                                <i class="fa-solid fa-cog me-2"></i> Gérer les exercices
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        @endif

            {{-- SECTION 1 : PILOTAGE --}}
        <div class="menu-section">
            @php
                $showPilotage = auth()->user()->hasPermission('compta.dashboard') || auth()->user()->hasPermission('admin.performance') || auth()->user()->hasPermission('tasks.view_daily');
            @endphp
            
            @if($showPilotage)
                <div class="menu-section-header">Pilotage</div>
                
                @php
                    // Celui qui TIENT la comptabilité ouverte va au tableau de
                    // bord d'administration : le créateur du dossier en fait
                    // partie, même si son compte ne porte aucun rôle.
                    $dashboardRoute = route('admin.dashboard');
                    if (!auth()->user()->gereLaComptabiliteCourante()) {
                        $dashboardRoute = route('comptable.comptdashboard');
                    } elseif ($isComptaAccountActive) {
                        $dashboardRoute = route('compta.dashboard');
                    }
                @endphp

                @if(auth()->user()->hasPermission('admin.performance'))
                    <a href="{{ route('admin.performance') }}" class="menu-link-new {{ request()->routeIs('admin.performance', 'admin.dashboard') ? 'active' : '' }}">
                        <i class="fa-solid fa-rocket"></i>
                        <span>Tableau de bord Admin</span>
                    </a>
                @endif

                @if(auth()->user()->hasPermission('compta.dashboard'))
                    <a href="{{ $dashboardRoute }}" class="menu-link-new {{ request()->routeIs('comptable.comptdashboard', 'compta.dashboard') ? 'active' : '' }}">
                        <i class="fa-solid fa-chart-pie"></i>
                        <span>Tableau de bord personnel</span>
                    </a>
                @endif

                @if(auth()->user()->hasPermission('notifications.index'))
                <a href="{{ route('notifications.index') }}" class="menu-link-new {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-bell"></i>
                    <span>Notifications</span>
                    @if(isset($unreadNotificationsCount) && $unreadNotificationsCount > 0)
                        <span class="badge bg-danger rounded-pill ms-auto">{{ $unreadNotificationsCount }}</span>
                    @endif
                </a>
                @endif



            @endif
        </div>

            {{-- SECTION 2 : PARAMÉTRAGE COMPTABLE (plan, tiers, journaux, trésorerie) --}}
            {{-- La fiche entreprise et la liaison avec les outils externes sont dans Paramètres. --}}
            @php
                $showConfig = auth()->user()->hasPermission('admin.config.plan_comptable') ||
                              auth()->user()->hasPermission('admin.config.plan_tiers') ||
                              auth()->user()->hasPermission('admin.config.journals') ||
                              auth()->user()->hasPermission('admin.config.tresorerie_posts');

                $showExport = auth()->user()->hasPermission('admin.export.hub');
            @endphp

            @if($showConfig)
            <div class="menu-section" data-section-id="configuration">
                <div class="menu-section-header">Paramétrage comptable</div>
                @if(auth()->user()->hasPermission('admin.config.plan_comptable'))
                <a href="{{ route('admin.config.plan_comptable') }}" class="menu-link-new {{ request()->routeIs('admin.config.plan_comptable') ? 'active' : '' }}">
                    <i class="fa-solid fa-book-bookmark"></i>
                    <span>Modèle de Plan</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('admin.config.plan_tiers'))
                <a href="{{ route('admin.config.plan_tiers') }}" class="menu-link-new {{ request()->routeIs('admin.config.plan_tiers') ? 'active' : '' }}">
                    <i class="fa-solid fa-address-book"></i>
                    <span>Modèle de Tiers</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('admin.config.journals'))
                <a href="{{ route('admin.config.journals') }}" class="menu-link-new {{ request()->routeIs('admin.config.journals') ? 'active' : '' }}">
                    <i class="fa-solid fa-swatchbook"></i>
                    <span>Modèle des Journaux</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('admin.config.tresorerie_posts'))
                <a href="{{ route('admin.config.tresorerie_posts') }}" class="menu-link-new {{ request()->routeIs('admin.config.tresorerie_posts') ? 'active' : '' }}">
                    <i class="fa-solid fa-wallet"></i>
                    <span>Postes de Trésorerie</span>
                </a>
                @endif
                {{-- @if(auth()->user()->hasPermission('admin.config.treasury_categories'))
                <a href="{{ route('admin.config.treasury_categories') }}" class="menu-link-new {{ request()->routeIs('admin.config.treasury_categories') ? 'active' : '' }}">
                    <i class="fa-solid fa-layer-group"></i>
                    <span>Catégories de Trésorerie</span>
                </a>
                @endif --}}
            </div>
            @endif

            {{-- SECTION IMPORT / EXPORT (Combiné) --}}
            @if(auth()->user()->hasPermission('admin.config.external_import') || $showExport)
            <div class="menu-section" data-section-id="import_export">
                <div class="menu-section-header">Import / Export</div>
                @if(auth()->user()->hasPermission('admin.config.external_import'))
                <a href="{{ route('admin.config.external_import') }}" class="menu-link-new {{ request()->routeIs('admin.config.external_import') ? 'active' : '' }}">
                    <i class="fa-solid fa-file-import"></i>
                    <span>Importation de données</span>
                </a>
                @endif
                @if($showExport)
                <a href="{{ route('admin.export.hub') }}" class="menu-link-new {{ request()->routeIs('admin.export.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-file-export"></i>
                    <span>Exportation de données</span>
                </a>
                @endif
            </div>
            @endif

            {{-- SECTION FUSION (Sous-entreprises uniquement) --}}
            @if(isset($currentCompany) && $currentCompany->parent_company_id && auth()->user()->hasPermission('admin.fusion.index'))
            <div class="menu-section" data-section-id="fusion">
                <div class="menu-section-header">Fusion & Démarrage</div>
                <a href="{{ route('admin.fusion.index') }}" class="menu-link-new {{ request()->routeIs('admin.fusion.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-bolt text-warning"></i>
                    <span>Fusion Données Mère</span>
                </a>
            </div>
            @endif

            {{-- SECTION 3 : GOUVERNANCE (Avec Opérations intégrées) --}}
            @php
                $hasGouvernance = auth()->user()->hasPermission('user_management') || 
                                  auth()->user()->hasPermission('admin.habilitations.index') ||
                                  auth()->user()->hasPermission('admin.switch') ||
                                  auth()->user()->hasPermission('admin.audit') ||
                                  auth()->user()->hasPermission('admin.access') ||
                                  auth()->user()->hasPermission('tasks.assign') ||
                                  auth()->user()->hasPermission('tasks.view_daily') ||
                                  auth()->user()->hasPermission('admin.approvals') ||
                                  auth()->user()->hasPermission('admin.tasks.index') ||
                                  auth()->user()->isAdmin();
            @endphp
            @if($hasGouvernance)
            <div class="menu-section" data-section-id="gouvernance">
                <div class="menu-section-header">Gouvernance</div>
                @if(auth()->user()->hasPermission('user_management'))
                <a href="{{ route('user_management') }}" class="menu-link-new {{ request()->routeIs('user_management') ? 'active' : '' }}">
                    <i class="fa-solid fa-user-shield"></i>
                    <span>Équipe & Permissions</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('admin.habilitations.index'))
                <a href="{{ route('admin.habilitations.index') }}" class="menu-link-new {{ request()->routeIs('admin.habilitations.index') ? 'active' : '' }}">
                    <i class="fa-solid fa-user-check"></i>
                    <span>Modification Habilitation</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('admin.switch'))
                <a href="{{ route('admin.switch') }}" class="menu-link-new {{ request()->routeIs('admin.switch') ? 'active' : '' }}">
                    <i class="fa-solid fa-repeat"></i>
                    <span>Switch Comptabilité</span>
                </a>
                @endif

                {{-- Intégration des Opérations --}}
                @if(auth()->user()->hasPermission('admin.audit'))
                <a href="{{ route('admin.audit') }}" class="menu-link-new {{ request()->routeIs('admin.audit') ? 'active' : '' }}">
                    <i class="fa-solid fa-history"></i>
                    <span>Traçabilité & Activités</span>
                </a>
                <a href="{{ route('admin.ia.dashboard') }}" class="menu-link-new {{ request()->routeIs('admin.ia.dashboard') ? 'active' : '' }}">
                    <i class="fa-solid fa-microchip"></i>
                    <span>Audit de l'IA</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('admin.audit'))
                <a href="{{ route('admin.archives') }}" class="menu-link-new {{ request()->routeIs('admin.archives') ? 'active' : '' }}">
                    <i class="fa-solid fa-box-archive"></i>
                    <span>Archive des suppressions</span>
                </a>
                <a href="{{ route('admin.imports.annulation') }}" class="menu-link-new {{ request()->routeIs('admin.imports.annulation') ? 'active' : '' }}">
                    <i class="fa-solid fa-rotate-left"></i>
                    <span>Annulation d'imports</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('admin.access'))
                <a href="{{ route('admin.access') }}" class="menu-link-new {{ request()->routeIs('admin.access') ? 'active' : '' }}">
                    <i class="fa-solid fa-lock-open"></i>
                    <span>Contrôle d'Accès</span>
                </a>
                @endif

                {{-- Quick Actions Sub-Section (Épurée) --}}
                @php
                    // La creation d'entreprise se fait depuis Mon Espace, plus depuis le menu.
                    $hasQuickActions = auth()->user()->hasPermission('admin.admins.create') ||
                                      auth()->user()->hasPermission('admin.secondary_admins.create');
                @endphp
                @if($hasQuickActions)
                <div class="mt-2 pt-2 border-top border-light">
                    <small class="text-muted text-uppercase px-3 mb-2 d-block" style="font-size: 0.65rem;">Création Rapide</small>
                    @if(auth()->user()->hasPermission('admin.admins.create'))
                    <a href="{{ route('admin.admins.create') }}" class="menu-link-quick {{ request()->routeIs('admin.admins.create') ? 'active' : '' }}">
                        <i class="fa-solid fa-user-plus"></i>
                        <span>Créer Administrateur</span>
                    </a>
                    @endif
                    @if(auth()->user()->hasPermission('admin.secondary_admins.create'))
                    <a href="{{ route('admin.secondary_admins.create') }}" class="menu-link-quick {{ request()->routeIs('admin.secondary_admins.create') ? 'active' : '' }}">
                        <i class="fa-solid fa-user-gear"></i>
                        <span>Créer Admin Sécondaire</span>
                    </a>
                    @endif
                </div>
                @endif

                {{-- Gestion des Tâches (intégrée dans Gouvernance) --}}
                @php
                    $hasTasks = auth()->user()->hasPermission('tasks.assign') || 
                                auth()->user()->hasPermission('tasks.view_daily') ||
                                auth()->user()->hasPermission('admin.approvals') ||
                                auth()->user()->hasPermission('admin.tasks.index');
                @endphp
                @if($hasTasks)
                <div class="mt-2 pt-2 border-top border-light">
                    <small class="text-muted text-uppercase px-3 mb-2 d-block" style="font-size: 0.65rem;">Gestion des Tâches</small>
                    @if(auth()->user()->hasPermission('tasks.assign') || auth()->user()->hasPermission('admin.tasks.index'))
                    <a href="{{ route('admin.tasks.index') }}" class="menu-link-new {{ request()->routeIs('admin.tasks.index') ? 'active' : '' }}">
                        <i class="fa-solid fa-file-pen"></i>
                        <span>Assigner Tâche</span>
                        @if(isset($tasksSentCount) && $tasksSentCount > 0)
                            <span class="badge bg-soft-primary text-primary rounded-pill ms-auto">{{ $tasksSentCount }}</span>
                        @endif
                    </a>
                    @endif
                    @if(auth()->user()->hasPermission('tasks.view_daily'))
                    <a href="{{ route('admin.tasks.daily') }}" class="menu-link-new {{ request()->routeIs('admin.tasks.daily') ? 'active' : '' }}">
                        <i class="fa-solid fa-list-check"></i>
                        <span>Tâches Quotidiennes</span>
                        @if(isset($tasksReceivedCompletedCount) && $tasksReceivedCompletedCount > 0)
                            <span class="badge bg-soft-success text-success rounded-pill ms-auto">{{ $tasksReceivedCompletedCount }}</span>
                        @endif
                    </a>
                    @endif
                    @if(auth()->user()->hasPermission('admin.approvals'))
                    <a href="{{ route('admin.approvals') }}" class="menu-link-new {{ request()->routeIs('admin.approvals') ? 'active' : '' }}">
                        <i class="fa-solid fa-stamp"></i>
                        <span>Approbations</span>
                        @if(isset($pendingApprovalsCount) && $pendingApprovalsCount > 0)
                            <span class="badge bg-soft-warning text-warning ms-auto">
                                {{ $pendingApprovalsCount }}
                            </span>
                        @endif
                    </a>
                    @endif
                </div>
                @endif
            </div>
            @endif


        @if ($isComptaAccountActive && (!auth()->user()->isSuperAdmin() || $isSwitched))
            {{-- MODE COMPTABILITÉ ACTIVE --}}


            {{-- Traitement --}}
            @php
                $showTraitement = auth()->user()->hasPermission('modal_saisie_direct') || 
                                  auth()->user()->hasPermission('accounting_entry_list') || 
                                  auth()->user()->hasPermission('brouillons.index') || 
                                  auth()->user()->hasPermission('immobilisations.index') || 
                                  auth()->user()->hasPermission('exercice_comptable');
            @endphp
            @if ($showTraitement)
            <div class="menu-section" data-section-id="traitement">
                <div class="menu-section-header">Traitement</div>
                @if(auth()->user()->hasPermission('modal_saisie_direct'))
                <a href="{{ route('accounting_entry_real', ['open' => 1]) }}" class="menu-link-new {{ request()->routeIs('accounting_entry_real') ? 'active' : '' }}">
                    <i class="fa-solid fa-plus-circle"></i>
                    <span>Nouvelle saisie</span>
                </a>
                @endif
                {{-- Entrées IA : grisées si l'IA n'est pas activée pour l'entreprise ($iaActive, IaServiceProvider) --}}
                @php $iaOff = empty($iaActive); @endphp
                <a href="{{ route('ecriture.bulk-scan') }}" class="menu-link-new {{ request()->routeIs('ecriture.bulk-scan') ? 'active' : '' }} {{ $iaOff ? 'ia-off' : '' }}" @if($iaOff) title="Abonnement supérieur requis" @endif>
                    <i class="fa-solid fa-copy"></i>
                    <span>Centre de Scan</span>@if($iaOff)<i class="fa-solid fa-lock ia-off-cadenas"></i>@endif
                </a>
                <a href="{{ route('excel_ia.index') }}" class="menu-link-new {{ request()->routeIs('excel_ia.*') ? 'active' : '' }} {{ $iaOff ? 'ia-off' : '' }}" @if($iaOff) title="Abonnement supérieur requis" @endif>
                    <i class="fa-solid fa-robot text-primary"></i>
                    <span>Analyse Comptable IA</span>@if($iaOff)<i class="fa-solid fa-lock ia-off-cadenas"></i>@endif
                </a>
                <a href="{{ route('admin.ia.chat') }}" class="menu-link-new {{ request()->routeIs('admin.ia.chat') ? 'active' : '' }} {{ $iaOff ? 'ia-off' : '' }}" @if($iaOff) title="Abonnement supérieur requis" @endif>
                    <i class="fa-solid fa-user-astronaut text-info"></i>
                    <span>Assistant IA Premium</span>@if($iaOff)<i class="fa-solid fa-lock ia-off-cadenas"></i>@endif
                </a>
                @if($iaOff)
                <style>.menu-link-new.ia-off{opacity:.5;filter:grayscale(1)}.menu-link-new.ia-off:hover{opacity:.75}.menu-link-new .ia-off-cadenas{margin-left:auto;font-size:11px;width:auto!important}</style>
                @endif
                @if(auth()->user()->hasPermission('accounting_entry_list'))
                <a href="{{ route('ecriture.hub') }}" class="menu-link-new {{ request()->routeIs('ecriture.hub') ? 'active' : '' }}">
                    <i class="fa-solid fa-layer-group"></i>
                    <span>Hub des Journaux</span>
                </a>
                @if(auth()->user()->hasPermission('plan_tiers'))
                <a href="{{ route('plan_tiers.hub') }}" class="menu-link-new {{ request()->routeIs('plan_tiers.hub') ? 'active' : '' }}">
                    <i class="fa-solid fa-address-book"></i>
                    <span>Hub des Tiers</span>
                </a>
                @endif
                <a href="{{ route('accounting_entry_list') }}" class="menu-link-new {{ request()->routeIs('accounting_entry_list') ? 'active' : '' }}">
                    <i class="fa-solid fa-list-check"></i>
                    <span>Liste des écritures</span>
                </a>
                <a href="{{ route('lettrage.index') }}" class="menu-link-new {{ request()->routeIs('lettrage.index') ? 'active' : '' }}">
                    <i class="fa-solid fa-link"></i>
                    <span>Lettrage des Tiers</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('ecriture.rejected'))
                <a href="{{ route('ecriture.rejected') }}" class="menu-link-new {{ request()->routeIs('ecriture.rejected') ? 'active' : '' }}">
                    <i class="fa-solid fa-file-circle-xmark"></i>
                    <span>Écritures rejetées</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('brouillons.index'))
                <a href="{{ route('brouillons.index') }}" class="menu-link-new {{ request()->routeIs('brouillons.index') ? 'active' : '' }}">
                    <i class="fa-solid fa-file-pen"></i>
                    <span>Brouillons</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('exercice_comptable'))
                <a href="{{ route('exercice_comptable') }}" class="menu-link-new {{ request()->routeIs('exercice_comptable') ? 'active' : '' }}">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>Exercice comptable</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('immobilisations.index'))
                <a href="{{ route('immobilisations.index') }}" class="menu-link-new {{ request()->routeIs('immobilisations.index') ? 'active' : '' }}">
                    <i class="fa-solid fa-city"></i>
                    <span>Immobilisations</span>
                </a>
                @endif

                {{-- Rapprochement Bancaire déplacé dans Traitement --}}
                <a href="{{ route('rapprochement.index') }}" class="menu-link-new {{ request()->routeIs('rapprochement.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-balance-scale text-emerald-600"></i>
                    <span>Rapprochement Bancaire</span>
                </a>
            </div>
            @endif

            {{-- SECTION : CORRECTION ÉCRITURE --}}
            <div class="menu-section">
                <div class="menu-section-header">Correction Écriture</div>
                <a href="{{ route('adjustment.duplicates') }}" class="menu-link-new {{ request()->routeIs('adjustment.duplicates') ? 'active' : '' }}">
                    <i class="fa-solid fa-clone"></i>
                    <span>Détection de doublons</span>
                </a>
                <a href="{{ route('adjustment.bulk_edit') }}" class="menu-link-new {{ request()->routeIs('adjustment.bulk_edit') ? 'active' : '' }}">
                    <i class="fa-solid fa-list-check"></i>
                    <span>Modification par lot</span>
                </a>
                <a href="{{ route('adjustment.reimputation') }}" class="menu-link-new {{ request()->routeIs('adjustment.reimputation') ? 'active' : '' }}">
                    <i class="fa-solid fa-right-left"></i>
                    <span>Réimputation</span>
                </a>
                <a href="{{ route('adjustment.copie') }}" class="menu-link-new {{ request()->routeIs('adjustment.copie') ? 'active' : '' }}">
                    <i class="fa-solid fa-copy"></i>
                    <span>Copie d'écritures</span>
                </a>
            </div>

            {{-- ANALYTIQUE --}}
            @php
                $showAnalytique = auth()->user()->hasPermission('analytique.axes.index') || 
                                  auth()->user()->hasPermission('analytique.sections.index') || 
                                  auth()->user()->hasPermission('analytique.regles.index') || 
                                  auth()->user()->hasPermission('analytique.balance');
            @endphp
            @if ($showAnalytique)
            <div class="menu-section">
                <div class="menu-section-header">Analytique</div>
                @if(auth()->user()->hasPermission('analytique.axes.index'))
                <a href="{{ route('analytique.axes.index') }}" class="menu-link-new {{ request()->routeIs('analytique.axes.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-layer-group"></i>
                    <span>Axes analytiques</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('analytique.sections.index'))
                <a href="{{ route('analytique.sections.index') }}" class="menu-link-new {{ request()->routeIs('analytique.sections.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-shapes"></i>
                    <span>Sections analytiques</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('analytique.regles.index'))
                <a href="{{ route('analytique.regles.index') }}" class="menu-link-new {{ request()->routeIs('analytique.regles.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-gears"></i>
                    <span>Règles de ventilation</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('analytique.balance'))
                <a href="{{ route('analytique.balance') }}" class="menu-link-new {{ request()->routeIs('analytique.balance') ? 'active' : '' }}">
                    <i class="fa-solid fa-chart-line"></i>
                    <span>Balance analytique</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('analytique.grand_livre'))
                <a href="{{ route('analytique.grand_livre') }}" class="menu-link-new {{ request()->routeIs('analytique.grand_livre') ? 'active' : '' }}">
                    <i class="fa-solid fa-file-contract"></i>
                    <span>Grand livre analytique</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('analytique.resultat') || auth()->user()->hasPermission('analytique.balance'))
                <a href="{{ route('analytique.resultat') }}" class="menu-link-new {{ request()->routeIs('analytique.resultat') ? 'active' : '' }}">
                    <i class="fa-solid fa-chart-pie"></i>
                    <span>Résultat analytique</span>
                </a>
                <a href="{{ route('analytique.rapport') }}" class="menu-link-new {{ request()->routeIs('analytique.rapport*') ? 'active' : '' }}">
                    <i class="fa-solid fa-table-cells"></i>
                    <span>Rapport analytique</span>
                </a>
                <a href="{{ route('analytique.etats') }}" class="menu-link-new {{ request()->routeIs('analytique.etats') ? 'active' : '' }}">
                    <i class="fa-solid fa-layer-group"></i>
                    <span>États analytiques</span>
                </a>
                <a href="{{ route('analytique.etat', 'exploitation') }}" class="menu-link-new {{ request()->is('analytique/etats/exploitation') ? 'active' : '' }}">
                    <i class="fa-solid fa-calendar-days"></i>
                    <span>Exploitation mensuelle analytique</span>
                </a>
                <a href="{{ route('analytique.etat', 'bilan') }}" class="menu-link-new {{ request()->is('analytique/etats/bilan') ? 'active' : '' }}">
                    <i class="fa-solid fa-scale-balanced"></i>
                    <span>Bilan analytique</span>
                </a>
                <a href="{{ route('analytique.etat', 'tft') }}" class="menu-link-new {{ request()->is('analytique/etats/tft') ? 'active' : '' }}">
                    <i class="fa-solid fa-money-bill-transfer"></i>
                    <span>TFT analytique</span>
                </a>
                @endif
            </div>
            @endif

            {{-- Rapports Comptables --}}
            @php
                $showRapports = auth()->user()->hasPermission('accounting_ledger') || 
                                auth()->user()->hasPermission('accounting_balance');
            @endphp
            @if ($showRapports)
            <div class="menu-section">
                <div class="menu-section-header">Rapports</div>
                @if(auth()->user()->hasPermission('accounting_ledger'))
                <a href="{{ route('accounting_ledger') }}" class="menu-link-new {{ request()->is('accounting_ledger') ? 'active' : '' }}">
                    <i class="fa-solid fa-file-invoice"></i>
                    <span>Grand livre</span>
                </a>
                <a href="{{ route('accounting_ledger_tiers') }}" class="menu-link-new {{ request()->is('accounting_ledger_tiers') ? 'active' : '' }}">
                    <i class="fa-solid fa-address-book"></i>
                    <span>Grand livre des tiers</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('accounting_balance'))
                <a href="{{ route('accounting_balance') }}" class="menu-link-new {{ request()->is('accounting_balance') ? 'active' : '' }}">
                    <i class="fa-solid fa-scale-balanced"></i>
                    <span>Balance</span>
                </a>
                <a href="{{ route('accounting_balance_tiers') }}" class="menu-link-new {{ request()->is('accounting_balance_tiers') ? 'active' : '' }}">
                    <i class="fa-solid fa-scale-balanced"></i>
                    <span>Balance des tiers</span>
                </a>
                @endif
            </div>
            @endif

            {{-- États Financiers --}}
            @php
                $showEtatsFinanciers = auth()->user()->hasPermission('bilan') || 
                                       auth()->user()->hasPermission('compte_resultat');
            @endphp
            @if ($showEtatsFinanciers)
            <div class="menu-section">
                <div class="menu-section-header">ETATS FINANCIERS</div>
                @if(auth()->user()->hasPermission('bilan'))
                <a href="{{ route('reporting.bilan') }}" class="menu-link-new {{ request()->routeIs('reporting.bilan') ? 'active' : '' }}">
                    <i class="fa-solid fa-list-ol"></i>
                    <span>Bilan Actif/Passif</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('compte_resultat'))
                <a href="{{ route('reporting.resultat') }}" class="menu-link-new {{ request()->routeIs('reporting.resultat') ? 'active' : '' }}">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                    <span>Compte de Résultat</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('compte_resultat'))
                <a href="{{ route('reporting.monthly_resultat') }}" class="menu-link-new {{ request()->routeIs('reporting.monthly_resultat') ? 'active' : '' }}">
                    <i class="fa-solid fa-calendar-week"></i>
                    <span>Compte d'Exp. Mensuel</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('bilan'))
                <a href="{{ route('reporting.tft') }}" class="menu-link-new {{ request()->routeIs('reporting.tft') ? 'active' : '' }}">
                    <i class="fa-solid fa-money-bill-transfer"></i>
                    <span>Flux de Trésorerie (TFT)</span>
                </a>
                @endif
                @if(auth()->user()->hasPermission('bilan'))
                <a href="{{ route('reporting.tft_personalized') }}" class="menu-link-new {{ request()->routeIs('reporting.tft_personalized') ? 'active' : '' }}">
                    <i class="fa-solid fa-calendar-days"></i>
                    <span>TFT Mensuel</span>
                </a>
                @endif
            </div>
            @endif

            {{-- DOCUMENT COMPTABLE --}}
            @php
                $showDocumentComptable = auth()->user()->hasPermission('bilan');
            @endphp
            @if ($showDocumentComptable)
            <div class="menu-section">
                <div class="menu-section-header">DOCUMENT COMPTABLE</div>
                {{-- Liasse Système Normal (SN) — CA > 50 M FCFA --}}
                <a href="{{ route('reporting.liasse.regime', ['regime' => 'sn']) }}"
                   class="menu-link-new {{ request()->is('reporting/liasse/sn*') ? 'active' : '' }}"
                   title="Système Normal — Entreprises CA > 50M FCFA">
                    <i class="fa-solid fa-file-invoice" style="{{ request()->is('reporting/liasse/sn*') ? '' : 'color:#2563eb' }}"></i>
                    <span>Liasse Fiscale <span class="badge bg-primary ms-1" style="font-size:0.6rem;vertical-align:middle;">SN</span></span>
                </a>
                {{-- Liasse Système Minimal de Trésorerie (SMT) — CA ≤ 50 M FCFA --}}
                <a href="{{ route('reporting.liasse.regime', ['regime' => 'smt']) }}"
                   class="menu-link-new {{ request()->is('reporting/liasse/smt*') ? 'active' : '' }}"
                   title="Système Minimal de Trésorerie — Entreprises CA ≤ 50M FCFA">
                    <i class="fa-solid fa-file-lines" style="{{ request()->is('reporting/liasse/smt*') ? '' : 'color:#d97706' }}"></i>
                    <span>Liasse Fiscale <span class="badge ms-1" style="font-size:0.6rem;vertical-align:middle;background:#d97706;color:#fff;">SMT</span></span>
                </a>
            </div>
            @endif


        @else
            {{-- MODE GOUVERNANCE (Pas de compte actif) --}}
            @if (auth()->user()->isAdmin() && !auth()->user()->isSuperAdmin())
            <div class="menu-section">
                <div class="menu-section-header">Organisation</div>
                <a href="{{ route('compta_accounts.index') }}" class="menu-link-new {{ request()->routeIs('compta_accounts.index') ? 'active' : '' }}">
                    <i class="fa-solid fa-building"></i>
                    <span>Mes Compagnies</span>
                </a>
                @if(auth()->user()->aAccesMonEspace())
                <a href="{{ route('accountant.space', ['page' => 'companies']) }}" class="menu-link-new">
                    <i class="fa-solid fa-briefcase"></i>
                    <span>Mon Espace</span>
                </a>
                @endif
                <a href="{{ route('user_management') }}" class="menu-link-new {{ request()->routeIs('user_management') ? 'active' : '' }}">
                    <i class="fa-solid fa-user-group"></i>
                    <span>Équipe & Permissions</span>
                </a>
            </div>

            <div class="menu-section">
                <div class="menu-section-header">Support</div>
                <a href="#" class="menu-link-new text-muted" title="Bientôt disponible">
                    <i class="fa-solid fa-history"></i>
                    <span>Traçabilité & Activités</span>
                    <span class="badge bg-soft-primary text-primary ms-auto" style="font-size: 10px;">Pro</span>
                </a>
            </div>
            @endif

            @if (auth()->user()->isSuperAdmin())
                {{-- Garder l'existant pour Super Admin si non géré par superadmin_sidebar --}}
                <div class="menu-section">
                    <div class="menu-section-header">Paramétrage SuperAdmin</div>
                    <a href="{{ route('superadmin.liaisons.index') }}" class="menu-link-new {{ request()->routeIs('superadmin.liaisons.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-link"></i>
                        <span>Liaisons SELFLOW</span>
                    </a>
                    <a href="{{ route('plan_comptable') }}" class="menu-link-new">
                        <i class="fa-solid fa-book"></i>
                        <span>Plan comptable</span>
                    </a>
                </div>
            @endif
        @endif
        @else
            {{-- MENU POUR MON ESPACE (GÉRANT / COMPTABLE) --}}
            <div class="menu-section">
                <div class="menu-section-header">Mon Espace</div>
                
                <a href="{{ route('accountant.space') }}?page=dashboard" 
                   class="menu-link-new {{ (!in_array(request('page'), ['companies', 'collaborators', 'fusion', 'informations', 'chat', 'corbeille'], true)) ? 'active' : '' }}"
                   data-page-link="dashboard"
                   onclick="if(window.showSection) { showSection('dashboard'); return false; }">
                    <i class="fa-solid fa-th-large"></i>
                    <span>Tableau de bord</span>
                </a>

                <a href="{{ route('accountant.space') }}?page=companies" 
                   class="menu-link-new {{ (request('page') === 'companies') ? 'active' : '' }}"
                   data-page-link="companies"
                   onclick="if(window.showSection) { showSection('companies'); return false; }">
                    <i class="fa-solid fa-building"></i>
                    <span>Mes Sociétés</span>
                </a>

                <a href="{{ route('accountant.space') }}?page=collaborators" 
                   class="menu-link-new {{ (request('page') === 'collaborators') ? 'active' : '' }}"
                   data-page-link="collaborators"
                   onclick="if(window.showSection) { showSection('collaborators'); return false; }">
                    <i class="fa-solid fa-users"></i>
                    <span>Collaborateurs</span>
                </a>

                @if(auth()->user()->peutFusionner())
                <a href="{{ route('accountant.space') }}?page=fusion" 
                   class="menu-link-new {{ (request('page') === 'fusion') ? 'active' : '' }}"
                   data-page-link="fusion"
                   onclick="if(window.showSection) { showSection('fusion'); return false; }">
                    <i class="fa-solid fa-code-branch"></i>
                    <span>Fusion & Déversement</span>
                </a>
                @endif

                <a href="{{ route('accountant.space') }}?page=informations"
                   class="menu-link-new {{ (request('page') === 'informations') ? 'active' : '' }}"
                   data-page-link="informations"
                   onclick="if(window.showSection) { showSection('informations'); return false; }">
                    <i class="fa-solid fa-circle-info"></i>
                    <span>Informations</span>
                </a>

                <a href="{{ route('accountant.space') }}?page=corbeille"
                   class="menu-link-new {{ (request('page') === 'corbeille') ? 'active' : '' }}"
                   data-page-link="corbeille"
                   onclick="if(window.showSection) { showSection('corbeille'); return false; }">
                    <i class="fa-solid fa-trash-can"></i>
                    <span>Corbeille</span>
                </a>

                <a href="{{ route('accountant.space') }}?page=chat" 
                   class="menu-link-new {{ (request('page') === 'chat') ? 'active' : '' }}"
                   data-page-link="chat"
                   onclick="if(window.showSection) { showSection('chat'); return false; }">
                    <i class="fa-solid fa-comments"></i>
                    <span>Messagerie</span>
                </a>
            </div>

            <div class="menu-section" style="margin-top: auto; padding-top: 16px; border-top: 1px solid #f1f5f9;">
                <form method="POST" action="{{ route('accountant.space.bulk_generate') }}" onsubmit="return confirm('Générer automatiquement les codes pour toutes les entreprises sans code ?');">
                    @csrf
                    <button type="submit" class="menu-link-new text-success w-100 border-0 bg-transparent text-start py-2" style="font-size: 13px; color: #10b981;">
                        <i class="fa-solid fa-magic"></i>
                        <span>Auto-générer codes</span>
                    </button>
                </form>
                @if(auth()->user()->peutCreerDesSocietes())
                <button onclick="document.getElementById('modal-new-company').classList.add('show')" class="menu-link-new text-primary w-100 border-0 bg-transparent text-start py-2" style="font-size: 13px; color: #1e40af;">
                    <i class="fa-solid fa-plus"></i>
                    <span>Nouvelle société</span>
                </button>
                @endif
                <button onclick="document.getElementById('modal-new-member').classList.add('show')" class="menu-link-new text-violet w-100 border-0 bg-transparent text-start py-2" style="font-size: 13px; color: #8b5cf6;">
                    <i class="fa-solid fa-user-plus"></i>
                    <span>Nouveau membre</span>
                </button>
            </div>
        @endif
    </nav>

    @auth
    <div class="sidebar-footer">
        <div class="flex items-center justify-between">
            <a href="#" class="user-profile-mini">
                <div class="user-avatar-sidebar">
                    {{ auth()->user()->initiales }}
                </div>
                <div class="user-info-sidebar">
                    <span class="user-name-sidebar">@if($isSwitched && auth()->user()->isSuperAdmin()) Administrateur @else {{ auth()->user()->name }} @endif</span>
                    <span class="user-role-sidebar">@if($isSwitched && auth()->user()->isSuperAdmin()) Administrateur @else {{ auth()->user()->role }} @endif</span>
                </div>
            </a>
            <a href="#" class="logout-btn-sidebar" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                <i class="fa-solid fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
    @endauth
</div>

<script>
// Intercepteur pour forcer le rechargement complet après changement d'exercice
document.addEventListener('DOMContentLoaded', function() {
    const exerciceSwitchLinks = document.querySelectorAll('[data-exercice-switch]');
    
    exerciceSwitchLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const url = this.getAttribute('href');
            
            // Afficher un indicateur de chargement
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Changement en cours...';
            this.style.pointerEvents = 'none';
            
            // Faire la requête de switch
            fetch(url, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                credentials: 'same-origin'
            })
            .then(response => response.json())
            .then(data => {
                // Recharger complètement la page pour appliquer le nouveau contexte
                window.location.reload();
            })
            .catch(error => {
                console.error('Erreur lors du changement d\'exercice:', error);
                // Fallback: redirection classique
                window.location.href = url;
            });
        });
    });
});
</script>
@endif

@php
    $menuPrepare = \App\Support\MenuLateral::preparer(
        ob_get_clean(),
        $hiddenPageUris ?? [],
        session(\App\Support\MenuLateral::SESSION)
    );
    if (!$isInAccountantSpace && $menuPrepare['courante']) {
        session([\App\Support\MenuLateral::SESSION => $menuPrepare['courante']]);
    }
@endphp

@if(!$isInAccountantSpace)
    <style>
        /* Seule la rubrique de l'onglet courant est montrée, dès le premier affichage. */
        .sidebar-new .menu-section[data-section-id]:not([data-rubrique-courante]) { display: none; }
    </style>
    @include('components.navbar_horizontal', [
        'rubriquesMenu' => $menuPrepare['rubriques'],
        'rubriqueCourante' => $menuPrepare['courante'],
    ])
@endif

{!! $menuPrepare['html'] !!}

@include('components.navigation_instantanee')

<!-- Ancien sidebar (supprimé car doublon inutile) -->



{{-- Les pages masquées par le super admin sont retirées du menu côté serveur (MenuLateral). --}}
