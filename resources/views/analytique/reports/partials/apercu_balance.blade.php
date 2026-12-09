{{--
    Balance analytique à l'écran : indicateurs, puis axe › section › comptes.
    Chaque section se déplie pour montrer ses comptes.
--}}
@php
    $fmt = fn ($v) => $v == 0 ? '' : number_format(abs($v), 0, ',', ' ');
    $charges = 0; $produits = 0;
    foreach ($results as $s) {
        foreach ($s->lignes as $l) {
            $solde = $l->total_debit - $l->total_credit;
            if (str_starts_with($l->numero_de_compte, '6')) $charges += $solde;
            if (str_starts_with($l->numero_de_compte, '7')) $produits -= $solde;
        }
    }
    $marge = $produits - $charges;
    $maxSolde = max(1, $results->max(fn ($s) => abs($s->total_debit - $s->total_credit)) ?? 1);
    $totD = $results->sum('total_debit'); $totC = $results->sum('total_credit');
@endphp

<div class="ab-kpis">
    <div class="ab-kpi"><span>Charges ventilées</span><strong>{{ number_format($charges, 0, ',', ' ') }}</strong><em>Classe 6</em></div>
    <div class="ab-kpi"><span>Produits ventilés</span><strong>{{ number_format($produits, 0, ',', ' ') }}</strong><em>Classe 7</em></div>
    <div class="ab-kpi"><span>Résultat analytique</span><strong class="{{ $marge >= 0 ? 'ab-pos' : 'ab-neg' }}">{{ number_format($marge, 0, ',', ' ') }}</strong><em>{{ $produits ? number_format($marge / $produits * 100, 1, ',', ' ') . ' % des produits' : '—' }}</em></div>
    <div class="ab-kpi"><span>Sections mouvementées</span><strong>{{ $results->count() }}</strong><em>{{ $titre }} · {{ $periode }}</em></div>
</div>

<div class="ab-outils">
    <button type="button" class="ab-lien" onclick="abToutDeplier(true)"><i class="bx bx-expand-vertical"></i> Tout déplier</button>
    <button type="button" class="ab-lien" onclick="abToutDeplier(false)"><i class="bx bx-collapse-vertical"></i> Tout replier</button>
    <input type="search" class="ab-recherche" placeholder="Rechercher une section ou un compte…" oninput="abRechercher(this.value)">
</div>

<div class="ab-table-wrap">
<table class="ab-table">
    <thead>
        <tr>
            <th rowspan="2" class="ab-l">Section / Compte</th>
            <th colspan="2">Mouvements</th>
            <th colspan="2">Solde</th>
            <th rowspan="2" style="width:110px">Poids</th>
        </tr>
        <tr class="ab-sous"><th>Débit</th><th>Crédit</th><th>Débiteur</th><th>Créditeur</th></tr>
    </thead>
    <tbody>
    @forelse ($parAxe as $axeLibelle => $sections)
        @if ($parAxe->count() > 1)
            <tr class="ab-axe"><td colspan="6"><i class="bx bx-git-branch"></i> Axe {{ $axeLibelle }}</td></tr>
        @endif
        @foreach ($sections as $s)
            @php $solde = $s->total_debit - $s->total_credit; @endphp
            <tr class="ab-section" data-cible="sec-{{ $s->section_id }}" data-texte="{{ strtolower($s->section_code . ' ' . $s->section_libelle) }}" onclick="abBasculer(this)">
                <td class="ab-l"><i class="bx bx-chevron-right ab-chev"></i><span class="ab-code">{{ $s->section_code }}</span> · {{ $s->section_libelle }}</td>
                <td>{{ $fmt($s->total_debit) }}</td>
                <td>{{ $fmt($s->total_credit) }}</td>
                <td class="ab-neg">{{ $solde > 0 ? $fmt($solde) : '' }}</td>
                <td>{{ $solde < 0 ? $fmt($solde) : '' }}</td>
                <td><span class="ab-barre"><i style="width:{{ round(abs($solde) / $maxSolde * 100) }}%;{{ $solde > 0 ? 'background:#ef4444' : '' }}"></i></span></td>
            </tr>
            @foreach ($s->lignes as $l)
                @php $sl = $l->total_debit - $l->total_credit; @endphp
                <tr class="ab-compte sec-{{ $s->section_id }}" data-texte="{{ strtolower($l->numero_de_compte . ' ' . $l->compte_libelle) }}">
                    <td class="ab-l"><span class="ab-num">{{ $l->numero_de_compte }}</span> {{ $l->compte_libelle }}</td>
                    <td>{{ $fmt($l->total_debit) }}</td>
                    <td>{{ $fmt($l->total_credit) }}</td>
                    <td>{{ $sl > 0 ? $fmt($sl) : '' }}</td>
                    <td>{{ $sl < 0 ? $fmt($sl) : '' }}</td>
                    <td></td>
                </tr>
                @foreach ($l->mouvements ?? [] as $m)
                    <tr class="ab-compte ab-mvt sec-{{ $s->section_id }}" data-texte="{{ strtolower($l->numero_de_compte . ' ' . $m->description_operation) }}">
                        <td class="ab-l">{{ \Carbon\Carbon::parse($m->date)->format('d/m/Y') }} · {{ $m->code_journal }} · {{ $m->reference_piece ?: $m->n_saisie }} · {{ \Illuminate\Support\Str::limit($m->description_operation, 70) }}</td>
                        <td>{{ $fmt((float) $m->debit) }}</td>
                        <td>{{ $fmt((float) $m->credit) }}</td>
                        <td></td><td></td><td></td>
                    </tr>
                @endforeach
            @endforeach
        @endforeach
        @if ($parAxe->count() > 1)
            @php $d = $sections->sum('total_debit'); $c = $sections->sum('total_credit'); @endphp
            <tr class="ab-sous-total"><td class="ab-l">Total axe {{ $axeLibelle }}</td><td>{{ $fmt($d) }}</td><td>{{ $fmt($c) }}</td><td>{{ $d > $c ? $fmt($d - $c) : '' }}</td><td>{{ $c > $d ? $fmt($c - $d) : '' }}</td><td></td></tr>
        @endif
    @empty
        <tr><td colspan="6" class="ab-vide"><i class="bx bx-info-circle"></i> Aucune écriture ventilée sur cette sélection.</td></tr>
    @endforelse
    </tbody>
    @if ($results->isNotEmpty())
    <tfoot>
        <tr class="ab-total"><td class="ab-l">Total général</td><td>{{ $fmt($totD) }}</td><td>{{ $fmt($totC) }}</td><td>{{ $totD > $totC ? $fmt($totD - $totC) : '' }}</td><td>{{ $totC > $totD ? $fmt($totC - $totD) : '' }}</td><td></td></tr>
    </tfoot>
    @endif
</table>
</div>
