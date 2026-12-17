<!doctype html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">

@include('components.head')
@include('ecritures.hub._style')

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            @include('components.sidebar')
            <div class="layout-page">
                @include('components.header', ['page_title' => 'Hub des <span class="text-gradient">journaux</span>'])

                <div class="content-wrapper hb-page">
                    <div class="hb-top">
                        <p>Ouvrez un journal pour consulter ses écritures, ou tout un groupe de journaux d'un clic.</p>
                        <span class="hb-exo"><i class="bx bx-calendar"></i>{{ $exerciceActif->intitule ?? 'Aucun exercice' }}</span>
                        <div class="hb-search">
                            <i class="bx bx-search"></i>
                            <input type="search" id="hbRecherche" placeholder="Rechercher un journal (code, intitulé)…" autocomplete="off">
                        </div>
                        <a href="{{ route('accounting_journals') }}" class="hb-btn"><i class="bx bx-cog"></i> Gérer les journaux</a>
                    </div>

                    @forelse($groupedJournals as $groupe => $journals)
                        @php
                            $g = mb_strtoupper($groupe);
                            $icone = match (true) {
                                str_contains($g, 'ACHAT') => 'bx-shopping-bag',
                                str_contains($g, 'VENTE') => 'bx-cart',
                                str_contains($g, 'BANQUE') => 'bx-building',
                                str_contains($g, 'CAISSE') => 'bx-money',
                                str_contains($g, 'TRES') => 'bx-credit-card',
                                str_contains($g, 'NOUVEAU') || $g === 'RAN' => 'bx-history',
                                default => 'bx-spreadsheet',
                            };
                            $pieces = $journals->sum(fn ($j) => $counts[$j->id] ?? 0);
                        @endphp
                        <section class="hb-sec">
                            <div class="hb-sec-head">
                                <span class="hb-sec-ico"><i class="bx {{ $icone }}"></i></span>
                                <div class="hb-grow">
                                    <h2>{{ $groupe }} <small>· {{ $journals->count() }} journal(aux) · {{ number_format($pieces, 0, ',', ' ') }} pièce(s)</small></h2>
                                </div>
                                <a href="{{ route('accounting_entry_list', ['journal_type' => $groupe]) }}" class="hb-voir">Voir toutes les écritures <i class="bx bx-right-arrow-alt"></i></a>
                                <i class="bx bx-chevron-down hb-chev"></i>
                            </div>
                            <div class="hb-grid">
                                @foreach($journals as $journal)
                                    @php $n = $counts[$journal->id] ?? 0; @endphp
                                    <a href="{{ route('accounting_entry_list', ['journal_id' => $journal->id]) }}" class="hb-card {{ $n ? '' : 'vide' }}"
                                       data-q="{{ mb_strtolower($journal->code_journal . ' ' . $journal->intitule) }}">
                                        <span class="hb-sec-ico"><i class="bx {{ $icone }}"></i></span>
                                        <span class="hb-txt">
                                            <span class="hb-code d-block">{{ $journal->code_journal }}</span>
                                            <span class="hb-lib d-block" title="{{ $journal->intitule }}">{{ $journal->intitule ?: '—' }}</span>
                                        </span>
                                        <span class="hb-count">{{ $n ? $n . ' pièce' . ($n > 1 ? 's' : '') : 'Aucune' }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @empty
                        <div class="hb-vide">
                            <i class="bx bx-book-open"></i>
                            <h3>Aucun journal</h3>
                            <p>Créez vos journaux (achats, ventes, banque…) pour commencer la saisie.</p>
                            <a href="{{ route('accounting_journals') }}" class="hb-btn">Configurer les journaux</a>
                        </div>
                    @endforelse
                    <div class="hb-aucun" id="hbAucun">Aucun journal ne correspond à cette recherche.</div>
                </div>
                @include('components.footer')
            </div>
        </div>
    </div>
</body>
</html>
