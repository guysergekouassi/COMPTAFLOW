{{-- Contrôles de cohérence de la liasse (volet latéral) : écarts d'abord, chacun avec l'endroit
     où il se trouve et la saisie qui le corrige ; un clic mène à la page et à la zone à remplir. --}}
@php
    $ordre = ['ecart' => 0, 'alerte' => 1, 'info' => 2, 'ok' => 3];
    $controles = collect($d['controles'])->sortBy(fn ($c) => $ordre[$c['statut']])->values();
    $groupes = [
        'ecart' => ['Écarts à corriger', 'fa-circle-xmark'],
        'alerte' => ['Points à vérifier', 'fa-triangle-exclamation'],
        'info' => ['Pour information', 'fa-circle-info'],
        'ok' => ['Contrôles satisfaits', 'fa-circle-check'],
    ];
    $m = fn ($v) => $v === null ? '' : number_format((float) $v, 0, ',', ' ');
@endphp
<div class="offcanvas offcanvas-end lq-volet lq-ctl" tabindex="-1" id="lqControles" aria-labelledby="lqControlesTitre">
    <div class="offcanvas-header">
        <div>
            <h5 class="offcanvas-title" id="lqControlesTitre">Contrôles de cohérence</h5>
            <small>Équilibres, raccordements entre états et notes, régime et renseignements exigés par la DGI. Recalculés à chaque affichage.</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Fermer"></button>
    </div>
    <div class="offcanvas-body">
        @foreach($groupes as $statut => [$titre, $icone])
            @php $liste = $controles->where('statut', $statut); @endphp
            @continue($liste->isEmpty())
            <details class="lq-ctl-groupe {{ $statut }}" @if($statut !== 'ok') open @endif>
                <summary><i class="fas {{ $icone }}"></i> {{ $titre }} <span>{{ $liste->count() }}</span></summary>
                @foreach($liste as $c)
                    <div class="lq-ctl-item {{ $c['statut'] }}" data-controle="{{ $c['code'] }}">
                        <div class="t">{{ $c['titre'] }}</div>
                        @if($c['attendu'] !== null && $c['statut'] !== 'ok')
                            <div class="chiffres">Attendu {{ $m($c['attendu']) }} · obtenu {{ $m($c['obtenu']) }}@if($c['ecart'] !== null) · <b>écart {{ $m($c['ecart']) }}</b>@endif</div>
                        @elseif($c['attendu'] !== null)
                            <div class="chiffres">{{ $m($c['obtenu']) }}</div>
                        @endif
                        @if($c['statut'] !== 'ok')
                            <div class="ou"><b>Où :</b> {{ $c['ou'] }}</div>
                            @if($c['correction'])<div class="corr"><b>Correction :</b> {{ $c['correction'] }}</div>@endif
                            @if($c['page'])
                                <a href="#feuille-{{ $c['page'] }}" class="lq-btn clair" data-bs-dismiss="offcanvas" @if($c['champ']) data-focus-champ="{{ $c['champ'] }}" @endif>
                                    <i class="fas fa-arrow-right"></i> {{ $c['champ'] ? 'Saisir sur la feuille' : 'Voir la page' }}
                                </a>
                            @endif
                        @endif
                    </div>
                @endforeach
            </details>
        @endforeach
    </div>
</div>
