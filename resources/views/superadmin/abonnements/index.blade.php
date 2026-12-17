<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact">
@include('components.head')
@include('superadmin.abonnements.partials.styles')
@php
    use App\Models\Abonnement;
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $moisProchain = \Illuminate\Support\Str::ucfirst(now()->addMonthNoOverflow()->locale('fr')->translatedFormat('F Y'));
    $filtres = [
        'tous' => 'Tous', 'cabinets' => 'Cabinets', 'entreprises' => 'Entreprises indépendantes',
        'essais' => 'Essais gratuits', 'proches' => 'Échéance sous 30 j', 'echus' => 'Échus / bloqués', 'sans' => 'Sans abonnement',
    ];
@endphp
<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Abonnements'])
            <div class="content-wrapper">
                <div class="container-xxl flex-grow-1 container-p-y ab-page">

                    @foreach(['success' => 'success', 'error' => 'danger', 'info' => 'info'] as $cle => $classe)
                        @if(session($cle))
                            <div class="alert alert-{{ $classe }} alert-dismissible fade show" role="alert" style="border-radius:12px;">
                                {{ session($cle) }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                            </div>
                        @endif
                    @endforeach
                    @if($errors->any())
                        <div class="alert alert-danger" style="border-radius:12px;">{{ $errors->first() }}</div>
                    @endif

                    <div class="ab-tete">
                        <div class="ab-tete-texte">
                            <p>Les <strong>cabinets</strong> s'abonnent pour tous leurs dossiers ; les <strong>entreprises indépendantes</strong> pour elles-mêmes.
                                À l'échéance, l'accès est coupé automatiquement (le cabinet et tous ses dossiers) jusqu'au réabonnement.</p>
                        </div>
                        <a href="{{ route('superadmin.packs') }}" class="ab-btn clair"><i class="fa-solid fa-gem"></i> Offres et tarifs</a>
                        @unless($indisponible)
                            <button type="button" class="ab-btn bleu" data-ab-basculer><i class="fa-solid fa-right-left"></i> Basculer vers une offre</button>
                        @endunless
                    </div>

                    @if($indisponible)
                        <div class="alert alert-warning" style="border-radius:12px;">Les tables des abonnements ne sont pas encore en place : lancez <code>php artisan migrate</code>.</div>
                    @endif

                    @if(!$indisponible && $kpi['essais_indetermines'] > 0)
                        <div class="ab-essais">
                            <i class="fa-solid fa-gift ico"></i>
                            <div class="txt">
                                <strong>{{ $kpi['essais_indetermines'] }} compte(s) en essai gratuit à durée indéterminée.</strong>
                                Ces cabinets et entreprises existaient avant les abonnements : leur accès reste ouvert jusqu'à leur bascule vers une offre payante.
                            </div>
                            <button type="button" class="ab-btn violet" data-ab-basculer data-preselection="essai_indetermine">
                                <i class="fa-solid fa-right-left"></i> Préparer leur bascule
                            </button>
                        </div>
                    @endif

                    {{-- Indicateurs --}}
                    <div class="ab-kpis cinq">
                        <div class="ab-kpi ok">
                            <div class="lib"><i class="fa-solid fa-circle-check"></i> Abonnements actifs</div>
                            <div class="val">{{ $kpi['actifs'] }}</div>
                            <div class="sous">Titulaires dont l'accès est ouvert.</div>
                        </div>
                        <div class="ab-kpi">
                            <div class="lib"><i class="fa-solid fa-rotate"></i> À renouveler le mois prochain</div>
                            <div class="val">{{ $kpi['mois_prochain'] }}</div>
                            <div class="sous">Échéances en {{ $moisProchain }} · <b>{{ $fcfa($kpi['mois_prochain_montant']) }} F</b></div>
                        </div>
                        <div class="ab-kpi alerte">
                            <div class="lib"><i class="fa-solid fa-hourglass-half"></i> Échéance sous 30 jours</div>
                            <div class="val">{{ $kpi['sous_30_jours'] }}</div>
                            <div class="sous">À relancer avant la coupure.</div>
                        </div>
                        <div class="ab-kpi danger">
                            <div class="lib"><i class="fa-solid fa-lock"></i> Échus / bloqués</div>
                            <div class="val">{{ $kpi['echus_bloques'] }}</div>
                            <div class="sous">Accès coupé (dossiers du cabinet compris).</div>
                        </div>
                        <div class="ab-kpi essai">
                            <div class="lib"><i class="fa-solid fa-gift"></i> Essais gratuits</div>
                            <div class="val">{{ $kpi['essais_indetermines'] + $kpi['essais_7_jours'] }}</div>
                            <div class="sous"><b>{{ $kpi['essais_indetermines'] }}</b> à durée indéterminée · <b>{{ $kpi['essais_7_jours'] }}</b> de 7 jours</div>
                        </div>
                    </div>
                    <div class="ab-kpis deux">
                        <div class="ab-kpi large">
                            <div class="lib"><i class="fa-solid fa-coins"></i> Revenus attendus · {{ $moisProchain }}</div>
                            <div class="val">{{ $fcfa($kpi['attendu_abonnements'] + $kpi['attendu_reabonnements']) }} <small>F</small></div>
                            <div class="ab-split">
                                <div><span>Abonnements (nouveaux)</span><strong>{{ $fcfa($kpi['attendu_abonnements']) }} F</strong></div>
                                <div><span>Réabonnements (échéances)</span><strong>{{ $fcfa($kpi['attendu_reabonnements']) }} F</strong></div>
                                <div><span>Réactivations possibles</span><strong>{{ $fcfa($kpi['attendu_reactivations']) }} F</strong></div>
                            </div>
                        </div>
                        <div class="ab-kpi large">
                            <div class="lib"><i class="fa-solid fa-sack-dollar"></i> Enregistré ce mois-ci</div>
                            <div class="val">{{ $fcfa($kpi['encaisse_abonnements'] + $kpi['encaisse_reabonnements']) }} <small>F</small></div>
                            <div class="ab-split">
                                <div><span>Abonnements</span><strong>{{ $fcfa($kpi['encaisse_abonnements']) }} F</strong></div>
                                <div><span>Réabonnements et réactivations</span><strong>{{ $fcfa($kpi['encaisse_reabonnements']) }} F</strong></div>
                            </div>
                        </div>
                    </div>

                    {{-- Abonnements --}}
                    <div class="ab-carte">
                        <div class="ab-carte-tete">
                            <div>
                                <h2>Titulaires et abonnements</h2>
                                <p>Activation, réabonnement, réactivation et blocage manuel.</p>
                            </div>
                            <form class="ab-droite ab-recherche" method="GET" action="{{ route('superadmin.abonnements.index') }}">
                                <input type="hidden" name="filtre" value="{{ $filtre }}">
                                <input type="search" name="q" value="{{ $recherche }}" placeholder="Rechercher un titulaire…" aria-label="Rechercher">
                                <button class="ab-btn clair petit" type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
                            </form>
                        </div>
                        <div style="padding:12px 18px 0;">
                            <nav class="ab-onglets" aria-label="Filtres">
                                @foreach($filtres as $cle => $libelle)
                                    <a href="{{ route('superadmin.abonnements.index', array_filter(['filtre' => $cle, 'q' => $recherche])) }}" class="{{ $filtre === $cle ? 'on' : '' }}">
                                        {{ $libelle }}<span>{{ $compteurs[$cle] ?? 0 }}</span>
                                    </a>
                                @endforeach
                            </nav>
                        </div>
                        <div class="table-responsive" style="margin-top:12px;">
                            <table class="ab-table">
                                <thead>
                                <tr>
                                    <th>Titulaire</th>
                                    <th>Type</th>
                                    <th>Offre</th>
                                    <th class="num">Montant période</th>
                                    <th>Échéance</th>
                                    <th>Statut</th>
                                    <th class="actions">Actions</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($lignes as $l)
                                    @php $a = $l['abonnement']; @endphp
                                    <tr>
                                        <td>
                                            <div class="nom">{{ $l['nom'] }}</div>
                                            <div class="detail" title="{{ $l['detail'] }}">{{ $l['detail'] ?: '—' }}</div>
                                        </td>
                                        <td>
                                            @if($l['type'] === 'cabinet')
                                                <span class="ab-badge cabinet"><i class="fa-solid fa-briefcase"></i> Cabinet</span>
                                                <span class="ab-jours">{{ $l['dossiers'] }} dossier(s) couvert(s)</span>
                                            @else
                                                <span class="ab-badge entreprise"><i class="fa-solid fa-building"></i> Entreprise</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($a)
                                                <div class="nom" style="font-weight:600">{{ $a->estEssai() ? $a->libelleOffre() : ($a->offre->nom ?? 'Offre supprimée') }}</div>
                                                @unless($a->estEssai())
                                                    <span class="ab-jours">{{ Abonnement::PERIODICITES[$a->periodicite] ?? $a->periodicite }}</span>
                                                @endunless
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="num">{{ $a ? ($a->estEssai() && !$a->offre_id ? 'Gratuit' : $fcfa($a->montantRenouvellement()) . ' F') : '—' }}</td>
                                        <td>
                                            @if($a && $a->date_echeance)
                                                {{ $a->date_echeance->format('d/m/Y') }}
                                                @php $j = $l['jours']; @endphp
                                                <span class="ab-jours {{ $j < 0 ? 'retard' : '' }}">
                                                    {{ $j < 0 ? 'échu depuis ' . abs($j) . ' j' : ($j === 0 ? 'dernier jour' : 'dans ' . $j . ' j') }}
                                                </span>
                                            @elseif($a && $a->estEssaiIndetermine())
                                                Durée indéterminée
                                            @elseif($a)
                                                Sans échéance
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="ab-badge {{ $l['etat'] }}">{{ Abonnement::libelleEtat($l['etat']) }}</span>
                                            @if($a && $a->bloque_manuellement && $a->motif_blocage)
                                                <span class="ab-jours" title="{{ $a->motif_blocage }}">{{ \Illuminate\Support\Str::limit($a->motif_blocage, 36) }}</span>
                                            @endif
                                        </td>
                                        <td class="actions">
                                            @if(!$a || $a->periodes->isEmpty())
                                                <button type="button" class="ab-btn bleu petit" data-ab-ouvrir="activer"
                                                        data-url="{{ route('superadmin.abonnements.activer') }}"
                                                        data-titulaire="{{ $l['type'] }}:{{ $l['id'] }}" data-cible="{{ $l['type'] }}"
                                                        data-nom="{{ $l['nom'] }}">
                                                    <i class="fa-solid {{ $a && $a->estEssai() ? 'fa-right-left' : 'fa-play' }}"></i> {{ $a && $a->estEssai() ? 'Basculer' : 'Activer' }}
                                                </button>
                                            @else
                                                @php
                                                    $coupe = $a->estBloque();
                                                    $historique = $a->periodes->map(fn ($p) => [
                                                        'nature' => $p->libelleNature(),
                                                        'offre' => $p->offre->nom ?? '—',
                                                        'periodicite' => Abonnement::PERIODICITES[$p->periodicite] ?? $p->periodicite,
                                                        'du' => $p->du->format('d/m/Y'),
                                                        'au' => $p->au->format('d/m/Y'),
                                                        'montant' => $fcfa($p->montant) . ' F',
                                                        'le' => $p->created_at?->format('d/m/Y'),
                                                    ])->values();
                                                @endphp
                                                <button type="button" class="ab-btn {{ $coupe ? 'vert' : 'clair' }} petit" data-ab-ouvrir="{{ $coupe ? 'reactiver' : 'reabonner' }}"
                                                        data-url="{{ route('superadmin.abonnements.renouveler', $a->id) }}"
                                                        data-cible="{{ $l['type'] }}" data-nom="{{ $l['nom'] }}"
                                                        data-offre="{{ $a->offre_id }}" data-periodicite="{{ $a->periodicite }}"
                                                        data-echeance="{{ $a->date_echeance?->format('d/m/Y') }}">
                                                    <i class="fa-solid {{ $coupe ? 'fa-unlock' : 'fa-rotate' }}"></i> {{ $coupe ? 'Réactiver' : 'Réabonner' }}
                                                </button>
                                                @if($a->bloque_manuellement)
                                                    <form method="POST" action="{{ route('superadmin.abonnements.debloquer', $a->id) }}">
                                                        @csrf
                                                        <button type="submit" class="ab-btn clair petit" title="Lever le blocage manuel"><i class="fa-solid fa-lock-open"></i></button>
                                                    </form>
                                                @else
                                                    <button type="button" class="ab-btn rouge petit" title="Bloquer" data-ab-bloquer
                                                            data-url="{{ route('superadmin.abonnements.bloquer', $a->id) }}"
                                                            data-nom="{{ $l['nom'] }}" data-cible="{{ $l['type'] }}" data-dossiers="{{ $l['dossiers'] }}">
                                                        <i class="fa-solid fa-ban"></i>
                                                    </button>
                                                @endif
                                                <button type="button" class="ab-btn clair petit" title="Historique" data-ab-historique
                                                        data-nom="{{ $l['nom'] }}"
                                                        data-periodes="{{ json_encode($historique) }}">
                                                    <i class="fa-solid fa-clock-rotate-left"></i>
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="ab-vide">Aucun titulaire ne correspond à ce filtre.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if(!$indisponible && $lignes->total())
                            <div class="ab-pied">
                                <span>{{ $lignes->firstItem() }}–{{ $lignes->lastItem() }} sur <b>{{ $lignes->total() }}</b> titulaire(s)</span>
                                {{ $lignes->links() }}
                            </div>
                        @endif
                    </div>
                </div>
                @include('components.footer')
            </div>
        </div>
    </div>
</div>

{{-- Modale : activation / réabonnement / réactivation --}}
<div class="modal fade ab-modal" id="abModalAbonnement" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form method="POST" id="abFormAbonnement">
                @csrf
                <input type="hidden" name="titulaire" id="abTitulaire">
                <div class="modal-header">
                    <h5 class="modal-title" id="abTitre">Abonnement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="ab-encart mb-3" id="abExplication"></div>
                    @include('superadmin.abonnements.partials.choix_offre', ['cible' => null, 'prefixe' => 'abm', 'nomDate' => 'date_debut', 'offres' => $offres])
                    <div class="mt-2">
                        <label for="abReference">Référence du règlement (facultatif)</label>
                        <input type="text" name="reference" id="abReference" class="form-control" maxlength="120" placeholder="N° de reçu, transaction mobile money…">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ab-btn clair" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="ab-btn bleu" id="abValider">Valider</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modale : blocage manuel --}}
<div class="modal fade ab-modal" id="abModalBloquer" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" id="abFormBloquer">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Bloquer l'accès</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="ab-encart alerte mb-3" id="abBloquerTexte"></div>
                    <label for="abMotif">Motif (affiché au titulaire)</label>
                    <input type="text" name="motif" id="abMotif" class="form-control" maxlength="255" required placeholder="Ex. : règlement non reçu">
                </div>
                <div class="modal-footer">
                    <button type="button" class="ab-btn clair" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="ab-btn rouge"><i class="fa-solid fa-ban"></i> Bloquer</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modale : historique --}}
