{{-- Contenu du guide : le manuel de l'utilisateur (resources/guide/manuel.json).
     Les textes sont échappés puis mis en forme par App\Support\GuideManuel. --}}
@php use App\Support\GuideManuel; @endphp
<section class="intro" id="avant-de-commencer">
    <p class="sur">Le manuel de l’utilisateur</p>
    <h1>ComptaFlow</h1>
    @foreach($manuel['presentation'] as $texte)<p class="chapeau">{!! GuideManuel::texte($texte) !!}</p>@endforeach
    <h3>Comment lire ce guide</h3>
    @foreach($manuel['avant'] as $texte)<p>{!! GuideManuel::texte($texte) !!}</p>@endforeach
    <h3>Le bon ordre pour démarrer</h3>
    <ol class="first">
        @foreach($manuel['demarrage'] as $etape)<li><a href="#{{ $etape['ancre'] }}">{!! GuideManuel::texte($etape['texte']) !!}</a></li>@endforeach
    </ol>
</section>
@foreach($manuel['parties'] as $i => $partie)
<div class="partie" id="partie-{{ $i + 1 }}" data-partie="{{ $partie['titre'] }}">
    <small>Partie {{ $i + 1 }}</small>
    <h2>{!! GuideManuel::texte($partie['titre']) !!}</h2>
    <p>{!! GuideManuel::texte($partie['sous']) !!}</p>
</div>
@foreach($partie['chapitres'] as $chapitre)
<section class="chap" id="{{ $chapitre['ancre'] }}">
    @if($loop->first)
        <div class="ouverture">@foreach($partie['intro'] as $texte)<p>{!! GuideManuel::texte($texte) !!}</p>@endforeach</div>
    @endif
    <div class="chap-head">
        <div>
            <h2><span class="chap-num">{{ $chapitres[$chapitre['ancre']][0] }}</span> {!! GuideManuel::texte($chapitre['titre']) !!}</h2>
            @if($chapitre['chemin'] !== '')<p class="where">{!! GuideManuel::texte($chapitre['chemin']) !!}</p>@endif
        </div>
    </div>
    <p>{!! GuideManuel::texte($chapitre['pourquoi']) !!}</p>
    {!! GuideManuel::blocs($chapitre['blocs'], $image) !!}
</section>
@endforeach
@endforeach
