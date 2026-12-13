{{-- Une pièce (n° de saisie) = un <tbody> : survol et alternance par pièce. --}}
@forelse(($ecritures ?? collect())->groupBy('n_saisie') as $nSaisie => $group)
    @php
        $first = $group->first();
        $rowCount = $group->count();
        $status = $first->statut ?? 'pending';
        [$badgeClass, $statusLabel, $iconClass] = match ($status) {
            'valid', 'approved' => ['ok', 'Validé', 'bx-check-circle'],
            'rejected' => ['rejet', 'Rejeté', 'bx-x-circle'],
            default => ['attente', 'En attente', 'bx-time'],
        };
    @endphp
    <tbody class="el-piece {{ $loop->odd ? '' : 'alt' }}">
        @foreach($group->values() as $index => $ecriture)
            <tr>
                @if($index === 0)
                    <td rowspan="{{ $rowCount }}" class="el-nowrap">{{ \Carbon\Carbon::parse($ecriture->date)->format('d/m/Y') }}</td>
                    <td rowspan="{{ $rowCount }}" class="el-nowrap">
                        <div class="el-saisie">{{ $ecriture->n_saisie }}</div>
                        @if($ecriture->n_saisie_user)<div class="el-sub">{{ $ecriture->n_saisie_user }}</div>@endif
                    </td>
                    <td rowspan="{{ $rowCount }}" class="text-center">
                        <span class="el-statut {{ $badgeClass }}"><i class="bx {{ $iconClass }}"></i>{{ $statusLabel }}</span>
                        @if($ecriture->admin_modified)
                            <div class="el-sub mt-1" title="Modifiée par un administrateur avant validation"><i class="bx bx-edit-alt"></i> Modifiée par l'admin</div>
                        @endif
                    </td>
                    <td rowspan="{{ $rowCount }}">
                        <span class="el-jnl">{{ $ecriture->codeJournal->code_journal ?? '-' }}</span>
                        @if(!empty($ecriture->codeJournal?->numero_original))
                            <div class="el-sub"><i class="fas fa-file-import"></i> Orig : {{ $ecriture->codeJournal->numero_original }}</div>
                        @endif
                    </td>
                @endif

                <td class="td-poste-treso" data-ecriture-id="{{ $ecriture->id }}">
                    <div class="el-poste">
                        @if($ecriture->posteTresorerie)
                            <span class="el-tag">{{ $ecriture->posteTresorerie->name }}@if($ecriture->posteTresorerie->category) · {{ $ecriture->posteTresorerie->category->name }}@endif</span>
                            <button type="button" class="el-mini" title="Modifier le poste"
                                onclick="window.quickEditPoste({{ $ecriture->id }}, {{ $ecriture->poste_tresorerie_id }}, @js($ecriture->posteTresorerie->name), {{ $ecriture->posteTresorerie->category_id ?? 'null' }}, @js($ecriture->posteTresorerie->syscohada_line_id ?? ''))">
                                <i class="bx bx-edit-alt"></i>
                            </button>
                        @elseif($ecriture->compteTresorerie)
                            <span class="el-tag" title="Compte de trésorerie">{{ $ecriture->compteTresorerie->name }}</span>
                            <button type="button" class="el-mini" title="Créer un poste pour ce compte"
                                onclick="window.quickCreatePoste({{ $ecriture->id }}, {{ $ecriture->compte_tresorerie_id }}, @js($ecriture->compteTresorerie->name))">
                                <i class="bx bx-plus"></i>
                            </button>
                        @elseif($ecriture->planComptable && str_starts_with($ecriture->planComptable->numero_de_compte, '5'))
                            <span class="el-muted">Non défini</span>
                            <button type="button" class="el-mini warn" title="Créer un poste de trésorerie"
                                onclick="window.quickCreatePoste({{ $ecriture->id }}, null)">
                                <i class="bx bx-plus"></i>
                            </button>
                        @else
                            <span class="el-muted">-</span>
                        @endif
                    </div>
                </td>

                @if($index === 0)
                    <td rowspan="{{ $rowCount }}" class="el-nowrap">{{ $ecriture->reference_piece ?: '-' }}</td>
                @endif

                @php
                    $numeroCompte = $ecriture->planComptable->numero_de_compte ?? '';
                    $intituleCompte = mb_strtoupper($ecriture->planComptable->intitule ?? '');
                    $isVatLine = str_starts_with($numeroCompte, '443') || str_starts_with($numeroCompte, '445')
                        || (str_starts_with($numeroCompte, '44') && str_contains($intituleCompte, 'TVA'));
                    $hasPrefix = str_starts_with(mb_strtoupper((string) $ecriture->description_operation), 'TVA');
                @endphp
                <td class="el-desc" title="{{ $ecriture->description_operation }}">{{ ($isVatLine && !$hasPrefix) ? 'TVA / ' : '' }}{{ $ecriture->description_operation }}</td>
                <td>
                    <div class="el-compte">{{ $ecriture->planComptable->numero_de_compte ?? '-' }}</div>
                    <div class="el-sub el-trunc" title="{{ $ecriture->planComptable->intitule ?? '' }}">{{ $ecriture->planComptable->intitule ?? '' }}</div>
                </td>
                <td>
                    @if($ecriture->planTiers)
                        <div class="el-compte">{{ $ecriture->planTiers->numero_de_tiers }}</div>
                        <div class="el-sub el-trunc" title="{{ $ecriture->planTiers->intitule }}">{{ $ecriture->planTiers->intitule }}</div>
                    @else
                        <span class="el-muted">-</span>
                    @endif
                </td>
                <td class="text-center">
                    @if((int) $ecriture->plan_analytique === 1)
                        <button type="button" class="el-ana" onclick="window.voirVentilations({{ $ecriture->id }}, @js($ecriture->n_saisie))" title="Voir le détail analytique">
                            <i class="fas fa-chart-pie"></i> Oui
                        </button>
                        <script type="application/json" id="vent-data-{{ $ecriture->id }}">{!! json_encode($ecriture->ventilations->map(fn ($v) => [
                            'axe' => $v->section->axe->libelle ?? '-',
                            'section' => $v->section->libelle ?? '-',
                            'montant' => number_format($v->montant, 2, ',', ' ') . ' FCFA',
                            'pourcentage' => number_format($v->pourcentage, 2, ',', ' ') . '%',
                        ])) !!}</script>
                    @else
                        <span class="el-muted">Non</span>
                    @endif
                </td>
                <td class="el-num debit">{{ (float) $ecriture->debit ? number_format((float) $ecriture->debit, 2, ',', ' ') : '' }}</td>
                <td class="el-num credit">{{ (float) $ecriture->credit ? number_format((float) $ecriture->credit, 2, ',', ' ') : '' }}</td>

                @if($index === 0)
                    <td rowspan="{{ $rowCount }}" class="text-center">
                        @if($ecriture->piece_justificatif)
                            <a href="{{ \App\Support\PieceJustificative::url($ecriture) }}" target="_blank" class="el-act" title="Voir la pièce"><i class="bx bx-file"></i></a>
                        @else
                            <span class="el-muted">-</span>
                        @endif
                    </td>
                    <td rowspan="{{ $rowCount }}" class="el-nowrap text-center">
                        <a href="{{ route('accounting_entry_real') }}?n_saisie={{ urlencode($ecriture->n_saisie) }}" class="el-act edit" title="Modifier l'écriture"><i class="bx bx-edit-alt"></i></a>
                        <a href="{{ route('ecriture.show', $ecriture->id) }}" class="el-act" title="Détails"><i class="bx bx-show"></i></a>
                        <button type="button" class="el-act del" onclick="window.confirmDeleteBySaisie(@js($ecriture->n_saisie))" title="Supprimer la pièce"><i class="bx bx-trash"></i></button>
                    </td>
                @endif
            </tr>
        @endforeach
    </tbody>
@empty
    <tbody>
        <tr>
            <td colspan="14" class="el-vide">
                <i class="bx bx-search-alt"></i>
                <strong>Aucune écriture ne correspond à ces critères</strong>
                <span>Modifiez ou réinitialisez les filtres pour élargir la recherche.</span>
            </td>
        </tr>
    </tbody>
@endforelse