<div class="modal fade ab-modal" id="abModalHistorique" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="abHistoriqueTitre">Historique</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="ab-table">
                        <thead><tr><th>Nature</th><th>Offre</th><th>Période</th><th class="num">Montant</th><th>Enregistré le</th></tr></thead>
                        <tbody id="abHistoriqueCorps"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="ab-btn clair" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var modal = function (id) { return bootstrap.Modal.getOrCreateInstance(document.getElementById(id)); };
    var echapper = function (t) { var d = document.createElement('div'); d.textContent = t == null ? '' : t; return d.innerHTML; };

    document.querySelectorAll('[data-ab-ouvrir]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var mode = btn.dataset.abOuvrir, cible = btn.dataset.cible;
            var form = document.getElementById('abFormAbonnement');
            form.action = btn.dataset.url;
            document.getElementById('abTitulaire').value = btn.dataset.titulaire || '';
            document.getElementById('abTitulaire').disabled = mode !== 'activer';

            var select = document.getElementById('abm-offre');
            var premier = null;
            Array.prototype.forEach.call(select.options, function (o) {
                var ok = o.dataset.cible === cible;
                o.hidden = !ok; o.disabled = !ok;
                if (ok && !premier) premier = o;
            });
            Array.prototype.forEach.call(select.querySelectorAll('optgroup'), function (g) {
                g.hidden = !Array.prototype.some.call(g.children, function (o) { return !o.disabled; });
            });
            var voulu = btn.dataset.offre && select.querySelector('option[value="' + btn.dataset.offre + '"]:not([disabled])');
            select.value = (voulu || premier || {}).value || '';
            var per = form.querySelector('input[name=periodicite][value="' + (btn.dataset.periodicite || 'mensuel') + '"]');
            if (per) per.checked = true;

            var debut = document.getElementById('abm-debut');
            debut.closest('.mb-2').style.display = mode === 'activer' ? '' : 'none';
            debut.disabled = mode !== 'activer';

            var nom = echapper(btn.dataset.nom);
            var portee = cible === 'cabinet' ? ' L\'abonnement du cabinet couvre tous ses dossiers.' : '';
            var titres = { activer: 'Activer l\'abonnement', reabonner: 'Réabonnement', reactiver: 'Réactiver l\'abonnement' };
            var textes = {
                activer: 'Première période pour <b>' + nom + '</b>.' + portee,
                reabonner: '<b>' + nom + '</b> : la nouvelle période commence après l\'échéance actuelle (' + echapper(btn.dataset.echeance) + ').' + portee,
                reactiver: '<b>' + nom + '</b> est coupé : la nouvelle période commence aujourd\'hui et l\'accès est rouvert immédiatement.' + portee
            };
            document.getElementById('abTitre').textContent = titres[mode];
            document.getElementById('abExplication').innerHTML = textes[mode];
            document.getElementById('abValider').textContent = titres[mode];
            var bloc = document.getElementById('abm-choix');
            if (bloc && bloc.majChoixOffre) bloc.majChoixOffre();
            modal('abModalAbonnement').show();
        });
    });

    document.querySelectorAll('[data-ab-bloquer]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('abFormBloquer').action = btn.dataset.url;
            var nom = echapper(btn.dataset.nom);
            document.getElementById('abBloquerTexte').innerHTML = btn.dataset.cible === 'cabinet'
                ? 'Le cabinet <b>' + nom + '</b> et ses <b>' + echapper(btn.dataset.dossiers) + '</b> dossier(s) verront « Abonnement échu » jusqu\'au déblocage ou à la réactivation.'
                : 'L\'entreprise <b>' + nom + '</b> verra « Abonnement échu » jusqu\'au déblocage ou à la réactivation.';
            document.getElementById('abMotif').value = '';
            modal('abModalBloquer').show();
        });
    });

    document.querySelectorAll('[data-ab-historique]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var lignes = JSON.parse(btn.dataset.periodes || '[]');
            document.getElementById('abHistoriqueTitre').textContent = 'Historique — ' + btn.dataset.nom;
            document.getElementById('abHistoriqueCorps').innerHTML = lignes.length ? lignes.map(function (p) {
                return '<tr><td>' + echapper(p.nature) + '</td><td>' + echapper(p.offre) + ' <span class="ab-jours">' + echapper(p.periodicite) + '</span></td>'
                    + '<td>' + echapper(p.du) + ' → ' + echapper(p.au) + '</td><td class="num">' + echapper(p.montant) + '</td><td>' + echapper(p.le) + '</td></tr>';
            }).join('') : '<tr><td colspan="5" class="ab-vide">Aucune période enregistrée.</td></tr>';
            modal('abModalHistorique').show();
        });
    });
})();
</script>
{{-- Modale : bascule groupée vers une offre --}}
<div class="modal fade ab-modal" id="abModalBasculer" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <form method="POST" action="{{ route('superadmin.abonnements.basculer') }}" id="abFormBasculer">
                @csrf
                <input type="hidden" name="filtre" value="{{ $filtre }}">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fa-solid fa-right-left me-1"></i> Basculer vers une offre</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="ab-encart mb-3">
                        Cochez les cabinets et entreprises indépendantes à faire passer sur une offre payante. Chaque compte démarre une
                        nouvelle période à la date choisie et reçoit une notification (et un e-mail si l'envoi est configuré).
                    </div>
                    <div class="ab-bas-outils">
                        <input type="search" id="abBasRecherche" placeholder="Rechercher un cabinet ou une entreprise…" aria-label="Rechercher">
                        <button type="button" class="ab-btn clair petit" data-ab-sel="visibles"><i class="fa-solid fa-check-double"></i> Tout sélectionner</button>
                        <button type="button" class="ab-btn clair petit" data-ab-sel="essai_indetermine"><i class="fa-solid fa-gift"></i> Essais indéterminés</button>
                        <button type="button" class="ab-btn clair petit" data-ab-sel="cabinet"><i class="fa-solid fa-briefcase"></i> Cabinets</button>
                        <button type="button" class="ab-btn clair petit" data-ab-sel="entreprise"><i class="fa-solid fa-building"></i> Entreprises</button>
                        <button type="button" class="ab-btn clair petit" data-ab-sel="aucun"><i class="fa-solid fa-xmark"></i> Tout désélectionner</button>
                        <span class="ab-bas-compte" id="abBasCompte">0 sélectionné(s)</span>
                    </div>
                    <div class="ab-bas-liste" id="abBasListe">
                        @foreach($tousTitulaires as $t)
                            <label class="ab-bas-ligne" data-type="{{ $t['type'] }}" data-etat="{{ $t['etat'] }}" data-texte="{{ mb_strtolower($t['nom'] . ' ' . $t['detail']) }}">
                                <input type="checkbox" name="titulaires[]" value="{{ $t['cle'] }}" @checked(in_array($t['cle'], old('titulaires', []), true))>
                                <span class="ab-badge {{ $t['type'] }}"><i class="fa-solid {{ $t['type'] === 'cabinet' ? 'fa-briefcase' : 'fa-building' }}"></i> {{ $t['type'] === 'cabinet' ? 'Cabinet' : 'Entreprise' }}</span>
                                <span class="n" title="{{ $t['detail'] }}">{{ $t['nom'] }}</span>
                                @unless(in_array($t['etat'], ['essai_indetermine', 'essai', 'aucun'], true))<span class="o">{{ $t['offre'] }}</span>@endunless
                                <span class="ab-badge {{ $t['etat'] }}">{{ $t['libelle_etat'] }}</span>
                            </label>
                        @endforeach
                        <div class="ab-vide" id="abBasVide" style="display:none">Aucun compte ne correspond à la recherche.</div>
                    </div>
                    <div class="ab-bas-grille">
                        <div>
                            <label for="abBasOffreCab">Offre des cabinets</label>
                            <select name="offre_cabinet_id" id="abBasOffreCab" class="form-select no-search">
                                @foreach($offres->where('cible', 'cabinet') as $o)
                                    <option value="{{ $o->id }}" @selected(old('offre_cabinet_id') == $o->id)>{{ $o->nom }} — {{ $fcfa($o->prix_mensuel) }} F/mois · {{ $fcfa($o->prix_annuel) }} F/an</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="abBasOffreEnt">Offre des entreprises indépendantes</label>
                            <select name="offre_entreprise_id" id="abBasOffreEnt" class="form-select no-search">
                                @foreach($offres->where('cible', 'entreprise') as $o)
                                    <option value="{{ $o->id }}" @selected(old('offre_entreprise_id') == $o->id)>{{ $o->nom }} — {{ $fcfa($o->prix_mensuel) }} F/mois · {{ $fcfa($o->prix_annuel) }} F/an</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label>Paiement</label>
                            <div class="d-flex gap-3 pt-1">
                                <label class="ab-option" style="display:flex;gap:6px;align-items:center;font-weight:600;"><input type="radio" name="periodicite" value="mensuel" @checked(old('periodicite', 'mensuel') === 'mensuel')> Mensuel</label>
                                <label class="ab-option" style="display:flex;gap:6px;align-items:center;font-weight:600;"><input type="radio" name="periodicite" value="annuel" @checked(old('periodicite') === 'annuel')> Annuel (12 mois)</label>
                            </div>
                        </div>
                        <div>
                            <label for="abBasDebut">Date de début</label>
                            <input type="date" name="date_debut" id="abBasDebut" class="form-control" required value="{{ old('date_debut', now()->toDateString()) }}">
                        </div>
                        <div style="grid-column: 1 / -1;">
                            <label for="abBasReference">Référence du règlement (facultatif)</label>
                            <input type="text" name="reference" id="abBasReference" class="form-control" maxlength="120" value="{{ old('reference') }}">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ab-btn clair" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="ab-btn bleu" id="abBasValider" disabled><i class="fa-solid fa-right-left"></i> Basculer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    var el = document.getElementById('abModalBasculer');
    if (!el) return;
    var lignes = Array.prototype.slice.call(el.querySelectorAll('.ab-bas-ligne'));
    var recherche = document.getElementById('abBasRecherche');
    var maj = function () {
        var choisis = lignes.filter(function (l) { return l.querySelector('input').checked; });
        var n = choisis.length;
        var cab = choisis.some(function (l) { return l.dataset.type === 'cabinet'; });
        var ent = choisis.some(function (l) { return l.dataset.type === 'entreprise'; });
        document.getElementById('abBasCompte').textContent = n + ' sélectionné(s)';
        document.getElementById('abBasValider').disabled = n === 0;
        document.getElementById('abBasValider').innerHTML = '<i class="fa-solid fa-right-left"></i> Basculer' + (n ? ' ' + n + ' compte(s)' : '');
        document.getElementById('abBasOffreCab').disabled = !cab;
        document.getElementById('abBasOffreEnt').disabled = !ent;
    };
    var filtrer = function () {
        var q = recherche.value.trim().toLowerCase(), vus = 0;
        lignes.forEach(function (l) { var ok = !q || l.dataset.texte.indexOf(q) !== -1; l.style.display = ok ? '' : 'none'; if (ok) vus++; });
        document.getElementById('abBasVide').style.display = vus ? 'none' : '';
    };
    var selection = function (mode) {
        lignes.forEach(function (l) {
            var c = l.querySelector('input');
            if (mode === 'aucun') { c.checked = false; return; }
            if (l.style.display === 'none') return;
            if (mode === 'visibles') c.checked = true;
            else if (mode === 'cabinet' || mode === 'entreprise') { if (l.dataset.type === mode) c.checked = true; }
            else if (l.dataset.etat === mode) c.checked = true;
        });
        maj();
    };
    recherche.addEventListener('input', filtrer);
    el.querySelectorAll('[data-ab-sel]').forEach(function (b) { b.addEventListener('click', function () { selection(b.dataset.abSel); }); });
    lignes.forEach(function (l) { l.querySelector('input').addEventListener('change', maj); });
    document.querySelectorAll('[data-ab-basculer]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            recherche.value = ''; filtrer();
            if (btn.dataset.preselection) { selection('aucun'); selection(btn.dataset.preselection); }
            maj();
            bootstrap.Modal.getOrCreateInstance(el).show();
        });
    });
    maj();
    @if($errors->has('titulaires') || $errors->has('offre_cabinet_id') || $errors->has('offre_entreprise_id') || $errors->has('date_debut'))
        bootstrap.Modal.getOrCreateInstance(el).show();
    @endif
})();
</script>
</body>
</html>
