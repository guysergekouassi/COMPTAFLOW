{{--
    Menu latéral du Super Admin : deux rubriques seulement, Pilotage et Gouvernance.
    Il partage les styles du menu des entreprises (sidebar.blade.php) et passe par
    App\Support\MenuLateral : la rubrique ouverte est décidée par le serveur
    (data-section-id explicite), rien ne bouge après l'affichage.

    Chaque lien est protégé par Route::has() : les pages livrées par d'autres
    chantiers (abonnements, applications, entreprises, mon compte) apparaissent
    dès que leur route existe ; en attendant, l'ancienne page reste accessible.
--}}
@php
    $u = auth()->user();
    $has = fn (string $nom) => \Illuminate\Support\Facades\Route::has($nom);
    $peut = fn (string $perm) => $u->hasPermission($perm);
    $lien = function (string $route, string $icone, string $libelle, array $actifs = [], array $params = [], string $extra = '') use ($has) {
        if (!$has($route)) {
            return '';
        }
        $actif = request()->routeIs(...array_merge([$route], $actifs)) ? ' active' : '';

        return '<a href="' . e(route($route, $params)) . '" class="menu-link-new' . $actif . '">'
            . '<i class="fa-solid ' . e($icone) . '"></i><span>' . e($libelle) . '</span>' . $extra . '</a>';
    };
    $nonLuesSa = 0;
    try {
        $nonLuesSa = \App\Models\InternalNotification::where('receiver_id', $u->id)->where('type', '!=', 'message')->where('is_read', false)->count();
    } catch (\Throwable $e) {}
    $pastille = $nonLuesSa ? '<span class="badge bg-danger rounded-pill ms-auto">' . ($nonLuesSa > 99 ? '99+' : $nonLuesSa) . '</span>' : '';
