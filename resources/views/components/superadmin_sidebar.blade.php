{{-- Le sidebar superadmin utilise les mêmes styles que le sidebar utilisateur définis dans sidebar.blade.php --}}

<div class="sidebar-new" id="sidebar-navigation">
    <div class="sidebar-header">
        <div class="brand-container">
            <img src="data:image/png;base64,{{ trim(file_get_contents(public_path('assets/img/comptaflow-logo.png.b64'))) }}" alt="Logo officiel COMPTAFLOW" class="brand-logo-image" width="52" height="52" style="width:52px;height:52px;object-fit:contain;display:block;flex-shrink:0;">
            <div class="brand-text">
                <h1 class="brand-title">Flow Compta</h1>
                <div class="role-badge-sidebar">Super Admin</div>
            </div>
        </div>
    </div>

    <nav class="sidebar-nav">
        {{-- SECTION 1 : PILOTAGE --}}
        <div class="menu-section">
            <div class="menu-section-header">Pilotage</div>
            
            @if(auth()->user()->hasPermission('superadmin.dashboard'))
            <a href="{{ route('superadmin.dashboard') }}" class="menu-link-new {{ request()->routeIs('superadmin.dashboard') ? 'active' : '' }}">
                <i class="fa-solid fa-rocket"></i>
                <span>Tableau de bord SuperAdmin</span>
            </a>
            @endif

            @if(auth()->user()->hasPermission('superadmin.activities'))
            <a href="{{ route('superadmin.activities') }}" class="menu-link-new {{ request()->routeIs('superadmin.activities') ? 'active' : '' }}">
                <i class="fa-solid fa-chart-pie"></i>
                <span>Suivi des Activités</span>
            </a>
            @endif

            @if(auth()->user()->hasPermission('superadmin.reports'))
            <a href="{{ route('superadmin.reports') }}" class="menu-link-new {{ request()->routeIs('superadmin.reports') ? 'active' : '' }}">
                <i class="fa-solid fa-chart-line"></i>
                <span>Rapports Performance</span>
            </a>
            @endif

            <a href="{{ route('notifications.index') }}" class="menu-link-new {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
                <i class="fa-solid fa-bell"></i>
                <span>Notifications</span>
                @if(isset($unreadNotificationsCount) && $unreadNotificationsCount > 0)
                    <span class="badge bg-danger rounded-pill ms-auto">{{ $unreadNotificationsCount }}</span>
                @endif
            </a>

            <a href="{{ route('superadmin.honoraires') }}" class="menu-link-new {{ request()->routeIs('superadmin.honoraires*') ? 'active' : '' }}">
                <i class="fa-solid fa-money-check-dollar"></i>
                <span>Honoraires & Abonnements</span>
            </a>
        </div>

        {{-- SECTION NOUVELLE : ADMINISTRATION INTERNE --}}
        @if(auth()->user()->hasPermission('superadmin.secondary.index'))
        <div class="menu-section">
            <div class="menu-section-header">Administration Interne</div>
            
            <a href="{{ route('superadmin.secondary.index') }}" class="menu-link-new {{ request()->is('superadmin/secondary-admins') ? 'active' : '' }}">
                <i class="fa-solid fa-user-tie"></i>
                <span>Super Admins Secondaires</span>
            </a>

            <a href="{{ route('superadmin.secondary.create') }}" class="menu-link-new {{ request()->routeIs('superadmin.secondary.create') ? 'active' : '' }}">
                <i class="fa-solid fa-user-gear"></i>
                <span>Créer super admin secondaire</span>
            </a>
        </div>
        @endif

        {{-- RUBRIQUE PRINCIPALE : LIAISONS COMPTA-APK --}}
        <div class="menu-section">
            <div class="menu-section-header">Liaison COMPTA-APK</div>
            <a href="{{ route('superadmin.liaison_compta.maison') }}" class="menu-link-new {{ request()->routeIs('superadmin.liaison_compta.maison') ? 'active' : '' }}">
                <i class="fa-solid fa-diagram-project"></i>
                <span>APPLICATION MAISON — LA SUITE FLOW</span>
            </a>
            <a href="{{ route('superadmin.liaison_compta.externe') }}" class="menu-link-new {{ request()->routeIs('superadmin.liaison_compta.externe') ? 'active' : '' }}">
                <i class="fa-solid fa-plug"></i>
                <span>APPLICATION EXTERNE</span>
            </a>
            <a href="{{ route('superadmin.cga.index') }}" class="menu-link-new {{ request()->routeIs('superadmin.cga.*') ? 'active' : '' }}">
                <i class="fa-solid fa-right-to-bracket"></i>
                <span>CGA CONNECT</span>
            </a>
            <a href="{{ route('superadmin.integration-docs.index') }}" class="menu-link-new {{ request()->routeIs('superadmin.integration-docs.*') ? 'active' : '' }}">
                <i class="fa-solid fa-book-open"></i>
                <span>Documentation des intégrations</span>
            </a>
            <a href="{{ route('superadmin.liaisons.index') }}" class="menu-link-new {{ request()->routeIs('superadmin.liaisons.*') ? 'active' : '' }}">
                <i class="fa-solid fa-link"></i>
                <span>Anciennes liaisons SELFLOW</span>
            </a>
        </div>

        {{-- SECTION 2 : GOUVERNANCE --}}
        <div class="menu-section">
            <div class="menu-section-header">Gouvernance</div>
            
            @if(auth()->user()->hasPermission('superadmin.entities'))
            <a href="{{ route('superadmin.entities') }}" class="menu-link-new {{ request()->routeIs('superadmin.entities', 'superadmin.companies.*') ? 'active' : '' }}">
                <i class="fa-solid fa-sitemap"></i>
                <span>Gestion des Entités</span>
            </a>
            @endif

            @if(auth()->user()->hasPermission('superadmin.users'))
            <a href="{{ route('superadmin.users') }}" class="menu-link-new {{ request()->routeIs('superadmin.users', 'superadmin.users.*', 'superadmin.admins.*') ? 'active' : '' }}">
                <i class="fa-solid fa-user-shield"></i>
                <span>Gestion Utilisateurs</span>
            </a>
            @endif

            @if(auth()->user()->hasPermission('superadmin.accounting.index'))
            <a href="{{ route('superadmin.accounting.index') }}" class="menu-link-new {{ request()->routeIs('superadmin.accounting.*') ? 'active' : '' }}">
                <i class="fa-solid fa-calculator"></i>
                <span>Gestion comptabilités</span>
            </a>
            @endif

            <a href="{{ route('superadmin.packs') }}" class="menu-link-new {{ request()->routeIs('superadmin.packs*') ? 'active' : '' }}">
                <i class="fa-solid fa-gem"></i>
                <span>Offres & Abonnements</span>
            </a>

            <a href="{{ route('superadmin.liaisons.index') }}" class="menu-link-new {{ request()->routeIs('superadmin.liaisons.*') ? 'active' : '' }}">
                <i class="fa-solid fa-link"></i>
                <span>Liaisons SELFLOW</span>
            </a>
            <a href="{{ route('superadmin.payloads.index') }}" class="menu-link-new {{ request()->routeIs('superadmin.payloads.*') ? 'active' : '' }}">
                <i class="fa-solid fa-file-lines"></i>
                <span>Contrats de payload API</span>
            </a>

            <a href="{{ route('superadmin.affectations') }}" class="menu-link-new {{ request()->routeIs('superadmin.affectations*') ? 'active' : '' }}">
                <i class="fa-solid fa-user-plus"></i>
                <span>Affectations</span>
            </a>

            <a href="{{ route('superadmin.archives') }}" class="menu-link-new {{ request()->routeIs('superadmin.archives*') ? 'active' : '' }}">
                <i class="fa-solid fa-box-archive"></i>
                <span>Archive des suppressions</span>
            </a>

            <a href="{{ route('superadmin.corbeille') }}" class="menu-link-new {{ request()->routeIs('superadmin.corbeille*') ? 'active' : '' }}">
                <i class="fa-solid fa-trash-can-arrow-up"></i>
                <span>Corbeille</span>
            </a>

            <a href="{{ route('superadmin.mot_de_passe') }}" class="menu-link-new {{ request()->routeIs('superadmin.mot_de_passe*') ? 'active' : '' }}">
                <i class="fa-solid fa-key"></i>
                <span>Mon mot de passe</span>
            </a>


            {{-- SECTION : CRÉATION RAPIDE --}}
            <div class="menu-section-header mt-4">Création Rapide</div>

            <a href="{{ route('superadmin.companies.create') }}" class="menu-link-new {{ request()->routeIs('superadmin.companies.create') ? 'active' : '' }}">
                <i class="fa-solid fa-plus-circle"></i>
                <span>Créer Entreprise</span>
            </a>


            <a href="{{ route('superadmin.admins.create') }}" class="menu-link-new {{ request()->routeIs('superadmin.admins.create') ? 'active' : '' }}">
                <i class="fa-solid fa-user-shield"></i>
                <span>Créer Administrateur</span>
            </a>

            <a href="{{ route('admin.secondary_admins.create') }}" class="menu-link-new {{ request()->routeIs('admin.secondary_admins.create') ? 'active' : '' }}">
                <i class="fa-solid fa-user-check"></i>
                <span>Créer administrateur secondaire</span>
            </a>

            <a href="{{ route('superadmin.accounting.create') }}" class="menu-link-new {{ request()->routeIs('superadmin.accounting.create') ? 'active' : '' }}">
                <i class="fa-solid fa-calculator"></i>
                <span>Créer comptabilité</span>
            </a>

            <a href="{{ route('superadmin.users.create') }}" class="menu-link-new {{ request()->routeIs('superadmin.users.create') ? 'active' : '' }}">
                <i class="fa-solid fa-user-plus"></i>
                <span>Créer comptable</span>
            </a>

            <a href="{{ route('superadmin.habilitations.index') }}" class="menu-link-new {{ request()->routeIs('superadmin.habilitations.*') ? 'active' : '' }}">
                <i class="fa-solid fa-user-check"></i>
                <span>Modification Habilitation</span>
            </a>

            @if(auth()->user()->hasPermission('superadmin.access'))
            <a href="{{ route('superadmin.access') }}" class="menu-link-new {{ request()->routeIs('superadmin.access*') ? 'active' : '' }}">
                <i class="fa-solid fa-lock"></i>
                <span>Contrôle d'Accès</span>
            </a>
            @endif

            @if(auth()->user()->hasPermission('superadmin.switch'))
            <a href="{{ route('superadmin.switch') }}" class="menu-link-new {{ request()->routeIs('superadmin.switch*') ? 'active' : '' }}">
                <i class="fa-solid fa-repeat"></i>
                <span>Switch Entreprise</span>
            </a>
            @endif
        </div>

        <div class="menu-section">
            <div class="menu-section-header">Configuration système</div>
            <a href="{{ route('superadmin.pages.index') }}" class="menu-link-new {{ request()->routeIs('superadmin.pages.*', 'superadmin.ai-credentials.*') ? 'active' : '' }}">
                <i class="fa-solid fa-sliders"></i><span>Visibilité des pages & clés IA</span>
            </a>
        </div>

        {{-- SECTION 3 : GESTION DES TÂCHES --}}
        <div class="menu-section">
            <div class="menu-section-header">Gestion des Tâches</div>
            
            {{-- Tâches Administratives --}}
            @if(auth()->user()->hasPermission('superadmin.tasks.index'))
            <a href="{{ route('superadmin.tasks.index') }}" class="menu-link-new {{ request()->routeIs('superadmin.tasks.*') ? 'active' : '' }}">
                <i class="fa-solid fa-tasks"></i>
                <span>Tâches Administratives</span>
                @if(isset($tasksSentCount) && $tasksSentCount > 0)
                    <span class="badge bg-soft-primary text-primary rounded-pill ms-auto">{{ $tasksSentCount }}</span>
                @endif
            </a>
            @endif
        </div>
    </nav>

    @auth
    <div class="sidebar-footer">
        <div class="flex items-center justify-between">
            <a href="#" class="user-profile-mini">
                <div class="user-avatar-sidebar">
                    {{ auth()->user()->initiales }}
                </div>
                <div class="user-info-sidebar">
                    <span class="user-name-sidebar">{{ auth()->user()->name }}</span>
                    <span class="user-role-sidebar">Super Admin</span>
                </div>
            </a>
            <a href="#" class="logout-btn-sidebar" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                <i class="fa-solid fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
    @endauth
</div>
