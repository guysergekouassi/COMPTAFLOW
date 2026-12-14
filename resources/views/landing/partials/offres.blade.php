{{-- Offres ComptaFlow d'une cible, lues dans le catalogue du super admin
     (table offres_abonnement) : prix mensuel et prix annuel (mensuel × 12). --}}
@php $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' '); @endphp
@if($liste->isNotEmpty())
    <div class="lp-offres mb-4">
        @foreach($liste as $offre)
            <div class="lp-offre">
                <div class="lp-offre-nom">{{ $offre->nom }}</div>
                <div class="lp-offre-prix">{{ $fcfa($offre->prix_mensuel) }} F<small>/mois</small></div>
                <div class="lp-offre-annuel">ou {{ $fcfa($offre->prix_annuel) }} F/an</div>
                @if($offre->description)<div class="lp-offre-desc">{{ $offre->description }}</div>@endif
            </div>
        @endforeach
    </div>
@endif
