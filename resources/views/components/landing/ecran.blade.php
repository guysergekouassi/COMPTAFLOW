{{-- Reproduction d'un écran de ComptaFlow pour la landing : menu horizontal en haut,
     barre latérale blanche, fond clair, titre en deux tons. Le contenu propre à l'écran
     est passé dans le slot. La largeur interne est fixe (data-w) et l'écran est mis à
     l'échelle de sa colonne par le script de la landing. --}}
@props([
    'actif' => 'Pilotage',
    'menu' => [],
    'titre' => '',
    'classeTitre' => '',
    'adresse' => '',
    'largeur' => 880,
    'sousTitre' => null,
])
@php
    $domaines = [
        'Pilotage' => 'fa-rocket',
        'Traitement' => 'fa-layer-group',
        'Immo & Banque' => 'fa-building-columns',
        'Analytique' => 'fa-chart-line',
        'Paramétrage comptable' => 'fa-book',
        'Import / Export' => 'fa-right-left',
        'Gouvernance' => 'fa-sitemap',
        'Correction Écriture' => 'fa-screwdriver-wrench',
    ];
@endphp
<div {{ $attributes->merge(['class' => 'screen']) }}>
    <div class="screen-bar"><b></b><b></b><b></b><em>{{ $adresse }}</em>{{ $barre ?? '' }}</div>
    <div class="shot" data-w="{{ $largeur }}">
        <div class="app">
            <div class="app-top" aria-hidden="true">
                <span class="x"><i class="fa-solid fa-xmark"></i></span>
                @foreach($domaines as $nom => $icone)
                    <span class="{{ $nom === $actif ? 'on' : '' }}"><i class="fa-solid {{ $icone }}"></i>{{ $nom }}</span>
                @endforeach
            </div>
            <div class="app-main">
                <aside class="app-side" aria-hidden="true">
                    <div class="app-brand">
                        <svg><use href="#logo"/></svg>
                        <div><b>Flow Compta</b><small>KADJO DISTRIBUTION</small><em>ADMINISTRATEUR</em></div>
                    </div>
                    <div class="app-esp"><i class="fa-solid fa-arrow-left"></i><span><b>Mon espace</b><small>Retour à mes entreprises</small></span></div>
                    <div class="app-ex"><i class="fa-regular fa-calendar"></i>EXERCICE 2026<i class="fa-solid fa-chevron-down"></i></div>
                    @foreach($menu as $section => $liens)
                        <div class="app-sec">{{ $section }}</div>
                        @foreach($liens as $lien)
                            <span class="app-link {{ ! empty($lien[2]) ? 'on' : '' }}"><i class="fa-solid {{ $lien[1] }}"></i>{{ $lien[0] }}</span>
                        @endforeach
                    @endforeach
                </aside>
                <div class="app-body">
                    <div class="app-head">
                        <div class="app-title {{ $classeTitre }}">{!! $titre !!}@if($sousTitre)<small>{{ $sousTitre }}</small>@endif</div>
                        <div class="app-icons" aria-hidden="true"><i class="fa-solid fa-bell bell"></i><span class="av">AD</span></div>
                    </div>
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</div>
