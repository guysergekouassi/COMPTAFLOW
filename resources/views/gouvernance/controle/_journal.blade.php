{{-- Onglet « Journal d'activité » : qui a fait quoi, et quand. --}}
@php
    $filtres = array_filter(request()->only(['du', 'au', 'utilisateur', 'action', 'objet', 'q']), fn ($v) => $v !== null && $v !== '');
    $sansAction = collect($filtres)->except('action')->all();
    $aujourdhui = now()->format('Y-m-d');
    $raccourcis = [
        "Aujourd'hui" => [$aujourdhui, $aujourdhui],
        '7 derniers jours' => [now()->subDays(6)->format('Y-m-d'), $aujourdhui],
        '30 derniers jours' => [now()->subDays(29)->format('Y-m-d'), $aujourdhui],
        'Ce mois-ci' => [now()->startOfMonth()->format('Y-m-d'), $aujourdhui],
    ];
    $cartes = [
        'CREATE' => ['fa-plus', 'c-vert', 'Créations'],
        'UPDATE' => ['fa-pen', 'c-bleu', 'Modifications'],
        'DELETE' => ['fa-trash-can', 'c-rouge', 'Suppressions'],
    ];
@endphp

<p class="gv-intro">Toutes les actions faites dans <strong>{{ $entreprise->company_name ?? 'cette entreprise' }}</strong> : qui a créé, modifié ou supprimé quoi, et quand.</p>

<div class="gv-chiffres">
    @foreach($cartes as $code => [$icone, $couleur, $libelle])
        <a class="gv-chiffre {{ request('action') === $code ? 'on' : '' }}"
           href="{{ route('admin.controle', ['onglet' => 'journal'] + $sansAction + (request('action') === $code ? [] : ['action' => $code])) }}">
            <span class="ico {{ $couleur }}"><i class="fa-solid {{ $icone }}"></i></span>
            <span><b>{{ number_format($bilan[$code], 0, ',', ' ') }}</b><span>{{ $libelle }}</span></span>
        </a>
    @endforeach
    <div class="gv-chiffre">
        <span class="ico c-violet"><i class="fa-solid fa-layer-group"></i></span>
        <span><b>{{ number_format($bilan['AUTRE'], 0, ',', ' ') }}</b><span>Imports, réimputations…</span></span>
    </div>
</div>

<div class="gv-carte" style="margin-bottom:14px">
    <form method="GET" action="{{ route('admin.controle') }}" class="gv-filtres gv-flex">
        <input type="hidden" name="onglet" value="journal">
        <div class="gv-champ large">
            <label for="j-q">Rechercher</label>
            <input type="search" id="j-q" name="q" value="{{ request('q') }}" placeholder="Un compte, un tiers, un libellé, un montant…">
        </div>
        <div class="gv-champ"><label for="j-du">Du</label><input type="date" id="j-du" name="du" value="{{ request('du') }}"></div>
        <div class="gv-champ"><label for="j-au">Au</label><input type="date" id="j-au" name="au" value="{{ request('au') }}"></div>
        <div class="gv-champ">
            <label for="j-u">Utilisateur</label>
            <select id="j-u" name="utilisateur">
                <option value="">Tout le monde</option>
                @foreach($membres as $m)
                    <option value="{{ $m->id }}" @selected((string) request('utilisateur') === (string) $m->id)>{{ trim($m->name . ' ' . $m->last_name) }}</option>
                @endforeach
            </select>
        </div>
        <div class="gv-champ">
            <label for="j-a">Action</label>
            <select id="j-a" name="action">
                <option value="">Toutes</option>
                @foreach($actions as $code => $libelle)
                    <option value="{{ $code }}" @selected(request('action') === $code)>{{ $libelle }}</option>
                @endforeach
            </select>
        </div>
        <div class="gv-champ">
            <label for="j-o">Concerne</label>
            <select id="j-o" name="objet">
                <option value="">Tout</option>
                @foreach($objets as $base => $libelle)
                    <option value="{{ $base }}" @selected(request('objet') === $base)>{{ $libelle }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="gv-btn bleu"><i class="fa-solid fa-filter"></i> Filtrer</button>
        @if($filtres)
            <a href="{{ route('admin.controle', ['onglet' => 'journal']) }}" class="gv-btn clair">Effacer</a>
        @endif
        <a href="{{ route('admin.controle.export', $filtres) }}" class="gv-btn clair" style="margin-left:auto" title="Télécharger la sélection au format Excel">
            <i class="fa-solid fa-file-excel" style="color:#15803d"></i> Exporter
        </a>
    </form>
    <div class="gv-raccourcis gv-flex">
        @foreach($raccourcis as $libelle => [$du, $au])
            <a href="{{ route('admin.controle', ['onglet' => 'journal'] + $filtres + ['du' => $du, 'au' => $au]) }}"
               class="{{ request('du') === $du && request('au') === $au ? 'on' : '' }}">{{ $libelle }}</a>
        @endforeach
    </div>
</div>

<div class="gv-carte">
    @forelse($jours as $jour => $lignesDuJour)
        <div class="ctl-jour">
            {{ \App\Services\Gouvernance\JournalLisible::jour($lignesDuJour->first()['date']) }}
            <span>{{ $lignesDuJour->count() }} action{{ $lignesDuJour->count() > 1 ? 's' : '' }}</span>
        </div>
        @foreach($lignesDuJour as $l)
            <div class="ctl-ligne">
                <div class="ctl-heure">{{ $l['heure'] }}</div>
                <div class="gv-avatar" title="{{ $l['auteur'] }}">{{ $l['initiales'] }}</div>
                <div class="ctl-texte">
                    @if($l['decrit'])
                        <strong>{{ $l['auteur'] }}</strong> — {{ $l['phrase'] }}
                    @else
                        <strong>{{ $l['auteur'] }}</strong> {{ $l['phrase'] }}
                    @endif

                    @if($l['changements'])
                        <details class="gv-detail">
                            <summary><i class="fa-solid fa-chevron-right"></i> {{ count($l['changements']) }} changement{{ count($l['changements']) > 1 ? 's' : '' }} : avant / après</summary>
                            <div class="gv-diff">
                                @foreach($l['changements'] as $c)
                                    <div><span class="ch">{{ $c['champ'] }}</span><span class="av">{{ $c['avant'] }}</span><span class="fl">→</span><span class="ap">{{ $c['apres'] }}</span></div>
                                @endforeach
                            </div>
                        </details>
                    @elseif($l['contenu'])
                        <details class="gv-detail">
                            <summary><i class="fa-solid fa-chevron-right"></i> {{ $l['action'] === 'Création' ? 'Voir ce qui a été créé' : 'Voir ce qui a été supprimé' }}</summary>
                            <div class="gv-diff contenu">
                                @foreach($l['contenu'] as $c)
                                    <div><span class="ch">{{ $c['champ'] }}</span><span class="va">{{ $c['valeur'] }}</span></div>
                                @endforeach
                            </div>
                        </details>
                    @endif
                </div>
                <div class="ctl-meta gv-flex">
                    <span class="gv-pastille c-gris">{{ $l['type'] }}</span>
                    <span class="gv-pastille c-{{ $l['couleur'] }}">{{ $l['action'] }}</span>
                </div>
            </div>
        @endforeach
    @empty
        <div class="gv-vide">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <h3>{{ $filtres ? 'Aucune action ne correspond à ces filtres' : 'Aucune action enregistrée pour le moment' }}</h3>
            <p>{{ $filtres ? 'Élargissez la période ou retirez un filtre.' : 'Chaque création, modification ou suppression faite dans votre comptabilité apparaîtra ici, avec son auteur et son heure.' }}</p>
        </div>
    @endforelse

    @if($lignes->total() > 0)
        <div class="gv-pages gv-flex">
            <span>{{ $lignes->firstItem() }}–{{ $lignes->lastItem() }} sur <strong>{{ number_format($lignes->total(), 0, ',', ' ') }}</strong> action{{ $lignes->total() > 1 ? 's' : '' }}</span>
            @if($lignes->hasPages())
                <span class="nav">
                    @if($lignes->onFirstPage())
                        <span class="gv-btn clair petit" style="opacity:.45"><i class="fa-solid fa-chevron-left"></i> Plus récentes</span>
                    @else
                        <a class="gv-btn clair petit" href="{{ $lignes->previousPageUrl() }}"><i class="fa-solid fa-chevron-left"></i> Plus récentes</a>
                    @endif
                    @if($lignes->hasMorePages())
                        <a class="gv-btn clair petit" href="{{ $lignes->nextPageUrl() }}">Plus anciennes <i class="fa-solid fa-chevron-right"></i></a>
                    @else
                        <span class="gv-btn clair petit" style="opacity:.45">Plus anciennes <i class="fa-solid fa-chevron-right"></i></span>
                    @endif
                </span>
            @endif
        </div>
    @endif
</div>
