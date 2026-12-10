<!doctype html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">

@include('components.head')
@include('ecritures.hub._style')

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            @include('components.sidebar')
            <div class="layout-page">
                @include('components.header', ['page_title' => 'Hub des <span class="text-gradient">tiers</span>'])

                <div class="content-wrapper hb-page">
                    <div class="hb-top">
                        <p>Accédez directement aux écritures d'un client, d'un fournisseur ou de toute une catégorie de tiers.</p>
                        <span class="hb-exo"><i class="bx bx-calendar"></i>{{ $exerciceActif->intitule ?? 'Aucun exercice' }}</span>
                        <div class="hb-search">
                            <i class="bx bx-search"></i>
                            <input type="search" id="hbRecherche" placeholder="Rechercher un tiers (n°, nom)…" autocomplete="off">
                        </div>
                        <a href="{{ route('plan_tiers') }}" class="hb-btn"><i class="bx bx-list-ul"></i> Plan tiers</a>
                    </div>

                    @forelse($groupedTiers as $categorie => $tiers)
                        @php
                            [$icone, $libelle] = match ($categorie) {
                                'CLIENTS', 'CLIENT' => ['bx-user-pin', 'Clients'],
                                'FOURNISSEURS', 'FOURNISSEUR' => ['bx-package', 'Fournisseurs'],
                                'PERSONNEL', 'SALARIÉ', 'SALARIES' => ['bx-briefcase-alt', 'Personnel'],
                                'ORGANISMES SOCIAUX' => ['bx-shield-quarter', 'Organismes sociaux'],
                                'ÉTAT & IMPÔTS' => ['bx-building-house', 'État & impôts'],
                                'ASSOCIÉS' => ['bx-group', 'Associés'],
                                'DÉBITEURS & CRÉDITEURS DIVERS' => ['bx-transfer', 'Débiteurs & créditeurs divers'],
                                'COMPTES TRANSITOIRES' => ['bx-time-five', 'Comptes transitoires'],
                                'DETTES SUR IMMO' => ['bx-buildings', 'Dettes sur immobilisations'],
                                'DÉPRÉCIATION' => ['bx-trending-down', 'Dépréciations'],
                                default => ['bx-category-alt', ucfirst(mb_strtolower($categorie))],
                            };
                            $pieces = $tiers->sum(fn ($t) => $counts[$t->id] ?? 0);
                        @endphp
                        <section class="hb-sec">
                            <div class="hb-sec-head">
                                <span class="hb-sec-ico"><i class="bx {{ $icone }}"></i></span>
                                <div class="hb-grow">
                                    <h2>{{ $libelle }} <small>· {{ $tiers->count() }} tiers · {{ number_format($pieces, 0, ',', ' ') }} pièce(s)</small></h2>
                                </div>
                                <a href="{{ route('accounting_entry_list', ['tiers_categorie' => $categorie]) }}" class="hb-voir">Voir toutes les écritures <i class="bx bx-right-arrow-alt"></i></a>
                                <i class="bx bx-chevron-down hb-chev"></i>
                            </div>
                            <div class="hb-grid">
                                @foreach($tiers as $tier)
                                    @php $n = $counts[$tier->id] ?? 0; @endphp
                                    <a href="{{ route('accounting_entry_list', ['plan_tiers_id' => $tier->id]) }}" class="hb-card {{ $n ? '' : 'vide' }}"
                                       data-q="{{ mb_strtolower($tier->numero_de_tiers . ' ' . $tier->intitule) }}"
                                       title="Compte collectif : {{ $tier->compte->numero_de_compte ?? 'non renseigné' }}">
                                        <span class="hb-txt">
                                            <span class="hb-code d-block">{{ $tier->numero_de_tiers }}</span>
                                            <span class="hb-lib d-block">{{ $tier->intitule ?: '—' }}</span>
                                        </span>
                                        <span class="hb-count">{{ $n ? $n . ' pièce' . ($n > 1 ? 's' : '') : 'Aucune' }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </section>
                    @empty
                        <div class="hb-vide">
                            <i class="bx bx-user-x"></i>
                            <h3>Aucun tiers enregistré</h3>
                            <p>Importez ou créez vos tiers pour accéder à leurs écritures depuis ce hub.</p>
                            <a href="{{ route('plan_tiers') }}" class="hb-btn">Configurer le plan tiers</a>
                        </div>
                    @endforelse
                    <div class="hb-aucun" id="hbAucun">Aucun tiers ne correspond à cette recherche.</div>
                </div>
                @include('components.footer')
            </div>
        </div>
    </div>
</body>
</html>
