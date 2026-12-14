<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact">
@include('components.head')
@include('superadmin.abonnements.partials.styles')
@php
    use App\Models\OffreAbonnement;
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $sections = [
        'cabinet' => ['titre' => 'Offres Cabinet', 'icone' => 'fa-briefcase',
            'texte' => 'Souscrites par un cabinet. Les dossiers créés dans le cabinet ne paient pas : le cabinet renouvelle pour tous.'],
        'entreprise' => ['titre' => 'Offres Entreprise indépendante', 'icone' => 'fa-building',
            'texte' => 'Souscrites par une entreprise sans cabinet, pour sa propre comptabilité.'],
    ];
@endphp
<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Offres'])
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
                            <p>Le prix <strong>mensuel</strong> se saisit ; le prix <strong>annuel</strong> en découle toujours (mensuel × 12).
                                Un nouveau tarif s'applique au prochain réabonnement, jamais à une période déjà réglée.</p>
                        </div>
                        @if(Route::has('superadmin.abonnements.index'))
                            <a href="{{ route('superadmin.abonnements.index') }}" class="ab-btn clair"><i class="fa-solid fa-calendar-check"></i> Abonnements et échéances</a>
                        @endif
                    </div>

                    <div class="ab-kpis">
                        <div class="ab-kpi">
                            <div class="lib"><i class="fa-solid fa-briefcase"></i> Cabinets abonnés</div>
                            <div class="val">{{ $resumeAbonnements['cabinets'] ?? 0 }}</div>
                            <div class="sous">{{ $resumeAbonnements['dossiers_couverts'] ?? 0 }} dossier(s) couvert(s) par leur cabinet.</div>
                        </div>
                        <div class="ab-kpi ok">
                            <div class="lib"><i class="fa-solid fa-building"></i> Entreprises indépendantes abonnées</div>
                            <div class="val">{{ $resumeAbonnements['entreprises'] ?? 0 }}</div>
                            <div class="sous">Chacune paie pour sa comptabilité.</div>
                        </div>
                        <div class="ab-kpi">
                            <div class="lib"><i class="fa-solid fa-gem"></i> Offres proposées</div>
                            <div class="val">{{ $offres->flatten()->where('actif', true)->count() }}</div>
                            <div class="sous">{{ $offres->flatten()->where('actif', false)->count() }} offre(s) retirée(s) du catalogue.</div>
                        </div>
                        <div class="ab-kpi alerte">
                            <div class="lib"><i class="fa-solid fa-users"></i> Comptes titulaires</div>
                            <div class="val">{{ $stats['cabinet'] + $stats['entreprise'] }}</div>
                            <div class="sous">{{ $stats['cabinet'] }} multi-dossiers · {{ $stats['entreprise'] }} mono-dossier · {{ $stats['comptas'] }} comptabilités.</div>
                        </div>
                    </div>

                    @if($resumeAbonnements === null)
                        <div class="alert alert-warning" style="border-radius:12px;">Les tables des abonnements ne sont pas encore en place : lancez <code>php artisan migrate</code>.</div>
                    @endif

                    {{-- Catalogue --}}
                    @foreach($sections as $cible => $section)
                        <div class="ab-carte">
                            <div class="ab-carte-tete">
                                <div>
                                    <h2><i class="fa-solid {{ $section['icone'] }} me-1" style="color:#2563eb"></i> {{ $section['titre'] }}</h2>
                                    <p>{{ $section['texte'] }}</p>
                                </div>
                                @if($resumeAbonnements !== null)
                                    <div class="ab-droite">
                                        <button type="button" class="ab-btn bleu petit" data-of-nouvelle="{{ $cible }}"><i class="fa-solid fa-plus"></i> Nouvelle offre</button>
                                    </div>
                                @endif
                            </div>
                            <div class="ab-offres">
                                @forelse($offres->get($cible, collect()) as $offre)
                                    <div class="ab-offre {{ $offre->actif ? '' : 'inactive' }}">
                                        <div class="ab-offre-tete">
                                            <h3>{{ $offre->nom }}</h3>
                                            <span class="niveau">Niveau {{ $offre->niveau }}</span>
                                        </div>
                                        <div class="prix">{{ $fcfa($offre->prix_mensuel) }} F <small>/ mois</small></div>
                                        <div class="annuel">Annuel : <b>{{ $fcfa($offre->prix_annuel) }} F</b> <span class="text-muted">({{ $fcfa($offre->prix_mensuel) }} × 12)</span></div>
                                        <ul>
                                            <li><i class="fa-regular fa-clock"></i> Période mensuelle : {{ $offre->duree_mois }} mois{{ $offre->duree_mois > 1 ? ' (' . $fcfa($offre->montantPour('mensuel')) . ' F)' : '' }}</li>
                                            @if($cible === 'cabinet')
                                                <li><i class="fa-regular fa-folder-open"></i> Dossiers : {{ $offre->max_dossiers ? 'jusqu\'à ' . $offre->max_dossiers : 'illimités' }}</li>
                                            @endif
                                            <li><i class="fa-regular fa-user"></i> Utilisateurs : {{ $offre->max_utilisateurs ? 'jusqu\'à ' . $offre->max_utilisateurs : 'illimités' }}</li>
                                        </ul>
                                        @if($offre->description)<p class="desc">{{ $offre->description }}</p>@endif
                                        <div class="bas">
                                            <span>{{ $abonnes[$offre->id] ?? 0 }} abonné(s){{ $offre->actif ? '' : ' · retirée' }}</span>
                                            <button type="button" class="ab-btn clair petit" data-of-modifier
                                                    data-url="{{ route('superadmin.offres.update', $offre->id) }}"
                                                    data-offre="{{ json_encode($offre->only(['nom', 'cible', 'niveau', 'prix_mensuel', 'duree_mois', 'max_dossiers', 'max_utilisateurs', 'description', 'actif'])) }}">
                                                <i class="fa-solid fa-pen"></i> Modifier
                                            </button>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-muted mb-0" style="font-size:13px;">Aucune offre pour l'instant.</p>
                                @endforelse
                            </div>
                        </div>
                    @endforeach

                    {{-- Type de compte --}}
                    <div class="ab-carte">
                        <div class="ab-carte-tete">
                            <div>
                                <h2><i class="fa-solid fa-user-gear me-1" style="color:#2563eb"></i> Type de compte des titulaires</h2>
                                <p>Multi-dossiers (cabinet : création de sociétés et fusion) ou mono-dossier (entreprise : une seule comptabilité).</p>
                            </div>
                        </div>
                        @include('components.filtre_colonnes', [
                            'corps' => '#corpsPacks',
                            'nom' => 'comptes',
                            'filtres' => [
                                ['cle' => 'compte', 'libelle' => 'Recherche compte', 'type' => 'texte'],
                                ['cle' => 'offre', 'libelle' => 'Type de compte', 'type' => 'liste'],
                                ['cle' => 'role', 'libelle' => 'Rôle', 'type' => 'liste'],
                            ],
                        ])
                        <div class="table-responsive">
                            <table class="ab-table">
                                <thead>
                                <tr>
                                    <th>Compte</th>
                                    <th>Type de compte</th>
                                    <th>Rôle</th>
                                    <th class="num">Comptabilités</th>
                                    <th>Inscription</th>
                                    <th class="actions">Action</th>
                                </tr>
                                </thead>
                                <tbody id="corpsPacks">
                                @forelse($comptes as $compte)
                                    @php $estEntreprise = ($compte->pack ?: 'cabinet') === 'entreprise'; @endphp
                                    <tr data-f-compte="{{ $compte->name }} {{ $compte->last_name }} {{ $compte->email_adresse }}"
                                        data-f-offre="{{ $estEntreprise ? 'Mono-dossier' : 'Multi-dossiers' }}"
                                        data-f-role="{{ $compte->role === 'admin' ? 'Gérant' : ucfirst((string) $compte->role) }}">
                                        <td>
                                            <div class="nom">{{ $compte->name }} {{ $compte->last_name }}</div>
                                            <div class="detail">{{ $compte->email_adresse }}</div>
                                        </td>
                                        <td>
                                            <span class="ab-badge {{ $estEntreprise ? 'entreprise' : 'cabinet' }}">
                                                <i class="fa-solid {{ $estEntreprise ? 'fa-building' : 'fa-briefcase' }}"></i>
                                                {{ $estEntreprise ? 'Mono-dossier' : 'Multi-dossiers' }}
                                            </span>
                                        </td>
                                        <td>{{ $compte->role === 'admin' ? 'Gérant' : ucfirst((string) ($compte->role ?: '—')) }}</td>
                                        <td class="num">{{ $compte->nb_gerees }} <span class="ab-jours">dont {{ $compte->nb_creees }} créée(s)</span></td>
                                        <td>{{ $compte->created_at ? $compte->created_at->format('d/m/Y') : '—' }}</td>
                                        <td class="actions">
                                            <button type="button" class="ab-btn clair petit" data-of-type
                                                    data-url="{{ route('superadmin.packs.update', $compte->id) }}"
                                                    data-nom="{{ $compte->name }} {{ $compte->last_name }}"
                                                    data-pack="{{ $estEntreprise ? 'entreprise' : 'cabinet' }}"
                                                    data-nb="{{ $compte->nb_gerees }}">
                                                Changer
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="ab-vide">Aucun compte ne correspond à ces filtres.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="ab-pied">
                            <span>@if($comptes->total()){{ $comptes->firstItem() }}–{{ $comptes->lastItem() }} sur <b>{{ $comptes->total() }}</b> compte(s)@else Aucun compte @endif</span>
                            {{ $comptes->links() }}
                        </div>
                    </div>
                </div>
                @include('components.footer')
            </div>
        </div>
    </div>
