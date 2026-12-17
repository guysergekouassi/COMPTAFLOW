<!doctype html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">

@include('components.head')

<style>
    body, .layout-page { background-color: #f4f7fb !important; }
    .content-wrapper { padding: 1.25rem 1.5rem 2rem !important; }
    .text-gradient { background: linear-gradient(135deg, #1e40af 0%, #1e3a8a 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
</style>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            @include('components.sidebar')

            <div class="layout-page">
                @include('components.header', [
                    'page_title' => 'Pilotage <span class="text-gradient">Performance</span>',
                    'company_name' => ($currentCompany->company_name ?? 'Administration') . ' — vue globale'
                ])

                <div class="content-wrapper">
                    @include('tableau_de_bord.contenu')
                </div>

                @include('components.footer')
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
    </div>
</body>
</html>
