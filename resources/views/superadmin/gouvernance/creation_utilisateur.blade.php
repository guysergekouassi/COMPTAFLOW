@extends('superadmin.gouvernance.layout')

@push('gv-styles')
<style>
    .nu-types { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; margin-bottom:18px; }
    @media (max-width:900px) { .nu-types { grid-template-columns:minmax(0,1fr); } }
    .nu-type { border:1.5px solid #dbe3ee; border-radius:14px; padding:14px; cursor:pointer; display:flex; gap:12px; align-items:flex-start; margin:0; background:#fff; transition:.15s; }
    .nu-type i { width:38px; height:38px; border-radius:10px; display:grid; place-items:center; background:#eff6ff; color:#2563eb; flex:none; }
    .nu-type b { display:block; font-size:14px; }
    .nu-type small { color:#64748b; font-size:12.5px; }
    .nu-type input { position:absolute; opacity:0; pointer-events:none; }
    .nu-type:has(input:checked) { border-color:#2563eb; background:#eff6ff; box-shadow:0 0 0 3px rgba(37,99,235,.1); }
    .nu-liste { max-height:520px; overflow-y:auto; border:1px solid #e5eaf2; border-radius:12px; }
    .nu-personne { display:flex; gap:10px; align-items:center; padding:10px 12px; border-bottom:1px solid #f1f5f9; cursor:pointer; }
    .nu-personne:hover { background:#f8fafc; } .nu-personne.on { background:#eff6ff; }
    .nu-hab { display:grid; grid-template-columns:320px minmax(0,1fr); gap:18px; align-items:start; }
    @media (max-width:1100px) { .nu-hab { grid-template-columns:minmax(0,1fr); } }
</style>
@endpush

@section('contenu')
<div class="gv-bar">
    <p>Un administrateur, un administrateur secondaire ou un comptable d'une entreprise ; et la modification des habilitations d'un compte existant.</p>
    <div class="gv-actions">
        @if(Route::has('superadmin.creation.entreprise'))
            <a href="{{ route('superadmin.creation.entreprise') }}" class="gv-btn gv-btn-clair"><i class="fa-solid fa-building"></i> Nouvelle entreprise</a>
        @endif
    </div>
</div>

<div class="gv-onglets">
    <a href="{{ route('superadmin.creation.utilisateur') }}" class="{{ $onglet === 'creer' ? 'on' : '' }}"><i class="fa-solid fa-user-plus"></i> Créer un compte</a>
    <a href="{{ route('superadmin.creation.utilisateur', ['onglet' => 'habilitations']) }}" class="{{ $onglet === 'habilitations' ? 'on' : '' }}"><i class="fa-solid fa-user-shield"></i> Modifier des habilitations</a>
</div>

@if($onglet === 'creer')
<form method="POST" action="{{ route('superadmin.creation.utilisateur.enregistrer') }}" autocomplete="off" novalidate id="formNouvelUtilisateur">
    @csrf
    <input type="text" name="leurre_identifiant" tabindex="-1" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px" autocomplete="username">
    <input type="password" name="leurre_secret" tabindex="-1" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px" autocomplete="current-password">

    <div class="gv-card">
        <div class="gv-card-tete"><h3>Type de compte</h3><small>Ce que la personne pourra faire dans l'entreprise choisie.</small></div>
        <div class="gv-card-corps">
            <div class="nu-types">
                <label class="nu-type"><input type="radio" name="type" value="administrateur" @checked($type === 'administrateur')><i class="fa-solid fa-user-tie"></i>
                    <span><b>Administrateur</b><small>Accès total à la comptabilité de l'entreprise.</small></span></label>
                <label class="nu-type"><input type="radio" name="type" value="admin_secondaire" @checked($type === 'admin_secondaire')><i class="fa-solid fa-user-gear"></i>
                    <span><b>Administrateur secondaire</b><small>Administre, mais seulement ce que vous cochez ci-dessous.</small></span></label>
                <label class="nu-type"><input type="radio" name="type" value="collaborateur" @checked($type === 'collaborateur')><i class="fa-solid fa-calculator"></i>
                    <span><b>Comptable</b><small>Collaborateur limité aux habilitations cochées.</small></span></label>
            </div>
            @error('type')<span class="gv-erreur">{{ $message }}</span>@enderror

            <div class="gv-section-titre"><i class="fa-solid fa-id-card"></i> Identité et entreprise</div>
            <div class="gv-grille-3">
                <div class="gv-champ"><label class="gv-label">Entreprise *</label>
                    <select class="gv-select" name="company_id"><option value="">Choisir l'entreprise…</option>
                        @foreach($entreprises as $e)<option value="{{ $e->id }}" @selected((int) old('company_id', request('company_id')) === $e->id)>{{ $e->company_name }}</option>@endforeach</select>
                    @error('company_id')<span class="gv-erreur">{{ $message }}</span>@enderror</div>
                <div class="gv-champ"><label class="gv-label">Prénom *</label><input class="gv-input" name="prenom" value="{{ old('prenom') }}" autocomplete="off">
                    @error('prenom')<span class="gv-erreur">{{ $message }}</span>@enderror</div>
                <div class="gv-champ"><label class="gv-label">Nom</label><input class="gv-input" name="nom" value="{{ old('nom') }}" autocomplete="off"></div>
                <div class="gv-champ"><label class="gv-label">Email de connexion *</label><input class="gv-input" name="nouveau_courriel" value="{{ old('nouveau_courriel') }}" autocomplete="off" spellcheck="false" readonly onfocus="this.removeAttribute('readonly')">
                    @error('nouveau_courriel')<span class="gv-erreur">{{ $message }}</span>@enderror</div>
                <div class="gv-champ"><label class="gv-label">Mot de passe provisoire *</label><input class="gv-input" type="password" name="nouveau_secret" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')">
                    <span class="gv-aide">8 caractères au moins, lettres et chiffres.</span>
                    @error('nouveau_secret')<span class="gv-erreur">{{ $message }}</span>@enderror</div>
                <div class="gv-champ"><label class="gv-label">Confirmer le mot de passe *</label><input class="gv-input" type="password" name="nouveau_secret_confirmation" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')"></div>
            </div>
        </div>
    </div>

    <div class="gv-card" id="nuHabilitations">
        <div class="gv-card-tete"><h3>Habilitations</h3><small>Cochez ce que ce compte pourra ouvrir dans l'entreprise.</small></div>
        <div class="gv-card-corps">
            @error('habilitations')<div class="gv-alerte ko"><i class="fa-solid fa-triangle-exclamation mt-1"></i><div>{{ $message }}</div></div>@enderror
            @include('superadmin.gouvernance._habilitations', ['sections' => $sections, 'prefixe' => 'nuHab', 'cochees' => old('habilitations', [])])
        </div>
    </div>
    <div class="gv-alerte info" id="nuTotal"><i class="fa-solid fa-circle-info mt-1"></i><div>Un administrateur reçoit toutes les habilitations de la comptabilité : rien à cocher.</div></div>

    <div class="d-flex justify-content-end gap-2">
        <a href="{{ route('superadmin.users') }}" class="gv-btn gv-btn-clair">Annuler</a>
        <button class="gv-btn gv-btn-primaire"><i class="fa-solid fa-user-check"></i> Créer le compte</button>
    </div>
</form>
@else
<div class="nu-hab">
    <div class="gv-card">
        <div class="gv-card-tete"><h3>Compte</h3></div>
        <div class="gv-card-corps">
            <input type="search" class="gv-input mb-2" id="nuRecherche" placeholder="Rechercher un compte…" autocomplete="off">
            <div class="nu-liste" id="nuListe">
                @forelse($fiches as $f)
                    <div class="nu-personne" data-id="{{ $f['id'] }}" data-texte="{{ mb_strtolower($f['nom'] . ' ' . $f['email']) }}">
                        <span class="gv-avatar">{{ mb_strtoupper(mb_substr($f['nom'], 0, 2)) }}</span>
                        <div><div class="gv-nom">{{ $f['nom'] }}</div><div class="gv-sous">{{ $f['email'] }} · {{ count($f['droits']) }} comptabilité(s)</div></div>
                    </div>
                @empty
                    <div class="gv-vide">Aucun compte.</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="gv-card">
        <div class="gv-card-tete"><h3 id="nuHabTitre">Choisissez un compte</h3><small>Les droits valent pour la comptabilité choisie seulement.</small></div>
        <div class="gv-card-corps">
            <div id="nuHabVide" class="gv-vide"><i class="fa-solid fa-hand-pointer"></i>Choisissez un compte dans la liste.</div>
            <div id="nuHabSans" class="gv-alerte info" hidden><i class="fa-solid fa-circle-info mt-1"></i><div>Ce compte n'est rattaché à aucune comptabilité. Rattachez-le d'abord depuis
                @if(Route::has('superadmin.affectations'))<a href="{{ route('superadmin.affectations') }}">Affectations</a>@else les affectations @endif.</div></div>
            <form method="POST" id="nuHabForm" autocomplete="off" hidden>
                @csrf
                <div class="gv-grille mb-3">
                    <div class="gv-champ"><label class="gv-label">Comptabilité</label><select class="gv-select" name="company_id" id="nuHabEntreprise"></select>
                        @error('company_id')<span class="gv-erreur">{{ $message }}</span>@enderror</div>
                    <div class="gv-champ"><label class="gv-label">Type de compte</label>
                        <select class="gv-select" name="type" id="nuHabType">@foreach(\App\Support\EquipeDossier::TYPES as $v => $l)<option value="{{ $v }}">{{ $l === 'Comptable / collaborateur' ? 'Comptable' : $l }}</option>@endforeach</select></div>
                </div>
                @error('habilitations')<div class="gv-alerte ko"><i class="fa-solid fa-triangle-exclamation mt-1"></i><div>{{ $message }}</div></div>@enderror
                <div id="nuHabGrille">@include('superadmin.gouvernance._habilitations', ['sections' => $sections, 'prefixe' => 'nuHab2'])</div>
                <div class="gv-alerte info mt-2" id="nuHabTotal" hidden><i class="fa-solid fa-circle-info mt-1"></i><div>Accès total à cette comptabilité.</div></div>
                <div class="d-flex justify-content-end mt-3"><button class="gv-btn gv-btn-primaire"><i class="fa-solid fa-floppy-disk"></i> Enregistrer les habilitations</button></div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@push('gv-scripts')
<script>
(function () {
    @if($onglet === 'creer')
    const majType = () => {
        const t = document.querySelector('#formNouvelUtilisateur input[name=type]:checked')?.value;
        document.getElementById('nuHabilitations').hidden = t === 'administrateur';
        document.getElementById('nuTotal').hidden = t !== 'administrateur';
    };
    document.querySelectorAll('#formNouvelUtilisateur input[name=type]').forEach(r => r.addEventListener('change', majType));
    majType();
    @else
    const fiches = @json($fiches);
    const form = document.getElementById('nuHabForm'), sel = document.getElementById('nuHabEntreprise'), type = document.getElementById('nuHabType');
    let courant = null;
    const majTypeHab = () => {
        document.getElementById('nuHabGrille').hidden = type.value === 'administrateur';
        document.getElementById('nuHabTotal').hidden = type.value !== 'administrateur';
    };
    const majEntreprise = () => {
        const d = courant.droits.find(x => String(x.id) === sel.value);
        type.value = d ? d.type : 'collaborateur';
        GVH.poser(document.getElementById('nuHab2'), d ? d.cles : []);
        majTypeHab();
    };
    function choisir(id) {
        courant = fiches.find(f => f.id === id); if (!courant) return;
        document.querySelectorAll('.nu-personne').forEach(p => p.classList.toggle('on', +p.dataset.id === id));
        document.getElementById('nuHabTitre').textContent = courant.nom;
        document.getElementById('nuHabVide').hidden = true;
        document.getElementById('nuHabSans').hidden = courant.droits.length > 0;
        form.hidden = courant.droits.length === 0;
        form.action = courant.action;
        sel.innerHTML = courant.droits.map(d => `<option value="${d.id}">${GV.echapper(d.nom)}${d.proprietaire ? ' (créateur)' : ''}</option>`).join('');
        if (courant.droits.length) majEntreprise();
    }
    document.getElementById('nuListe').addEventListener('click', (e) => { const p = e.target.closest('.nu-personne'); if (p) choisir(+p.dataset.id); });
    sel.addEventListener('change', majEntreprise);
    type.addEventListener('change', majTypeHab);
    document.getElementById('nuRecherche').addEventListener('input', (e) => {
        const q = e.target.value.trim().toLowerCase();
        document.querySelectorAll('.nu-personne').forEach(p => p.hidden = q && !p.dataset.texte.includes(q));
    });
    const choisi = @json($choisi);
    if (choisi) { choisir(choisi); document.querySelector(`.nu-personne[data-id="${choisi}"]`)?.scrollIntoView({ block: 'nearest' }); }
    @endif
})();
</script>
@endpush
