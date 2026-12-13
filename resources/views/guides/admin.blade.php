<!doctype html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">

@include('components.head')

<style>
    body { background: #f5f7fb; }
    .gd-page { max-width: 1240px; margin: 0 auto; }
    .gd-hero { background: linear-gradient(120deg, #1e3a8a 0%, #1e40af 50%, #2563eb 100%); color: #fff; border-radius: 18px; padding: 26px 28px; display: flex; gap: 20px; align-items: center; flex-wrap: wrap; margin-bottom: 22px; box-shadow: 0 18px 40px -24px rgba(30, 64, 175, .8); }
    .content-wrapper .gd-hero > *, .content-wrapper .gd-grille > *, .content-wrapper .gd-hero-actions > * { width: auto !important; }
    .gd-hero h1 { color: #fff; font-size: 24px; font-weight: 800; margin: 0 0 4px; }
    .gd-hero p { color: #dbeafe; margin: 0; font-size: 14px; }
    .gd-hero-txt { flex: 1 1 380px; }
    .gd-hero-actions { display: flex; gap: 10px; flex-wrap: wrap; }
    .gd-btn { border-radius: 12px; padding: 11px 18px; font-weight: 700; font-size: 13.5px; display: inline-flex; gap: 8px; align-items: center; text-decoration: none; }
    .gd-btn-blanc { background: #fff; color: #1e40af !important; }
    .gd-btn-verre { background: rgba(255, 255, 255, .14); border: 1px solid rgba(255, 255, 255, .35); color: #fff !important; }
    .gd-grille { display: grid; grid-template-columns: 260px minmax(0, 1fr); gap: 22px; align-items: start; }
    @media (max-width: 991px) { .gd-grille { grid-template-columns: 1fr; } }
    .gd-sommaire { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 16px; position: sticky; top: 20px; }
    .gd-sommaire h6 { font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: .06em; margin: 0 0 10px; }
    .gd-sommaire a { display: block; padding: 7px 10px; border-radius: 9px; color: #334155; font-size: 13px; font-weight: 600; text-decoration: none; }
    .gd-sommaire a:hover, .gd-sommaire a.actif { background: #eff6ff; color: #1e40af; }
    .gd-contenu .gd-chap { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px 28px; margin-bottom: 18px; scroll-margin-top: 20px; box-shadow: 0 8px 22px -18px rgba(15, 23, 42, .3); }
    .gd-contenu h2 { font-size: 20px; font-weight: 800; color: #1e40af; padding-bottom: 8px; border-bottom: 2px solid #dbeafe; margin-bottom: 14px; }
    .gd-contenu h3 { font-size: 15.5px !important; font-weight: 800 !important; color: #1e3a8a !important; margin: 18px 0 8px !important; line-height: 1.3 !important; }
    .gd-contenu h2 { font-size: 20px !important; }
    .gd-contenu p, .gd-contenu li { font-size: 14px; color: #334155; line-height: 1.6; }
    .gd-contenu table { width: 100%; border-collapse: separate; border-spacing: 0; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; margin: 10px 0 14px; }
    .gd-contenu th { background: #1e40af; color: #fff; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; padding: 10px 12px; }
    .gd-contenu td { padding: 9px 12px; font-size: 13.5px; border-top: 1px solid #eef2f7; vertical-align: top; }
    .gd-contenu tbody tr:nth-child(even) td { background: #f8fafc; }
    .gd-contenu td:first-child { font-weight: 700; color: #0f172a; }
    .gd-note, .gd-astuce, .gd-attention { border-radius: 12px; padding: 12px 14px; margin: 12px 0; font-size: 13.5px; border-left: 4px solid; }
    .gd-note { background: #eff6ff; border-color: #2563eb; }
    .gd-astuce { background: #ecfdf5; border-color: #059669; }
    .gd-attention { background: #fff7ed; border-color: #ea580c; }
    .gd-chemin { background: #eff6ff; color: #1e40af; font-weight: 700; border-radius: 6px; padding: 1px 7px; white-space: nowrap; }
</style>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            @include('components.sidebar')

            <div class="layout-page">
                @include('components.header', ['page_title' => "Guide <span class=\"text-gradient\">d'utilisation</span>"])

                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y">
                        <div class="gd-page">
                            <div class="gd-hero">
                                <div class="gd-hero-txt">
                                    <h1>Guide d'utilisation</h1>
                                    <p>De la création de la société à la liasse fiscale : paramétrage, saisie, scan des pièces, imports, corrections, états, analytique et gouvernance.</p>
                                </div>
                                <div class="gd-hero-actions">
                                    <a href="{{ route('guide.admin.pdf') }}" class="gd-btn gd-btn-blanc"><i class="fa-solid fa-file-pdf"></i> Télécharger en PDF</a>
                                    <a href="{{ route('guide.admin.word') }}" class="gd-btn gd-btn-verre"><i class="fa-solid fa-file-word"></i> Télécharger en Word</a>
                                </div>
                            </div>

                            <div class="gd-grille">
                                <nav class="gd-sommaire" id="gdSommaire">
                                    <h6>Sommaire</h6>
                                    @foreach($chapitres as $id => $titre)
                                        <a href="#{{ $id }}">{{ $titre }}</a>
                                    @endforeach
                                </nav>
                                <div class="gd-contenu">
                                    @include('guides.admin_contenu')
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @include('components.footer')
            </div>
        </div>
    </div>
    <script>
        (function () {
            const liens = document.querySelectorAll('#gdSommaire a');
            const obs = new IntersectionObserver(function (entrees) {
                entrees.forEach(function (e) {
                    if (e.isIntersecting) {
                        liens.forEach(function (l) { l.classList.toggle('actif', l.getAttribute('href') === '#' + e.target.id); });
                    }
                });
            }, { rootMargin: '-20% 0px -70% 0px' });
            document.querySelectorAll('.gd-chap').forEach(function (s) { obs.observe(s); });
        })();
    </script>
</body>
</html>
