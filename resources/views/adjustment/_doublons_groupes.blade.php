@forelse($groupes as $g)
    <section class="dp-groupe">
        <header class="dp-tete">
            <span class="dp-nb">{{ $g['pieces']->count() }} pièces identiques</span>
            <span><i class="bx bx-calendar"></i> {{ \Carbon\Carbon::parse($g['date'])->format('d/m/Y') }}</span>
            <span><i class="bx bx-book-open"></i> {{ $g['journal']->code_journal ?? '—' }}</span>
            <span class="dp-montant">{{ number_format($g['total'], 2, ',', ' ') }} FCFA</span>
        </header>
        <table class="dp-table">
            <thead><tr><th>N° saisie</th><th>Référence</th><th>Libellé</th><th>Comptes</th><th>Saisie par</th><th>Enregistrée le</th><th class="r">Actions</th></tr></thead>
            <tbody>
                @foreach($g['pieces'] as $i => $p)
                    @php $l = $p['lignes']->first(); @endphp
                    <tr data-piece="{{ $p['n_saisie'] }}">
                        <td class="dp-mono"><strong>{{ $p['n_saisie'] }}</strong>@if($i === 0) <span class="dp-orig" title="Pièce la plus ancienne du groupe">originale</span>@endif</td>
                        <td>{{ $l->reference_piece ?: '—' }}</td>
                        <td class="dp-lib" title="{{ $l->description_operation }}">{{ $l->description_operation }}</td>
                        <td class="dp-mono">{{ $p['lignes']->map(fn ($x) => $x->planComptable->numero_de_compte ?? '?')->unique()->implode(' · ') }}</td>
                        <td>{{ $l->user ? trim($l->user->name . ' ' . $l->user->last_name) : '—' }}</td>
                        <td class="dp-mono">{{ optional($l->created_at)->format('d/m/Y H:i') }}</td>
                        <td class="r">
                            <a class="dp-act" href="{{ route('ecriture.show', $l->id) }}" title="Voir la pièce"><i class="bx bx-show"></i></a>
                            <a class="dp-act" href="{{ route('accounting_entry_real') }}?n_saisie={{ urlencode($p['n_saisie']) }}" title="Modifier la pièce"><i class="bx bx-edit-alt"></i></a>
                            <button type="button" class="dp-act del" data-supprimer="{{ $p['n_saisie'] }}" title="Supprimer cette pièce (toutes ses lignes)"><i class="bx bx-trash"></i></button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@empty
    <div class="dp-vide"><i class="bx bx-check-shield"></i><strong>Aucun doublon détecté</strong>Aucune pièce ne partage la même date, le même journal et le même montant{{ request()->hasAny(['recherche', 'journal_id', 'mois', 'montant_min']) ? ' avec ces filtres' : '' }}.</div>
@endforelse
