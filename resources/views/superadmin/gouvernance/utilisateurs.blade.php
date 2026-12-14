@extends('superadmin.gouvernance.layout')

@push('gv-styles')
<style>
    .usr-dossiers { display:flex; flex-wrap:wrap; gap:4px; max-width:300px; }
    .usr-dossiers span { background:#f1f5f9; border-radius:6px; padding:2px 7px; font-size:11.5px; font-weight:600; color:#334155; }
    .usr-types { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; }
    @media (max-width:900px) { .usr-types { grid-template-columns:minmax(0,1fr); } }
    .usr-type { border:1.5px solid #dbe3ee; border-radius:12px; padding:10px 12px; cursor:pointer; display:flex; gap:10px; align-items:flex-start; margin:0; }
    .usr-type input { margin-top:3px; accent-color:#1e40af; }
    .usr-type b { display:block; font-size:13.5px; }
    .usr-type small { color:#64748b; font-size:12px; }
    .usr-type:has(input:checked) { border-color:#2563eb; background:#eff6ff; }
    .usr-pagination nav { display:flex; justify-content:flex-end; }
    .usr-pagination { padding:12px 18px; border-top:1px solid #e5eaf2; }
</style>
@endpush

@section('contenu')
<div class="gv-bar">
    <p>Tous les comptes de la plateforme. Modifiez l'identité, l'accès et les habilitations dans la fenêtre ; la suppression annonce d'abord tout ce qu'elle emporte.</p>
    <div class="gv-actions">
        @if(Route::has('superadmin.creation.utilisateur'))
            <a href="{{ route('superadmin.creation.utilisateur') }}" class="gv-btn gv-btn-primaire"><i class="fa-solid fa-user-plus"></i> Nouvel utilisateur</a>
        @endif
    </div>
</div>

<div class="gv-kpis">
    <div class="gv-kpi"><i class="fa-solid fa-users"></i><div><b>{{ $kpi['total'] }}</b><small>Comptes</small></div></div>
    <div class="gv-kpi violet"><i class="fa-solid fa-user-tie"></i><div><b>{{ $kpi['admins'] }}</b><small>Administrateurs</small></div></div>
    <div class="gv-kpi"><i class="fa-solid fa-user-check"></i><div><b>{{ $kpi['collaborateurs'] }}</b><small>Collaborateurs</small></div></div>
    <div class="gv-kpi vert"><i class="fa-solid fa-circle-check"></i><div><b>{{ $kpi['actifs'] }}</b><small>Actifs</small></div></div>
    <div class="gv-kpi orange"><i class="fa-solid fa-user-lock"></i><div><b>{{ $kpi['suspendus'] }}</b><small>Suspendus</small></div></div>
</div>

<div class="gv-card">
    <div class="gv-card-tete">
        <form method="GET" class="gv-filtres" autocomplete="off">
            <input type="search" name="search" value="{{ request('search') }}" class="gv-input gv-recherche" placeholder="Nom, prénom, email…" autocomplete="off">
            <select name="role" class="gv-select" onchange="this.form.submit()">
                <option value="">Tous les rôles</option>
                <option value="super_admin" @selected(request('role') === 'super_admin')>Super administrateurs</option>
                <option value="admin" @selected(request('role') === 'admin')>Administrateurs</option>
                <option value="aucun" @selected(request('role') === 'aucun')>Sans rôle (collaborateurs)</option>
            </select>
            <select name="company_id" class="gv-select" onchange="this.form.submit()">
                <option value="">Toutes les entreprises</option>
                @foreach($companies as $c)<option value="{{ $c->id }}" @selected((int) request('company_id') === $c->id)>{{ $c->company_name }}</option>@endforeach
            </select>
            <select name="statut" class="gv-select" onchange="this.form.submit()">
                <option value="">Tous les statuts</option>
                <option value="actif" @selected(request('statut') === 'actif')>Actifs</option>
                <option value="desactive" @selected(request('statut') === 'desactive')>Désactivés</option>
                <option value="suspendu" @selected(request('statut') === 'suspendu')>Suspendus</option>
            </select>
            <button class="gv-btn gv-btn-clair"><i class="fa-solid fa-magnifying-glass"></i> Filtrer</button>
            @if(request()->hasAny(['search', 'role', 'company_id', 'statut']))
                <a href="{{ route('superadmin.users') }}" class="gv-btn gv-btn-clair">Effacer</a>
            @endif
        </form>
        <small>{{ $users->total() }} compte(s)</small>
    </div>
    <div class="gv-table-zone">
        <table class="gv-table">
            <thead><tr><th>Utilisateur</th><th>Comptabilités</th><th>Rôle</th><th>Statut</th><th>Créé le</th><th class="droite">Actions</th></tr></thead>
            <tbody>
            @forelse($users as $u)
                @php
                    $statut = $u->is_blocked ? ['Suspendu', 'gv-b-orange'] : ($u->is_active ? ['Actif', 'gv-b-vert'] : ['Désactivé', 'gv-b-gris']);
                    $role = $titres[$u->id];
                    $classeRole = $u->isSuperAdmin() ? 'gv-b-violet' : ($u->role === 'admin' ? 'gv-b-bleu' : 'gv-b-gris');
                @endphp
                <tr>
                    <td>
                        <div class="gv-personne">
                            <span class="gv-avatar">{{ $u->initiales }}</span>
                            <div><div class="gv-nom">{{ trim($u->name . ' ' . $u->last_name) }}</div><div class="gv-sous">{{ $u->email_adresse }}</div></div>
                        </div>
                    </td>
                    <td>
                        @if($rattachements[$u->id]->isNotEmpty())
                            <div class="usr-dossiers">@foreach($rattachements[$u->id]->take(3) as $nom)<span>{{ $nom }}</span>@endforeach
                                @if($rattachements[$u->id]->count() > 3)<span>+{{ $rattachements[$u->id]->count() - 3 }}</span>@endif</div>
                        @else
                            <span class="gv-sous">Aucune comptabilité</span>
                        @endif
                    </td>
                    <td><span class="gv-badge sans-point {{ $classeRole }}">{{ $u->isSecondarySuperAdmin() ? 'Super admin secondaire' : $role }}</span></td>
                    <td><span class="gv-badge {{ $statut[1] }}">{{ $statut[0] }}</span></td>
                    <td class="gv-sous">{{ optional($u->created_at)->format('d/m/Y') }}</td>
                    <td>
                        <div class="gv-cellule-actions">
                            <button type="button" class="gv-ico" title="Modifier" data-modifier="{{ $u->id }}" onclick="ouvrirUtilisateur({{ $u->id }})"><i class="fa-solid fa-pen"></i></button>
                            @if($u->isSuperAdmin())
                                <span class="gv-ico" title="Un super administrateur se gère dans « Supervision interne »" style="cursor:default;opacity:.5"><i class="fa-solid fa-shield-halved"></i></span>
                            @else
                                <button type="button" class="gv-ico rouge" title="Supprimer"
                                        onclick="GV.supprimer('{{ route('superadmin.users.apercu_suppression', $u->id) }}', '{{ route('superadmin.users.destroy', $u->id) }}', 'Supprimer définitivement')">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><div class="gv-vide"><i class="fa-solid fa-user-slash"></i>Aucun compte ne correspond à ces filtres.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($users->hasPages())
        <div class="usr-pagination">{{ $users->links('pagination::bootstrap-5') }}</div>
    @endif
</div>

{{-- ============ Grande fenêtre de modification ============ --}}
<div class="gv-modal" id="modalUtilisateur" aria-modal="true" role="dialog">
    <form class="gv-modal-boite" method="POST" data-gv-ajax autocomplete="off" id="formUtilisateur">
        @csrf
        <input type="hidden" name="_method" value="PUT">
        <div class="gv-modal-tete">
            <div><h4 id="usrTitre">Modifier l'utilisateur</h4><small>Identité, accès, rattachement et habilitations.</small></div>
            <button type="button" class="gv-fermer" data-gv-fermer aria-label="Fermer">&times;</button>
        </div>
        <div class="gv-modal-corps">
            <div class="gv-erreurs-globales"></div>
            <div class="gv-section-titre"><i class="fa-solid fa-id-card"></i> Identité et connexion</div>
            <div class="gv-grille-3 mb-4">
                <div class="gv-champ"><label class="gv-label">Prénom *</label><input class="gv-input" name="name" autocomplete="off"></div>
                <div class="gv-champ"><label class="gv-label">Nom</label><input class="gv-input" name="last_name" autocomplete="off"></div>
                <div class="gv-champ"><label class="gv-label">Email de connexion *</label><input class="gv-input" name="email_adresse" autocomplete="off" spellcheck="false"></div>
                <div class="gv-champ"><label class="gv-label">Nouveau mot de passe</label><input class="gv-input" type="password" name="password" autocomplete="new-password" placeholder="Laisser vide pour ne pas changer"></div>
                <div class="gv-champ"><label class="gv-label">Confirmer le mot de passe</label><input class="gv-input" type="password" name="password_confirmation" autocomplete="new-password"></div>
                <div class="gv-champ"><label class="gv-label">Compte</label>
                    <select class="gv-select" name="is_active"><option value="1">Actif : peut se connecter</option><option value="0">Désactivé : connexion refusée</option></select>
                    <span class="gv-aide" id="usrSuspendu" hidden>Ce compte est suspendu : levez la suspension dans le contrôle d'accès.</span></div>
            </div>

            <div id="usrBlocDroits">
                <div class="gv-section-titre"><i class="fa-solid fa-building-user"></i> Rattachement et habilitations</div>
                <div class="gv-grille mb-3">
                    <div class="gv-champ"><label class="gv-label">Entreprise</label>
                        <select class="gv-select" name="company_id" id="usrEntreprise"><option value="">Aucune</option>
                            @foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->company_name }}</option>@endforeach</select>
                        <span class="gv-aide">Les droits ci-dessous valent pour cette entreprise seulement.</span></div>
                </div>
                <div class="usr-types mb-3" id="usrTypes">
                    @foreach(\App\Support\EquipeDossier::TYPES as $val => $lib)
                        <label class="usr-type"><input type="radio" name="type" value="{{ $val }}">
                            <span><b>{{ $lib }}</b><small>{{ ['administrateur' => 'Accès total à la comptabilité.', 'admin_secondaire' => 'Administrateur aux droits choisis ci-dessous.', 'collaborateur' => 'Comptable : uniquement les habilitations cochées.'][$val] }}</small></span></label>
                    @endforeach
                </div>
                <div id="usrGrille">
                    @include('superadmin.gouvernance._habilitations', ['sections' => $sections, 'prefixe' => 'usrHab'])
                </div>
                <div class="gv-alerte info mt-3" id="usrTotal" hidden><i class="fa-solid fa-circle-info mt-1"></i><div>Un administrateur a toutes les habilitations de la comptabilité.</div></div>
            </div>
            <div class="gv-alerte info" id="usrSuperAdmin" hidden><i class="fa-solid fa-shield-halved mt-1"></i><div>Super administrateur : ses droits se règlent dans « Supervision interne ».</div></div>
        </div>
        <div class="gv-modal-pied">
            <button type="button" class="gv-btn gv-btn-clair" data-gv-fermer>Annuler</button>
            <button type="submit" class="gv-btn gv-btn-primaire"><i class="fa-solid fa-floppy-disk"></i> Enregistrer</button>
        </div>
    </form>
</div>
@endsection

@push('gv-scripts')
<script>
(function () {
    const fiches = @json($fiches);
    const f = document.getElementById('formUtilisateur');
    const grille = document.getElementById('usrHab');
    let courant = null;

    function appliquerType() {
        const t = f.querySelector('input[name=type]:checked')?.value;
        document.getElementById('usrGrille').hidden = !t || t === 'administrateur';
        document.getElementById('usrTotal').hidden = t !== 'administrateur';
    }
    function appliquerEntreprise() {
        const id = document.getElementById('usrEntreprise').value;
        const d = (courant && courant.droits[id]) || null;
        document.getElementById('usrTypes').style.display = id ? '' : 'none';
        f.querySelectorAll('input[name=type]').forEach(r => { r.checked = !!id && r.value === (d ? d.type : 'collaborateur'); });
        GVH.poser(grille, d ? d.cles : []);
        appliquerType();
        if (!id) { document.getElementById('usrGrille').hidden = true; document.getElementById('usrTotal').hidden = true; }
    }
    f.addEventListener('change', (e) => {
        if (e.target.name === 'type') appliquerType();
        if (e.target.id === 'usrEntreprise') appliquerEntreprise();
    });

    window.ouvrirUtilisateur = function (id) {
        const d = fiches[id]; if (!d) return;
        courant = d;
        f.reset(); f.querySelectorAll('.gv-erreur').forEach(n => n.remove());
        f.action = d.action;
        document.getElementById('usrTitre').textContent = 'Modifier ' + [d.name, d.last_name].filter(Boolean).join(' ');
        f.elements.name.value = d.name || ''; f.elements.last_name.value = d.last_name || ''; f.elements.email_adresse.value = d.email_adresse || '';
        f.elements.is_active.value = d.is_active ? '1' : '0';
        document.getElementById('usrSuspendu').hidden = !d.is_blocked;
        document.getElementById('usrBlocDroits').hidden = d.super_admin;
        document.getElementById('usrSuperAdmin').hidden = !d.super_admin;
        f.elements.company_id.disabled = d.super_admin;
        f.querySelectorAll('input[name=type]').forEach(r => r.disabled = d.super_admin);
        document.getElementById('usrEntreprise').value = d.company_id || '';
        appliquerEntreprise();
        GV.ouvrir('modalUtilisateur');
    };

    const aOuvrir = @json($aOuvrir);
    if (aOuvrir) ouvrirUtilisateur(aOuvrir);
})();
</script>
@endpush
