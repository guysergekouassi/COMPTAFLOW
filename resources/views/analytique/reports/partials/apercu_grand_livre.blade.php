{{--
    Grand livre analytique à l'écran : une carte par section, ses mouvements
    dans l'ordre des dates, et le solde qui court.
--}}
@php
    $fmt = fn ($v) => $v == 0 ? '' : number_format(abs($v), 0, ',', ' ');
    $totD = $results->sum('mouvement_debit'); $totC = $results->sum('mouvement_credit');
@endphp

<div class="ab-kpis">
    <div class="ab-kpi"><span>Mouvements</span><strong>{{ number_format($results->count(), 0, ',', ' ') }}</strong><em>{{ $periode }}</em></div>
    <div class="ab-kpi"><span>Sections</span><strong>{{ $parSection->count() }}</strong><em>{{ $titre }}</em></div>
    <div class="ab-kpi"><span>Total débit</span><strong>{{ number_format($totD, 0, ',', ' ') }}</strong><em>&nbsp;</em></div>
    <div class="ab-kpi"><span>Total crédit</span><strong>{{ number_format($totC, 0, ',', ' ') }}</strong><em>&nbsp;</em></div>
</div>

<div class="ab-outils">
    <button type="button" class="ab-lien" onclick="abToutDeplier(true)"><i class="bx bx-expand-vertical"></i> Tout déplier</button>
    <button type="button" class="ab-lien" onclick="abToutDeplier(false)"><i class="bx bx-collapse-vertical"></i> Tout replier</button>
    <input type="search" class="ab-recherche" placeholder="Rechercher un libellé, une pièce, un compte…" oninput="abRechercher(this.value)">
</div>

<div class="ab-table-wrap">
<table class="ab-table">
    <thead>
        <tr><th class="ab-l" style="width:90px">Date</th><th class="ab-l" style="width:60px">Jnl</th><th class="ab-l" style="width:110px">Pièce</th><th class="ab-l">Libellé</th><th class="ab-l" style="width:170px">Compte</th><th style="width:120px">Débit</th><th style="width:120px">Crédit</th><th style="width:130px">Solde</th></tr>
    </thead>
    <tbody>
    @forelse ($parSection as $sectionId => $lignes)
        @php $p = $lignes->first(); $d = $lignes->sum('mouvement_debit'); $c = $lignes->sum('mouvement_credit'); $cours = 0; @endphp
        <tr class="ab-section" data-cible="sec-{{ $sectionId }}" data-texte="{{ strtolower($p->section_code . ' ' . $p->section_libelle) }}" onclick="abBasculer(this)">
            <td class="ab-l" colspan="5"><i class="bx bx-chevron-right ab-chev"></i><span class="ab-code">{{ $p->section_code }}</span> · {{ $p->section_libelle }}
                <span class="ab-pastille">{{ $p->axe_libelle }}</span><span class="ab-pastille">{{ $lignes->count() }} mvt</span></td>
            <td>{{ $fmt($d) }}</td><td>{{ $fmt($c) }}</td>
            <td class="{{ $d >= $c ? '' : 'ab-pos' }}">{{ $fmt($d - $c) }} {{ $d == $c ? '0' : ($d > $c ? 'D' : 'C') }}</td>
        </tr>
        @foreach ($lignes as $l)
            @php $cours += $l->mouvement_debit - $l->mouvement_credit; @endphp
            <tr class="ab-compte sec-{{ $sectionId }}" data-texte="{{ strtolower($l->description_operation . ' ' . $l->reference_piece . ' ' . $l->n_saisie . ' ' . $l->numero_de_compte . ' ' . $l->compte_libelle) }}">
                <td class="ab-l">{{ \Carbon\Carbon::parse($l->date)->format('d/m/Y') }}</td>
                <td class="ab-l ab-num">{{ $l->code_journal }}</td>
                <td class="ab-l ab-num">{{ $l->reference_piece ?: $l->n_saisie }}</td>
                <td class="ab-l">{{ $l->description_operation }}</td>
                <td class="ab-l"><span class="ab-num">{{ $l->numero_de_compte }}</span> <small class="text-slate-400">{{ \Illuminate\Support\Str::limit($l->compte_libelle, 18) }}</small></td>
                <td>{{ $fmt($l->mouvement_debit) }}</td>
                <td>{{ $fmt($l->mouvement_credit) }}</td>
                <td>{{ $fmt($cours) }} {{ $cours == 0 ? '0' : ($cours > 0 ? 'D' : 'C') }}</td>
            </tr>
        @endforeach
    @empty
        <tr><td colspan="8" class="ab-vide"><i class="bx bx-info-circle"></i> Aucun mouvement ventilé sur cette sélection.</td></tr>
    @endforelse
    </tbody>
    @if ($results->isNotEmpty())
    <tfoot>
        <tr class="ab-total"><td class="ab-l" colspan="5">Total général</td><td>{{ $fmt($totD) }}</td><td>{{ $fmt($totC) }}</td><td>{{ $fmt($totD - $totC) }} {{ $totD == $totC ? '0' : ($totD > $totC ? 'D' : 'C') }}</td></tr>
    </tfoot>
    @endif
</table>
</div>