@endphp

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
        {{-- ═══════════ PILOTAGE ═══════════ --}}
        <div class="menu-section" data-section-id="pilotage">
            <div class="menu-section-header">Pilotage</div>

            @if($peut('superadmin.dashboard'))
                {!! $lien('superadmin.dashboard', 'fa-gauge-high', 'Tableau de bord') !!}
            @endif

            @if($peut('superadmin.activite') || $peut('superadmin.activities') || $peut('superadmin.reports'))
                {!! $lien('superadmin.activite', 'fa-wave-square', 'Activité & performance', ['superadmin.activities', 'superadmin.reports']) !!}
            @endif

            {{-- Erreurs serveur (journal + alertes) et mode maintenance. --}}
            @if($has('superadmin.erreurs.index') && $peut('superadmin.erreurs.index'))
                @php
                    $erreursATraiter = \App\Models\ErreurConsignee::nombreATraiter();
                    $enMaintenance = \App\Support\ModeMaintenance::active();
                    $pastilleErreurs = ($enMaintenance ? '<span class="badge rounded-pill ms-auto" style="background:#d97706" title="Site en maintenance"><i class="fa-solid fa-person-digging" style="font-size:10px;margin:0;width:auto"></i></span>' : '')
                        . ($erreursATraiter ? '<span class="badge bg-danger rounded-pill ' . ($enMaintenance ? 'ms-1' : 'ms-auto') . '" title="Erreurs à traiter">' . ($erreursATraiter > 99 ? '99+' : $erreursATraiter) . '</span>' : '');
                @endphp
                {!! $lien('superadmin.erreurs.index', 'fa-bug', 'Erreurs & maintenance', ['superadmin.erreurs.*'], [], $pastilleErreurs) !!}
            @endif

            <a href="{{ route('notifications.index') }}" class="menu-link-new {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
                <i class="fa-solid fa-bell"></i><span>Notifications</span>{!! $pastille !!}
            </a>

            {{-- Abonnements (chantier S2) ; en attendant : honoraires et offres. --}}
            @if($has('superadmin.abonnements.index'))
                {!! $lien('superadmin.abonnements.index', 'fa-calendar-check', 'Abonnements', ['superadmin.abonnements.*', 'superadmin.honoraires*']) !!}
                {!! $lien('superadmin.packs', 'fa-gem', 'Offres', ['superadmin.packs*', 'superadmin.offres.*']) !!}
            @else
                {!! $lien('superadmin.honoraires', 'fa-file-signature', 'Abonnements & honoraires', ['superadmin.honoraires*']) !!}
                {!! $lien('superadmin.packs', 'fa-gem', 'Offres', ['superadmin.packs*']) !!}
            @endif

            {{-- Applications & liaisons (maison + externes, chantier S3). --}}
            {!! $lien('superadmin.applications.index', 'fa-diagram-project', 'Applications & liaisons', ['superadmin.applications.*']) !!}
            {!! $lien('superadmin.integration-docs.index', 'fa-book-open', 'Documentation des intégrations', ['superadmin.integration-docs.*', 'superadmin.payloads.*']) !!}
            {!! $lien('superadmin.liaisons.index', 'fa-link', 'Liaisons SELFLOW', ['superadmin.liaisons.*']) !!}
            {!! $lien('superadmin.configuration', 'fa-sliders', 'Configuration', ['superadmin.pages.*', 'superadmin.ia.*', 'superadmin.ai-credentials.*']) !!}
        </div>

        {{-- ═══════════ GOUVERNANCE ═══════════ --}}
        <div class="menu-section" data-section-id="gouvernance">
            <div class="menu-section-header">Gouvernance</div>

            {{-- Entreprises (chantier S4 : entités + exercices) ; en attendant : entités + comptabilités. --}}
            @if($has('superadmin.entreprises.index'))
                {!! $lien('superadmin.entreprises.index', 'fa-building', 'Entreprises', ['superadmin.entreprises.*', 'superadmin.entities', 'superadmin.companies.edit', 'superadmin.accounting.*']) !!}
            @else
                @if($peut('superadmin.entities'))
                    {!! $lien('superadmin.entities', 'fa-building', 'Entreprises', ['superadmin.companies.edit']) !!}
                @endif
                @if($peut('superadmin.accounting.index'))
                    {!! $lien('superadmin.accounting.index', 'fa-calculator', 'Comptabilités', ['superadmin.accounting.*']) !!}
                @endif
            @endif

            @if($peut('superadmin.users'))
                {!! $lien('superadmin.users', 'fa-users', 'Utilisateurs', ['superadmin.users.edit', 'superadmin.admins.*']) !!}
            @endif

            {!! $lien('superadmin.creation.entreprise', 'fa-building-circle-check', 'Nouvelle entreprise', ['superadmin.creation.entreprise*']) !!}
            {{-- « Nouvel utilisateur » porte aussi l'onglet de modification des habilitations. --}}
            {!! $lien('superadmin.creation.utilisateur', 'fa-user-plus', 'Utilisateurs : création & habilitations', ['superadmin.creation.utilisateur*', 'superadmin.habilitations.*']) !!}
            @if($peut('superadmin.access'))
                {!! $lien('superadmin.access', 'fa-lock', 'Contrôle d\'accès', ['superadmin.access.*']) !!}
            @endif

            {!! $lien('superadmin.affectations', 'fa-people-arrows', 'Affectations', ['superadmin.affectations*']) !!}

            @if($peut('superadmin.secondary.index'))
                {!! $lien('superadmin.secondary.index', 'fa-user-tie', 'Supervision interne', ['superadmin.secondary.*']) !!}
            @endif

            {{-- Mon compte (chantier S4 : archives + corbeille + mot de passe) ; en attendant : les trois pages. --}}
            @if($has('superadmin.mon_compte'))
                {!! $lien('superadmin.mon_compte', 'fa-circle-user', 'Mon compte', ['superadmin.mon_compte*', 'superadmin.archives*', 'superadmin.corbeille*', 'superadmin.mot_de_passe*']) !!}
            @else
                {!! $lien('superadmin.mot_de_passe', 'fa-circle-user', 'Mon compte', ['superadmin.mot_de_passe*']) !!}
                {!! $lien('superadmin.archives', 'fa-box-archive', 'Archive des suppressions', ['superadmin.archives*']) !!}
                {!! $lien('superadmin.corbeille', 'fa-trash-can-arrow-up', 'Corbeille', ['superadmin.corbeille*']) !!}
            @endif

            @if($peut('superadmin.switch'))
                {!! $lien('superadmin.switch', 'fa-repeat', 'Switch', ['superadmin.switch*']) !!}
            @endif
        </div>
    </nav>

    @auth
    <div class="sidebar-footer">
        <div class="flex items-center justify-between">
            <a href="#" class="user-profile-mini">
                <div class="user-avatar-sidebar">{{ $u->initiales }}</div>
                <div class="user-info-sidebar">
                    <span class="user-name-sidebar">{{ $u->name }}</span>
                    <span class="user-role-sidebar">Super Admin</span>
                </div>
            </a>
            <a href="#" class="logout-btn-sidebar" title="Se déconnecter" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                <i class="fa-solid fa-sign-out-alt"></i>
            </a>
        </div>
    </div>
    @endauth
</div>
