<style>
    /* Design Premium pour la Navbar Horizontale */
    .navbar-horizontal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 70px;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-bottom: 1px solid rgba(226, 232, 240, 0.8);
        z-index: 1050;
        display: flex;
        align-items: center;
        padding: 0 24px;
        box-shadow: 0 4px 6px -1px rgba(15, 23, 42, 0.05);
        font-family: 'Inter', sans-serif;
    }

    .nav-h-brand {
        min-width:52px!important;width:52px;margin-right:22px!important;flex:0 0 52px;
        display: flex;
        align-items: center;
        margin-right: 40px;
        min-width: 200px;
    }

    .nav-h-logo {
        width: 36px;
        height: 36px;
        background: linear-gradient(135deg, #1e40af 0%, #3b82f6 100%);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 16px;
        box-shadow: 0 4px 6px rgba(59, 130, 246, 0.2);
    }

    .nav-h-title {
        margin-left: 12px;
        font-size: 18px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
        white-space: nowrap;
    }

    .nav-h-links {
        display: flex;
        align-items: center;
        gap: 8px;
        flex: 1;
        overflow-x: auto;
        overflow-y: hidden;
        height: 100%;
        padding-bottom: 4px; /* Espace pour la barre de défilement */
        margin-bottom: -4px; /* Compense le padding pour l'alignement */
        scrollbar-width: thin;
        scrollbar-color: rgba(148, 163, 184, 0.4) transparent;
    }

    /* Style Premium pour la barre de défilement (Chrome/Safari/Edge) */
    .nav-h-links::-webkit-scrollbar {
        height: 4px;
    }
    .nav-h-links::-webkit-scrollbar-track {
        background: transparent;
    }
    .nav-h-links::-webkit-scrollbar-thumb {
        background: rgba(148, 163, 184, 0.4);
        border-radius: 4px;
    }
    .nav-h-links::-webkit-scrollbar-thumb:hover {
        background: rgba(148, 163, 184, 0.8);
    }

    .nav-h-item {
        display: flex;
        align-items: center;
        padding: 8px 16px;
        color: #475569;
        font-weight: 600;
        font-size: 14px;
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.2s ease;
        text-decoration: none;
        white-space: nowrap;
        border: 2px solid transparent;
        position: relative;
    }

    .nav-h-item i {
        margin-right: 8px;
        font-size: 16px;
        transition: transform 0.2s ease;
    }

    .nav-h-item:hover {
        background: #f1f5f9;
        color: #1e40af;
    }

    .nav-h-item.active {
        background: #eff6ff;
        color: #1e40af;
        border-color: rgba(59, 130, 246, 0.2);
    }

    .nav-h-item.active::after {
        content: '';
        position: absolute;
        bottom: -15px; /* Aligne avec le bas de la navbar */
        left: 50%;
        transform: translateX(-50%);
        width: 30px;
        height: 4px;
        background: #3b82f6;
        border-radius: 4px 4px 0 0;
    }

    /* Ajustements globaux pour le layout avec la navbar */
    body {
        padding-top: 0 !important; 
    }
    .layout-page {
        margin-top: 70px !important;
        min-height: calc(100vh - 70px) !important;
    }
    .sidebar-new {
        top: 70px !important;
        height: calc(100vh - 70px) !important;
        z-index: 1040 !important;
    }
    /* Collapsed Sidebar Styles */
    body.sidebar-collapsed .sidebar-new {
        left: -288px !important;
    }
    body.sidebar-collapsed .layout-page {
        margin-left: 0 !important;
        width: 100vw !important;
        max-width: 100vw !important;
    }
    /* Smooth transitions */
    .sidebar-new {
        transition: left 0.3s ease-in-out !important;
    }
    .layout-page {
        transition: margin-left 0.3s ease-in-out, width 0.3s ease-in-out, max-width 0.3s ease-in-out !important;
    }
    #sidebarToggleBtn { position:relative;z-index:1060;margin:0!important;flex:0 0 42px;width:42px!important;height:42px!important;box-shadow:0 3px 10px rgba(16,29,58,.08); }
    #sidebarToggleBtn:focus-visible { outline:3px solid rgba(36,88,220,.35);outline-offset:3px; }
    .navbar-horizontal { padding-left:18px!important;gap:0; }
    .nav-h-links { align-items:center; }
    #sidebarToggleBtn:hover {
        background: #f1f5f9 !important;
        transform: scale(1.05);
    }
</style>

<div class="navbar-horizontal">
    <div class="nav-h-brand">
        <!-- Sidebar Toggle Button -->
        <button id="sidebarToggleBtn" type="button" class="btn btn-icon btn-light rounded-circle" aria-label="Fermer le menu latéral" aria-expanded="true" aria-controls="sidebar-navigation" title="Fermer ou ouvrir le menu" style="border:1px solid #e2e8f0;display:flex;align-items:center;justify-content:center;cursor:pointer;background:white;transition:all .2s;">
            <i class="fa-solid fa-xmark" id="sidebarToggleIcon" aria-hidden="true"></i>
        </button>

    </div>
    
    {{-- Onglets décidés par le serveur (App\Support\MenuLateral) : seuls ceux qui ont
         une rubrique pour cette personne existent, et l'onglet actif est celui de la
         page ouverte. Rien n'est masqué ni réactivé après coup. --}}
    <nav class="nav-h-links" id="horizontalNavLinks" aria-label="Rubriques">
        @foreach(\App\Support\MenuLateral::ONGLETS as $idOnglet => [$iconeOnglet, $libelleOnglet])
            @if(isset($rubriquesMenu[$idOnglet]))
                <a href="{{ $rubriquesMenu[$idOnglet] }}"
                   class="nav-h-item {{ ($rubriqueCourante ?? null) === $idOnglet ? 'active' : '' }}"
                   data-target="{{ $idOnglet }}"
                   @if(($rubriqueCourante ?? null) === $idOnglet) aria-current="page" @endif>
                    <i class="fa-solid {{ $iconeOnglet }}"></i> {{ $libelleOnglet }}
                </a>
            @endif
        @endforeach
    </nav>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Ouverture / fermeture du menu latéral. L'état mémorisé est déjà appliqué
    // avant l'affichage (script en tête du menu) : ici on ne fait que le suivre.
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const toggleIcon = document.getElementById('sidebarToggleIcon');
    const syncSidebarToggle = () => {
        const collapsed = document.body.classList.contains('sidebar-collapsed');
        if (toggleBtn) {
            toggleBtn.setAttribute('aria-expanded', String(!collapsed));
            toggleBtn.setAttribute('aria-label', collapsed ? 'Ouvrir le menu latéral' : 'Fermer le menu latéral');
            toggleBtn.setAttribute('title', collapsed ? 'Ouvrir le menu' : 'Fermer le menu');
        }
        if (toggleIcon) {
            toggleIcon.classList.toggle('fa-bars', collapsed);
            toggleIcon.classList.toggle('fa-xmark', !collapsed);
        }
    };
    syncSidebarToggle();
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            document.body.classList.toggle('sidebar-collapsed');
            const collapsed = document.body.classList.contains('sidebar-collapsed');
            try { localStorage.setItem('flowcompta_sidebar_collapsed', String(collapsed)); } catch (e) {}
            syncSidebarToggle();
        });
    }

    // L'onglet cliqué répond tout de suite ; la page suit normalement.
    document.querySelectorAll('.nav-h-item').forEach(function (onglet) {
        onglet.addEventListener('click', function () {
            document.querySelectorAll('.nav-h-item.active').forEach(o => o.classList.remove('active'));
            onglet.classList.add('active');
        });
    });
});
</script>
