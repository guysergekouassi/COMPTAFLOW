@forelse($entries as $entry)
    <tr data-id="{{ $entry->id }}">
        <td class="be-chk"><input type="checkbox" class="form-check-input be-row" value="{{ $entry->id }}" aria-label="Sélectionner la ligne"></td>
        <td class="be-nowrap">{{ \Carbon\Carbon::parse($entry->date)->format('d/m/Y') }}</td>
        <td><span class="be-jnl">{{ $entry->codeJournal->code_journal ?? '—' }}</span></td>
        <td class="be-nowrap be-mono">{{ $entry->n_saisie }}</td>
        <td class="be-lib" title="{{ $entry->description_operation }}">{{ $entry->description_operation }}</td>
        <td class="be-nowrap">{{ $entry->reference_piece ?: '—' }}</td>
        <td>
            <strong class="be-mono">{{ $entry->planComptable->numero_de_compte ?? '—' }}</strong>
            <span class="be-sub">{{ $entry->planComptable->intitule ?? '' }}</span>
        </td>
        <td>
            @if($entry->planTiers)
                <strong class="be-mono">{{ $entry->planTiers->numero_de_tiers }}</strong>
                <span class="be-sub">{{ $entry->planTiers->intitule }}</span>
            @else
                <span class="be-muted">—</span>
            @endif
        </td>
        <td class="be-num">{{ (float) $entry->debit ? number_format($entry->debit, 2, ',', ' ') : '' }}</td>
        <td class="be-num credit">{{ (float) $entry->credit ? number_format($entry->credit, 2, ',', ' ') : '' }}</td>
    </tr>
@empty
    <tr><td colspan="10" class="be-vide"><i class="bx bx-search-alt"></i><strong>Aucune écriture ne correspond aux filtres</strong></td></tr>
@endforelse
