@extends('superadmin.gouvernance.layout')

@push('styles')
<style>
    .ent-filiale td:first-child { padding-left:38px; }
    .ent-filiale .ent-ico { width:28px; height:28px; font-size:12px; }
    .ent-ico { width:34px; height:34px; border-radius:10px; background:#eff6ff; color:#2563eb; display:inline-grid; place-items:center; flex:none; }
    .ent-membres { display:flex; }
    .ent-membres .gv-avatar { width:26px; height:26px; font-size:10px; border:2px solid #fff; margin-left:-6px; }
    .ent-membres .gv-avatar:first-child { margin-left:0; }
    .ent-plus { font-size:11px; color:#64748b; font-weight:700; margin-left:6px; align-self:center; }
    .ent-periode { font-variant-numeric:tabular-nums; }
</style>
@endpush

@section('gv-contenu')
@php
    $exercicesParEntreprise = $exercices->groupBy('company_id');
    $racines = $entreprises->whereNull('parent_company_id');
    $filiales = $entreprises->whereNotNull('parent_company_id')->groupBy('parent_company_id');
    $orphelines = $entreprises->whereNotNull('parent_company_id')->filter(fn ($e) => !$entreprises->contains('id', $e->parent_company_id));
    $donneesEntreprise = function ($e) use ($personnes) {
        $a = $e->admin_user;
        return [
            'id' => $e->id, 'company_name' => $e->company_name, 'juridique_form' => $e->juridique_form, 'activity' => $e->activity,
            'social_capital' => $e->social_capital, 'adresse' => $e->adresse, 'code_postal' => $e->code_postal, 'city' => $e->city,
            'country' => $e->country, 'phone_number' => $e->phone_number, 'email_adresse' => $e->email_adresse,
            'identification_TVA' => $e->identification_TVA, 'ncc' => $e->ncc, 'rccm' => $e->rccm, 'regime' => $e->regime,
            'parent_company_id' => $e->parent_company_id, 'is_active' => (bool) $e->is_active,
            'admin' => $a ? ['name' => $a->name, 'last_name' => $a->last_name, 'email_adresse' => $a->email_adresse] : null,
            'action' => route('superadmin.companies.update', $e->id),
        ];
    };
    $statut = function ($e) {
        if ($e->is_blocked) return ['Suspendue', 'gv-b-orange'];
        return $e->is_active ? ['Active', 'gv-b-vert'] : ['Désactivée', 'gv-b-gris'];
    };
@endphp

<div class="gv-bar">
    <p>Les entreprises de la plateforme et leurs exercices comptables. Modifiez dans la fenêtre, supprimez en voyant d'abord tout ce que la suppression emporte.</p>
    <div class="gv-actions">
        @if(Route::has('superadmin.creation.entreprise'))
            <a href="{{ route('superadmin.creation.entreprise') }}" class="gv-btn gv-btn-primaire"><i class="fa-solid fa-plus"></i> Nouvelle entreprise</a>
        @endif
        <button type="button" class="gv-btn gv-btn-clair" onclick="ouvrirExercice(null)"><i class="fa-solid fa-calendar-plus"></i> Nouvel exercice</button>
    </div>
</div>

<div class="gv-kpis">
    <div class="gv-kpi"><i class="fa-solid fa-building"></i><div><b>{{ $kpi['entreprises'] }}</b><small>Entreprises</small></div></div>
    <div class="gv-kpi vert"><i class="fa-solid fa-circle-check"></i><div><b>{{ $kpi['actives'] }}</b><small>Actives</small></div></div>
    <div class="gv-kpi violet"><i class="fa-solid fa-calendar-days"></i><div><b>{{ $kpi['exercices'] }}</b><small>Exercices comptables</small></div></div>
    <div class="gv-kpi orange"><i class="fa-solid fa-lock-open"></i><div><b>{{ $kpi['ouverts'] }}</b><small>Exercices ouverts</small></div></div>
    <div class="gv-kpi rouge"><i class="fa-solid fa-trash-can"></i><div><b>{{ $kpi['corbeille'] }}</b><small>En corbeille</small></div></div>
</div>

<div class="gv-onglets" role="tablist">
    <a href="{{ route('superadmin.entreprises.index') }}" class="{{ $onglet === 'entreprises' ? 'on' : '' }}" data-onglet="entreprises"><i class="fa-solid fa-building"></i> Entreprises <span class="compte">{{ $kpi['entreprises'] }}</span></a>
    <a href="{{ route('superadmin.entreprises.index', ['onglet' => 'exercices']) }}" class="{{ $onglet === 'exercices' ? 'on' : '' }}" data-onglet="exercices"><i class="fa-solid fa-calendar-days"></i> Exercices comptables <span class="compte">{{ $kpi['exercices'] }}</span></a>
</div>

{{-- ============ Onglet Entreprises ============ --}}
<div class="gv-card" id="panneau-entreprises" @if($onglet !== 'entreprises') hidden @endif>
    <div class="gv-card-tete">
        <div class="gv-filtres">
            <input type="search" class="gv-input gv-recherche" id="entRecherche" placeholder="Rechercher une entreprise, un administrateur…" autocomplete="off">
            <select class="gv-select" id="entStatut">
                <option value="">Tous les statuts</option>
                <option value="Active">Actives</option>
                <option value="Désactivée">Désactivées</option>
                <option value="Suspendue">Suspendues</option>
            </select>
            <select class="gv-select" id="entForme">
                <option value="">Toutes les formes</option>
                @foreach($entreprises->pluck('juridique_form')->filter()->unique()->sort() as $f)
                    <option>{{ $f }}</option>
                @endforeach
            </select>
        </div>
        <small id="entCompte">{{ $entreprises->count() }} entreprise(s)</small>
    </div>
    <div class="gv-table-zone">
        <table class="gv-table" id="entTable">
            <thead><tr>
                <th>Entreprise</th><th>Administrateur</th><th>Membres</th><th class="centre">Exercices</th><th class="centre">Écritures</th><th>Statut</th><th class="droite">Actions</th>
            </tr></thead>
            <tbody>
            @forelse($racines->merge($orphelines) as $e)
                @foreach(collect([$e])->merge($filiales[$e->id] ?? collect()) as $ligne)
                    @php [$lib, $cls] = $statut($ligne); $membres = $personnes[$ligne->id] ?? collect(); $admin = $ligne->admin_user; @endphp
                    <tr class="{{ $ligne->parent_company_id ? 'ent-filiale' : '' }}"
                        data-texte="{{ mb_strtolower($ligne->company_name . ' ' . optional($admin)->email_adresse . ' ' . optional($admin)->name . ' ' . optional($admin)->last_name . ' ' . $membres->pluck('email_adresse')->implode(' ')) }}"
                        data-statut="{{ $lib }}" data-forme="{{ $ligne->juridique_form }}">
                        <td>
                            <div class="gv-personne">
                                <span class="ent-ico"><i class="fa-solid {{ $ligne->parent_company_id ? 'fa-code-branch' : 'fa-building' }}"></i></span>
                                <div>
                                    <div class="gv-nom">{{ $ligne->company_name }}</div>
                                    <div class="gv-sous">{{ $ligne->juridique_form }}{{ $ligne->activity ? ' · ' . $ligne->activity : '' }}{{ $ligne->parent_company_id ? ' · filiale de ' . optional($ligne->parent)->company_name : '' }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            @if($admin)
                                <div class="gv-nom" style="font-weight:600">{{ trim($admin->name . ' ' . $admin->last_name) }}</div>
                                <div class="gv-sous">{{ $admin->email_adresse }}</div>
                            @else
                                <span class="gv-sous">Aucun administrateur</span>
                            @endif
                        </td>
                        <td>
                            <div class="ent-membres" title="{{ $membres->map(fn ($p) => trim($p->name . ' ' . $p->last_name) . ' — ' . $p->email_adresse)->implode("\n") }}">
                                @foreach($membres->take(4) as $p)
                                    <span class="gv-avatar">{{ $p->initiales }}</span>
                                @endforeach
                                <span class="ent-plus">{{ $membres->count() }}</span>
                            </div>
                        </td>
                        <td class="centre">{{ $nbExercices[$ligne->id] ?? 0 }}</td>
                        <td class="centre">{{ number_format($nbEcritures[$ligne->id] ?? 0, 0, ',', ' ') }}</td>
                        <td><span class="gv-badge {{ $cls }}">{{ $lib }}</span></td>
                        <td>
                            <div class="gv-cellule-actions">
                                <button type="button" class="gv-ico {{ $ligne->is_active ? 'orange' : 'vert' }}" title="{{ $ligne->is_active ? 'Désactiver' : 'Activer' }}"
                                        onclick="basculer({{ json_encode(['nom' => $ligne->company_name, 'actif' => (bool) $ligne->is_active, 'action' => route('toggle', $ligne->id), 'membres' => $membres->count()]) }})">
                                    <i class="fa-solid {{ $ligne->is_active ? 'fa-power-off' : 'fa-play' }}"></i>
                                </button>
                                <button type="button" class="gv-ico" title="Modifier" onclick='ouvrirEntreprise(@json($donneesEntreprise($ligne)))'><i class="fa-solid fa-pen"></i></button>
                                <button type="button" class="gv-ico rouge" title="Supprimer"
                                        onclick="GV.supprimer('{{ route('superadmin.companies.apercu_suppression', $ligne->id) }}', '{{ route('superadmin.companies.destroy', $ligne->id) }}', 'Mettre en corbeille')">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            @empty
                <tr><td colspan="7"><div class="gv-vide"><i class="fa-solid fa-building"></i>Aucune entreprise pour l'instant.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ============ Onglet Exercices comptables ============ --}}
<div class="gv-card" id="panneau-exercices" @if($onglet !== 'exercices') hidden @endif>
    <div class="gv-card-tete">
        <div class="gv-filtres">
            <input type="search" class="gv-input gv-recherche" id="exRecherche" placeholder="Rechercher un exercice, une entreprise…" autocomplete="off">
            <select class="gv-select" id="exEntreprise">
                <option value="">Toutes les entreprises</option>
                @foreach($entreprises as $e)<option value="{{ $e->id }}">{{ $e->company_name }}</option>@endforeach
            </select>
            <select class="gv-select" id="exEtat">
                <option value="">Ouverts et clôturés</option>
                <option value="ouvert">Ouverts</option>
                <option value="cloture">Clôturés</option>
            </select>
        </div>
        <small id="exCompte">{{ $exercices->count() }} exercice(s)</small>
    </div>
    <div class="gv-table-zone">
        <table class="gv-table" id="exTable">
            <thead><tr><th>Exercice</th><th>Entreprise</th><th>Période</th><th>Responsable</th><th class="centre">Écritures</th><th>État</th><th class="droite">Actions</th></tr></thead>
            <tbody>
            @forelse($exercices as $x)
                @php
                    $donnees = ['id' => $x->id, 'company_id' => $x->company_id, 'user_id' => $x->user_id, 'intitule' => $x->intitule,
                        'date_debut' => optional($x->date_debut)->format('Y-m-d'), 'date_fin' => optional($x->date_fin)->format('Y-m-d'),
                        'cloturer' => (bool) $x->cloturer, 'action' => route('superadmin.accounting.update', $x->id)];
                @endphp
                <tr data-texte="{{ mb_strtolower($x->intitule . ' ' . optional($x->company)->company_name) }}" data-entreprise="{{ $x->company_id }}" data-etat="{{ $x->cloturer ? 'cloture' : 'ouvert' }}">
                    <td><div class="gv-nom">{{ $x->intitule ?: 'Exercice ' . optional($x->date_debut)->format('Y') }}</div></td>
                    <td>{{ optional($x->company)->company_name ?? '—' }}</td>
                    <td class="ent-periode">{{ optional($x->date_debut)->format('d/m/Y') }} → {{ optional($x->date_fin)->format('d/m/Y') }}</td>
                    <td>@if($x->user)<span>{{ trim($x->user->name . ' ' . $x->user->last_name) }}</span>@else<span class="gv-sous">—</span>@endif</td>
                    <td class="centre">{{ number_format($ecrituresParExercice[$x->id] ?? 0, 0, ',', ' ') }}</td>
                    <td>@if($x->cloturer)<span class="gv-badge gv-b-gris">Clôturé</span>@else<span class="gv-badge gv-b-vert">Ouvert</span>@endif</td>
                    <td>
                        <div class="gv-cellule-actions">
                            <button type="button" class="gv-ico" title="Modifier" data-exercice="{{ $x->id }}" onclick='ouvrirExercice(@json($donnees))'><i class="fa-solid fa-pen"></i></button>
                            <button type="button" class="gv-ico rouge" title="Supprimer"
                                    onclick="GV.supprimer('{{ route('superadmin.accounting.apercu_suppression', $x->id) }}', '{{ route('superadmin.accounting.destroy', $x->id) }}', 'Supprimer l\'exercice')">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="gv-vide"><i class="fa-solid fa-calendar-xmark"></i>Aucun exercice comptable.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ============ Fenêtre : modifier une entreprise ============ --}}
<div class="gv-modal" id="modalEntreprise" aria-modal="true" role="dialog">
    <form class="gv-modal-boite" method="POST" data-gv-ajax autocomplete="off" id="formEntreprise">
        @csrf
        <input type="hidden" name="_method" value="PUT">
        <div class="gv-modal-tete">
            <div><h4 id="modalEntrepriseTitre">Modifier l'entreprise</h4><small>Identité, coordonnées, fiscalité et administrateur.</small></div>
            <button type="button" class="gv-fermer" data-gv-fermer aria-label="Fermer">&times;</button>
        </div>
        <div class="gv-modal-corps">
            <div class="gv-erreurs-globales"></div>
            <div class="gv-section-titre"><i class="fa-solid fa-building"></i> Identité</div>
            <div class="gv-grille-3 mb-4">
                <div class="gv-champ gv-plein"><label class="gv-label">Raison sociale *</label><input class="gv-input" name="company_name" autocomplete="off"></div>
                <div class="gv-champ"><label class="gv-label">Forme juridique *</label>
                    <select class="gv-select" name="juridique_form">@foreach($formes as $f)<option>{{ $f }}</option>@endforeach</select></div>
                <div class="gv-champ"><label class="gv-label">Activité *</label><input class="gv-input" name="activity" autocomplete="off"></div>
                <div class="gv-champ"><label class="gv-label">Capital social (FCFA)</label><input class="gv-input" name="social_capital" inputmode="decimal" autocomplete="off"></div>
                <div class="gv-champ"><label class="gv-label">Société mère</label>
                    <select class="gv-select" name="parent_company_id"><option value="">Aucune (entreprise indépendante)</option>
                        @foreach($entreprises->whereNull('parent_company_id') as $e)<option value="{{ $e->id }}">{{ $e->company_name }}</option>@endforeach</select></div>
                <div class="gv-champ" style="align-self:end"><label class="d-flex align-items-center gap-2" style="font-size:13.5px;font-weight:600;cursor:pointer"><input type="checkbox" name="is_active" value="1"> Entreprise active</label></div>
            </div>
            <div class="gv-section-titre"><i class="fa-solid fa-location-dot"></i> Coordonnées</div>
            <div class="gv-grille-3 mb-4">
                <div class="gv-champ gv-plein"><label class="gv-label">Adresse</label><input class="gv-input" name="adresse" autocomplete="off"></div>
                <div class="gv-champ"><label class="gv-label">Ville</label><input class="gv-input" name="city" autocomplete="off"></div>
                <div class="gv-champ"><label class="gv-label">Code postal</label><input class="gv-input" name="code_postal" autocomplete="off"></div>
                <div class="gv-champ"><label class="gv-label">Pays</label><input class="gv-input" name="country" autocomplete="off"></div>
                <div class="gv-champ"><label class="gv-label">Téléphone</label><input class="gv-input" name="phone_number" autocomplete="off"></div>
                <div class="gv-champ"><label class="gv-label">Email de l'entreprise</label><input class="gv-input" name="email_adresse" autocomplete="off"></div>
            </div>
            <div class="gv-section-titre"><i class="fa-solid fa-landmark"></i> Fiscalité</div>
            <div class="gv-grille-3 mb-4">
                <div class="gv-champ"><label class="gv-label">NCC</label><input class="gv-input" name="ncc" autocomplete="off"></div>
                <div class="gv-champ"><label class="gv-label">RCCM</label><input class="gv-input" name="rccm" autocomplete="off"></div>
                <div class="gv-champ"><label class="gv-label">Régime d'imposition</label>
                    <select class="gv-select" name="regime"><option value="">Non renseigné</option>@foreach($regimes as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                <div class="gv-champ"><label class="gv-label">Identification TVA</label><input class="gv-input" name="identification_TVA" autocomplete="off"></div>
            </div>
            <div id="blocAdmin">
                <div class="gv-section-titre"><i class="fa-solid fa-user-tie"></i> Administrateur</div>
                <div class="gv-grille-3">
                    <div class="gv-champ"><label class="gv-label">Prénom *</label><input class="gv-input" name="admin_name" autocomplete="off"></div>
                    <div class="gv-champ"><label class="gv-label">Nom</label><input class="gv-input" name="admin_last_name" autocomplete="off"></div>
                    <div class="gv-champ"><label class="gv-label">Email de connexion *</label><input class="gv-input" name="admin_email_adresse" autocomplete="off"></div>
                    <div class="gv-champ"><label class="gv-label">Nouveau mot de passe</label><input class="gv-input" type="password" name="admin_password" autocomplete="new-password" placeholder="Laisser vide pour ne pas changer"></div>
                    <div class="gv-champ"><label class="gv-label">Confirmer le mot de passe</label><input class="gv-input" type="password" name="admin_password_confirmation" autocomplete="new-password"></div>
                </div>
            </div>
            <div id="sansAdmin" class="gv-alerte info" hidden><i class="fa-solid fa-circle-info mt-1"></i><div>Cette entreprise n'a pas d'administrateur. Donnez-lui-en un depuis « Nouvel utilisateur » ou « Affectations ».</div></div>
        </div>
        <div class="gv-modal-pied">
            <button type="button" class="gv-btn gv-btn-clair" data-gv-fermer>Annuler</button>
            <button type="submit" class="gv-btn gv-btn-primaire"><i class="fa-solid fa-floppy-disk"></i> Enregistrer</button>
        </div>
    </form>
</div>

{{-- ============ Fenêtre : exercice comptable ============ --}}
<div class="gv-modal" id="modalExercice" aria-modal="true" role="dialog">
    <form class="gv-modal-boite moyen" method="POST" data-gv-ajax autocomplete="off" id="formExercice">
        @csrf
        <input type="hidden" name="_method" value="PUT" id="exMethode">
        <div class="gv-modal-tete">
            <div><h4 id="modalExerciceTitre">Modifier l'exercice</h4><small>Période, entreprise et responsable de l'exercice comptable.</small></div>
            <button type="button" class="gv-fermer" data-gv-fermer aria-label="Fermer">&times;</button>
        </div>
        <div class="gv-modal-corps">
            <div class="gv-erreurs-globales"></div>
            <div class="gv-grille">
                <div class="gv-champ gv-plein"><label class="gv-label">Entreprise *</label>
                    <select class="gv-select" name="company_id"><option value="">Choisir…</option>@foreach($entreprises as $e)<option value="{{ $e->id }}">{{ $e->company_name }}</option>@endforeach</select></div>
                <div class="gv-champ gv-plein"><label class="gv-label">Intitulé *</label><input class="gv-input" name="intitule" autocomplete="off" placeholder="Exercice 2027"></div>
                <div class="gv-champ"><label class="gv-label">Début *</label><input class="gv-input" type="date" name="date_debut" autocomplete="off"></div>
                <div class="gv-champ"><label class="gv-label">Fin *</label><input class="gv-input" type="date" name="date_fin" autocomplete="off"></div>
                <div class="gv-champ gv-plein"><label class="gv-label">Responsable</label>
                    <select class="gv-select" name="user_id"><option value="">L'administrateur de l'entreprise</option>@foreach($utilisateurs as $u)<option value="{{ $u->id }}">{{ trim($u->name . ' ' . $u->last_name) }} — {{ $u->email_adresse }}</option>@endforeach</select></div>
                <div class="gv-champ gv-plein" id="exClotureBloc"><label class="d-flex align-items-center gap-2" style="font-size:13.5px;font-weight:600;cursor:pointer"><input type="checkbox" name="cloturer" value="1"> Exercice clôturé</label>
                    <span class="gv-aide">Un exercice clôturé n'accepte plus de saisie.</span></div>
            </div>
        </div>
        <div class="gv-modal-pied">
            <button type="button" class="gv-btn gv-btn-clair" data-gv-fermer>Annuler</button>
            <button type="submit" class="gv-btn gv-btn-primaire"><i class="fa-solid fa-floppy-disk"></i> <span id="exBouton">Enregistrer</span></button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(function () {
    // Onglets sans rechargement (l'URL suit, pour le retour arrière).
    document.querySelectorAll('.gv-onglets [data-onglet]').forEach(a => a.addEventListener('click', (e) => {
        e.preventDefault();
        const o = a.dataset.onglet;
        document.querySelectorAll('.gv-onglets [data-onglet]').forEach(x => x.classList.toggle('on', x === a));
        document.getElementById('panneau-entreprises').hidden = o !== 'entreprises';
        document.getElementById('panneau-exercices').hidden = o !== 'exercices';
        history.replaceState(null, '', a.href);
    }));

    function filtrer(table, compteur, libelle, tests) {
        let n = 0;
        document.querySelectorAll(`#${table} tbody tr[data-texte]`).forEach(tr => {
            const ok = tests.every(t => t(tr)); tr.hidden = !ok; if (ok) n++;
        });
        document.getElementById(compteur).textContent = n + ' ' + libelle;
    }
    const entF = () => {
        const q = document.getElementById('entRecherche').value.trim().toLowerCase(), s = document.getElementById('entStatut').value, f = document.getElementById('entForme').value;
        filtrer('entTable', 'entCompte', 'entreprise(s)', [tr => !q || tr.dataset.texte.includes(q), tr => !s || tr.dataset.statut === s, tr => !f || tr.dataset.forme === f]);
    };
    ['entRecherche', 'entStatut', 'entForme'].forEach(id => document.getElementById(id).addEventListener('input', entF));
    const exF = () => {
        const q = document.getElementById('exRecherche').value.trim().toLowerCase(), c = document.getElementById('exEntreprise').value, s = document.getElementById('exEtat').value;
        filtrer('exTable', 'exCompte', 'exercice(s)', [tr => !q || tr.dataset.texte.includes(q), tr => !c || tr.dataset.entreprise === c, tr => !s || tr.dataset.etat === s]);
    };
    ['exRecherche', 'exEntreprise', 'exEtat'].forEach(id => document.getElementById(id).addEventListener('input', exF));

    const remplir = (form, donnees) => {
        for (const [k, v] of Object.entries(donnees)) {
            const el = form.elements[k]; if (!el || el.type === 'hidden') continue;
            if (el.type === 'checkbox') el.checked = !!v; else el.value = v ?? '';
        }
    };

    window.ouvrirEntreprise = function (d) {
        const f = document.getElementById('formEntreprise');
        f.reset(); f.querySelectorAll('.gv-erreur').forEach(n => n.remove());
        f.action = d.action;
        document.getElementById('modalEntrepriseTitre').textContent = 'Modifier « ' + d.company_name + ' »';
        remplir(f, d);
        [...f.elements.parent_company_id.options].forEach(o => o.disabled = o.value === String(d.id));
        document.getElementById('blocAdmin').hidden = !d.admin;
        document.getElementById('sansAdmin').hidden = !!d.admin;
        if (d.admin) { f.elements.admin_name.value = d.admin.name || ''; f.elements.admin_last_name.value = d.admin.last_name || ''; f.elements.admin_email_adresse.value = d.admin.email_adresse || ''; }
        GV.ouvrir('modalEntreprise');
    };

    window.ouvrirExercice = function (d) {
        const f = document.getElementById('formExercice');
        f.reset(); f.querySelectorAll('.gv-erreur').forEach(n => n.remove());
        const nouveau = !d;
        f.action = nouveau ? @json(route('superadmin.accounting.store')) : d.action;
        document.getElementById('exMethode').value = nouveau ? 'POST' : 'PUT';
        document.getElementById('modalExerciceTitre').textContent = nouveau ? 'Nouvel exercice comptable' : 'Modifier « ' + (d.intitule || 'l\'exercice') + ' »';
        document.getElementById('exBouton').textContent = nouveau ? 'Créer l\'exercice' : 'Enregistrer';
        document.getElementById('exClotureBloc').hidden = nouveau;
        if (!nouveau) remplir(f, d);
        GV.ouvrir('modalExercice');
    };

    window.basculer = function (d) {
        GV.confirmer({
            titre: (d.actif ? 'Désactiver « ' : 'Activer « ') + d.nom + ' »',
            texte: d.actif ? 'Personne ne pourra plus travailler dans cette entreprise tant qu\'elle reste désactivée.' : 'L\'entreprise et ses comptes redeviennent utilisables.',
            etapes: d.actif ? [
                { niveau: 'attention', texte: 'L\'entreprise et ses filiales sont désactivées.' },
                { niveau: 'attention', texte: 'Les comptes utilisateur rattachés à l\'entreprise sont désactivés : ils ne peuvent plus se connecter.' },
                { texte: 'Rien n\'est supprimé : réactivez à tout moment.' },
            ] : [
                { texte: 'L\'entreprise et ses filiales sont réactivées.' },
                { texte: 'Les comptes utilisateur rattachés à l\'entreprise sont réactivés.' },
            ],
            action: d.action, methode: 'PUT', couleur: d.actif ? 'orange' : 'bleu', icone: d.actif ? 'fa-power-off' : 'fa-play',
            bouton: d.actif ? 'Désactiver' : 'Activer',
        });
    };

    // Ouverture directe (anciennes URL de modification).
    const aOuvrir = @json($aOuvrir);
    const donneesEntreprises = {!! json_encode($entreprises->mapWithKeys(fn ($e) => [$e->id => $donneesEntreprise($e)]), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
    if (aOuvrir.entreprise && donneesEntreprises[aOuvrir.entreprise]) ouvrirEntreprise(donneesEntreprises[aOuvrir.entreprise]);
    if (aOuvrir.exercice) { document.querySelector(`#exTable [data-exercice="${aOuvrir.exercice}"]`)?.click(); }
    if (aOuvrir.nouvelExercice) ouvrirExercice(null);
})();
</script>
@endpush
