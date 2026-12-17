{{-- En-tête d'un chapitre : numéro, titre (depuis GuideController::PARTIES), utilité, chemin de menu. --}}
@php [$numChap, $titreChap] = $chapitres[$id]; @endphp
<div class="chap-head">
    <span class="chap-num">{{ $numChap }}</span>
    <div>
        <h2>{{ $titreChap }}</h2>
        @isset($pourquoi)<p class="why">{!! $pourquoi !!}</p>@endisset
    </div>
</div>
@isset($chemin)
    @foreach((array) $chemin as $unChemin)
        <div class="where"><svg class="ico"><use href="#i-lieu"/></svg> {!! str_replace(' › ', ' <span class="sep">›</span> ', $unChemin) !!}</div>
    @endforeach
@endisset
