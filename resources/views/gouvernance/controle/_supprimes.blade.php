{{-- Onglet « Éléments supprimés » : tout ce qui a été supprimé, gardé 30 jours. --}}
@php
    $filtres = array_filter(request()->only(['du', 'au', 'utilisateur', 'objet', 'q']), fn ($v) => $v !== null && $v !== '');
@endphp

<p class="gv-intro">Tout ce qui est supprimé dans <strong>{{ $entreprise->company_name ?? 'cette entreprise' }}</strong> reste consultable ici pendant {{ $stats['retention'] }} jours, puis est effacé définitivement.</p>

<div class="gv-chiffres trois">
    <div class="gv-chiffre">
        <span class="ico c-bleu"><i class="fa-solid fa-box-archive"></i></span>
        <span><b>{{ number_format($stats['total'], 0, ',', ' ') }}</b><span>Éléments conservés</span></span>
    </div>
    <div class="gv-chiffre">
        <span class="ico c-jaune"><i class="fa-solid fa-layer-group"></i></span>
        <span><b>{{ number_format($stats['lots'], 0, ',', ' ') }}</b><span>Suppressions en lot</span></span>
    </div>
    <div class="gv-chiffre">
        <span class="ico c-rouge"><i class="fa-solid fa-hourglass-end"></i></span>
        <span><b>{{ number_format($stats['expire_7j'], 0, ',', ' ') }}</b><span>Effacés dans moins de 7 jours</span></span>
    </div>
</div>

<div class="gv-carte" style="margin-bottom:14px">
    <form method="GET" action="{{ route('admin.controle') }}" class="gv-filtres gv-flex">
        <input type="hidden" name="onglet" value="supprimes">
        <div class="gv-champ large">
            <label for="s-q">Rechercher</label>
            <input type="search" id="s-q" name="q" value="{{ request('q') }}" placeholder="N° de compte, tiers, libellé d'écriture…">
        </div>
        <div class="gv-champ">
            <label for="s-o">Type</label>
            <select id="s-o" name="objet">
                <option value="">Tous</option>
                @foreach($objets as $base => $libelle)
                    <option value="{{ $base }}" @selected(request('objet') === $base)>{{ $libelle }}</option>
                @endforeach
            </select>
        </div>
        <div class="gv-champ">
            <label for="s-u">Supprimé par</label>
            <select id="s-u" name="utilisateur">
                <option value="">Tout le monde</option>
                @foreach($membres as $m)
                    <option value="{{ $m->id }}" @selected((string) request('utilisateur') === (string) $m->id)>{{ trim($m->name . ' ' . $m->last_name) }}</option>
                @endforeach
            </select>
        </div>
        <div class="gv-champ"><label for="s-du">Du</label><input type="date" id="s-du" name="du" value="{{ request('du') }}"></div>
        <div class="gv-champ"><label for="s-au">Au</label><input type="date" id="s-au" name="au" value="{{ request('au') }}"></div>
        <button type="submit" class="gv-btn bleu"><i class="fa-solid fa-filter"></i> Filtrer</button>
        @if($filtres)
            <a href="{{ route('admin.controle', ['onglet' => 'supprimes']) }}" class="gv-btn clair">Effacer</a>
        @endif
    </form>
</div>

<div class="gv-carte">
    @if($elements->isEmpty())
        <div class="gv-vide">
            <i class="fa-solid fa-box-open"></i>
            <h3>{{ $filtres ? 'Aucun élément ne correspond à ces filtres' : 'Rien n\'a été supprimé ces ' . $stats['retention'] . ' derniers jours' }}</h3>
            <p>Les écritures, comptes, tiers ou journaux supprimés apparaîtront ici, avec leur contenu complet.</p>
        </div>
    @else
        <div class="gv-defile">
            <table class="gv-table">
                <thead>
                    <tr>
                        <th style="width:130px">Supprimé le</th>
                        <th style="width:170px">Par</th>
                        <th>Élément supprimé</th>
                        <th style="width:170px">Conservé encore</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($elements as $e)
                        @php $a = $e['archive']; $urgent = $e['jours'] <= 7; @endphp
                        <tr>
                            <td>
                                <div style="font-weight:700">{{ optional($a->deleted_at)->format('d/m/Y') }}</div>
                                <div class="muet">{{ optional($a->deleted_at)->format('H:i') }}</div>
                            </td>
                            <td>
                                <div style="display:flex;align-items:center;gap:8px">
                                    <span class="gv-avatar petit">{{ mb_strtoupper(mb_substr($e['auteur'], 0, 1)) }}</span>
                                    <span>{{ $e['auteur'] }}</span>
                                </div>
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin-bottom:3px">
                                    <span class="gv-pastille c-gris">{{ $e['type'] }}</span>
                                    @if($a->batch_id && $a->batch_size > 1)
                                        <span class="gv-pastille c-jaune" title="Supprimé avec d'autres éléments en une seule opération">Lot de {{ $a->batch_size }}</span>
                                    @endif
                                </div>
                                <div style="font-weight:600">{{ $a->label }}</div>
                                @if($e['contenu'])
                                    <details class="gv-detail">
                                        <summary><i class="fa-solid fa-chevron-right"></i> Voir le contenu</summary>
                                        <div class="gv-diff contenu">
                                            @foreach($e['contenu'] as $c)
                                                <div><span class="ch">{{ $c['champ'] }}</span><span class="va">{{ $c['valeur'] }}</span></div>
                                            @endforeach
                                        </div>
                                    </details>
                                @endif
                            </td>
                            <td>
                                <div class="ctl-reste {{ $urgent ? 'urgent' : '' }}">
                                    <small>{{ $e['jours'] }} jour{{ $e['jours'] > 1 ? 's' : '' }} · jusqu'au {{ optional($a->expires_at)->format('d/m/Y') }}</small>
                                    <div class="barre"><i style="width: {{ max(4, min(100, round($e['jours'] / max(1, $stats['retention']) * 100))) }}%"></i></div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="gv-pages gv-flex">
            <span>{{ $archives->firstItem() }}–{{ $archives->lastItem() }} sur <strong>{{ $archives->total() }}</strong> élément{{ $archives->total() > 1 ? 's' : '' }}</span>
            @if($archives->hasPages())
                <span class="nav">
                    @if(!$archives->onFirstPage())<a class="gv-btn clair petit" href="{{ $archives->previousPageUrl() }}"><i class="fa-solid fa-chevron-left"></i> Précédents</a>@endif
                    @if($archives->hasMorePages())<a class="gv-btn clair petit" href="{{ $archives->nextPageUrl() }}">Suivants <i class="fa-solid fa-chevron-right"></i></a>@endif
                </span>
            @endif
        </div>
    @endif
</div>

<div class="gv-note gv-flex" style="margin-top:14px">
    <i class="fa-solid fa-circle-info"></i>
    <span>Un élément supprimé par erreur peut être remis en place pendant ces {{ $stats['retention'] }} jours par l'administrateur de la plateforme ComptaFlow : communiquez-lui l'élément et sa date de suppression.</span>
</div>
