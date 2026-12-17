{{--
    Gabarit commun des pages Super Admin.

    Usage :
        @extends('superadmin.layout', ['titre' => 'Activité & performance', 'sousTitre' => '…'])
        @section('contenu') … @endsection
        @push('styles') … @endpush   (facultatif)
        @push('scripts') … @endpush  (facultatif)

    Le titre n'est affiché qu'une fois, dans la barre du haut (components.header).
    Les composants visuels (cartes KPI, tableaux, onglets, fenêtres de
    confirmation) sont dans superadmin.partials.styles, préfixés « sa- ».
--}}
<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">

@include('components.head', ['page_title' => trim(strip_tags($titre ?? 'Super Admin')) . ' · Super Admin'])
@include('superadmin.partials.styles')
@stack('styles')

<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')

        <div class="layout-page">
            @include('components.header', ['page_title' => $titre ?? 'Super Admin'])

            <div class="content-wrapper">
                <div class="sa">
                    @if(!empty($sousTitre))
                        <p class="sa-sous-titre">{{ $sousTitre }}</p>
                    @endif

                    @if(session('success'))
                        <div class="sa-alerte ok"><i class="fa-solid fa-circle-check"></i><span>{{ session('success') }}</span></div>
                    @endif
                    @if(session('error'))
                        <div class="sa-alerte ko"><i class="fa-solid fa-triangle-exclamation"></i><span>{{ session('error') }}</span></div>
                    @endif
                    @if($errors->any())
                        <div class="sa-alerte ko"><i class="fa-solid fa-triangle-exclamation"></i><span>@foreach($errors->all() as $e){{ $e }}@if(!$loop->last)<br>@endif @endforeach</span></div>
                    @endif

                    @yield('contenu')
                </div>
            </div>

            @include('components.footer')
        </div>
    </div>
    <div class="layout-overlay layout-menu-toggle"></div>
</div>

@include('superadmin.partials.confirmation')
@stack('scripts')
</body>
</html>