</div>

{{-- Modale : offre (création / modification) --}}
<div class="modal fade ab-modal" id="ofModalOffre" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form method="POST" id="ofFormOffre" action="{{ route('superadmin.offres.store') }}">
                @csrf
                <input type="hidden" name="_method" id="ofMethode" value="POST">
                <div class="modal-header">
                    <h5 class="modal-title" id="ofTitre">Nouvelle offre</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="ofNom">Nom de l'offre</label>
                            <input type="text" name="nom" id="ofNom" class="form-control" maxlength="120" required>
                        </div>
                        <div class="col-md-4">
                            <label for="ofCible">Souscrite par</label>
                            <select name="cible" id="ofCible" class="form-select no-search">
                                @foreach(OffreAbonnement::CIBLES as $cle => $libelle)
                                    <option value="{{ $cle }}">{{ $libelle }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="ofPrix">Prix mensuel (F CFA)</label>
                            <input type="number" name="prix_mensuel" id="ofPrix" class="form-control" min="0" step="1" required>
                        </div>
                        <div class="col-md-4">
                            <label for="ofDuree">Période mensuelle (mois)</label>
                            <input type="number" name="duree_mois" id="ofDuree" class="form-control" min="1" max="12" value="1" required>
                        </div>
                        <div class="col-md-4">
                            <label>Prix annuel (calculé)</label>
                            <div class="ab-encart" id="ofAnnuel" style="padding:8px 12px;font-weight:800;">—</div>
                        </div>
                        <div class="col-md-4" id="ofBlocDossiers">
                            <label for="ofDossiers">Dossiers max (vide : illimité)</label>
                            <input type="number" name="max_dossiers" id="ofDossiers" class="form-control" min="1">
                        </div>
                        <div class="col-md-4">
                            <label for="ofUtilisateurs">Utilisateurs max (vide : illimité)</label>
                            <input type="number" name="max_utilisateurs" id="ofUtilisateurs" class="form-control" min="1">
                        </div>
                        <div class="col-md-4">
                            <label for="ofNiveau">Niveau (ordre d'affichage)</label>
                            <input type="number" name="niveau" id="ofNiveau" class="form-control" min="1" max="99" value="1">
                        </div>
                        <div class="col-12">
                            <label for="ofDescription">Description</label>
                            <textarea name="description" id="ofDescription" class="form-control" rows="2" maxlength="500"></textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="actif" value="1" id="ofActif" checked>
                                <label class="form-check-label" for="ofActif" style="text-transform:none;letter-spacing:0;font-size:13px;">Proposée à la souscription (décochée : l'offre est retirée, les abonnés la gardent)</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ab-btn clair" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="ab-btn bleu" id="ofValider">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modale : type de compte --}}
<div class="modal fade ab-modal" id="ofModalType" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" id="ofFormType">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="ofTypeTitre">Type de compte</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-3" style="font-size:13px;" id="ofTypeTexte"></p>
                    <label for="ofTypePack">Nouveau type</label>
                    <select name="pack" id="ofTypePack" class="form-select no-search mb-3">
                        <option value="cabinet">Multi-dossiers (Pack Cabinet) : création de sociétés et fusion</option>
                        <option value="entreprise">Mono-dossier (Pack Entreprise) : une seule comptabilité</option>
                    </select>
                    <div class="ab-encart" style="font-size:12.5px;">
                        Le titulaire reste gérant de ses comptabilités et garde toutes ses habilitations métier.
                        Le retour au mono-dossier est refusé s'il gère plusieurs comptabilités.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="ab-btn clair" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="ab-btn bleu">Appliquer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    var modal = function (id) { return bootstrap.Modal.getOrCreateInstance(document.getElementById(id)); };
    var fmt = function (v) { return Math.round(v).toLocaleString('fr-FR').replace(/ | /g, ' ') + ' F'; };
    var $ = function (id) { return document.getElementById(id); };

    function majAnnuel() {
        var m = parseFloat($('ofPrix').value || 0);
        $('ofAnnuel').textContent = fmt(m * 12) + ' / an';
        $('ofBlocDossiers').style.display = $('ofCible').value === 'cabinet' ? '' : 'none';
    }
    ['ofPrix', 'ofCible'].forEach(function (id) { $(id).addEventListener('input', majAnnuel); $(id).addEventListener('change', majAnnuel); });

    function remplir(o, cible) {
        $('ofNom').value = o.nom || '';
        $('ofCible').value = o.cible || cible;
        $('ofPrix').value = o.prix_mensuel != null ? Math.round(o.prix_mensuel) : '';
        $('ofDuree').value = o.duree_mois || 1;
        $('ofDossiers').value = o.max_dossiers || '';
        $('ofUtilisateurs').value = o.max_utilisateurs || '';
        $('ofNiveau').value = o.niveau || 1;
        $('ofDescription').value = o.description || '';
        $('ofActif').checked = o.actif === undefined ? true : !!o.actif;
        majAnnuel();
    }

    document.querySelectorAll('[data-of-nouvelle]').forEach(function (b) {
        b.addEventListener('click', function () {
            $('ofFormOffre').action = @json(route('superadmin.offres.store'));
            $('ofMethode').value = 'POST';
            $('ofCible').disabled = false;
            $('ofTitre').textContent = 'Nouvelle offre';
            remplir({}, b.dataset.ofNouvelle);
            modal('ofModalOffre').show();
        });
    });
    document.querySelectorAll('[data-of-modifier]').forEach(function (b) {
        b.addEventListener('click', function () {
            var o = JSON.parse(b.dataset.offre);
            $('ofFormOffre').action = b.dataset.url;
            $('ofMethode').value = 'PUT';
            $('ofTitre').textContent = 'Modifier l\'offre « ' + o.nom + ' »';
            remplir(o, o.cible);
            $('ofCible').disabled = true; // la cible d'une offre ne change pas
            modal('ofModalOffre').show();
        });
    });
    document.querySelectorAll('[data-of-type]').forEach(function (b) {
        b.addEventListener('click', function () {
            $('ofFormType').action = b.dataset.url;
            $('ofTypeTitre').textContent = b.dataset.nom;
            $('ofTypeTexte').textContent = 'Type actuel : ' + (b.dataset.pack === 'entreprise' ? 'mono-dossier' : 'multi-dossiers') + ', ' + b.dataset.nb + ' comptabilité(s) gérée(s).';
            $('ofTypePack').value = b.dataset.pack === 'entreprise' ? 'cabinet' : 'entreprise';
            modal('ofModalType').show();
        });
    });
    majAnnuel();
})();
</script>
</body>
</html>
