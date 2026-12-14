@extends('superadmin.gouvernance.layout')

@push('gv-styles')
<style>
    .aff { display:grid; grid-template-columns:320px minmax(0,1fr); gap:18px; align-items:start; }
    @media (max-width:1000px) { .aff { grid-template-columns:minmax(0,1fr); } }
    .aff-liste { max-height:620px; overflow-y:auto; }
    .aff-item { display:flex; align-items:center; gap:10px; padding:10px 14px; border-bottom:1px solid #f1f5f9; cursor:pointer; }
    .aff-item:hover { background:#f8fafc; }
    .aff-item.on { background:#eff6ff; box-shadow:inset 3px 0 0 #1e40af; }
    .aff-item .n { margin-left:auto; background:#f1f5f9; border-radius:20px; padding:1px 8px; font-size:11.5px; font-weight:700; color:#475569; }
    .aff-ajout { background:#f8fafc; border:1px dashed #cbd5e1; border-radius:14px; padding:14px; }
    .aff-ajout-ligne { display:grid; grid-template-columns:minmax(0,1.6fr) minmax(0,1fr) auto; gap:10px; align-items:end; }
    @media (max-width:900px) { .aff-ajout-ligne { grid-template-columns:minmax(0,1fr); } }
    .aff-picker { position:relative; }
    .aff-suggestions { position:absolute; z-index:30; left:0; right:0; top:100%; margin-top:4px; background:#fff; border:1px solid #e5eaf2; border-radius:12px; box-shadow:0 16px 30px -18px rgba(15,23,42,.45); max-height:260px; overflow-y:auto; }
    .aff-suggestions div { padding:9px 12px; cursor:pointer; font-size:13px; border-bottom:1px solid #f1f5f9; }
    .aff-suggestions div:hover, .aff-suggestions div.on { background:#eff6ff; }
    .aff-suggestions small { color:#64748b; display:block; }
    .aff-nouveau { display:none; grid-template-columns:1fr 1fr; gap:10px; margin-top:10px; }
    .aff-nouveau.visible { display:grid; }
    .aff-panneau[hidden] { display:none !important; }
    .aff-dossiers { display:grid; grid-template-columns:repeat(auto-fill,minmax(220px,1fr)); gap:6px; max-height:200px; overflow-y:auto; margin:8px 0; }
    .aff-dossiers label { display:flex; gap:8px; align-items:center; font-size:13px; padding:5px 8px; border:1px solid #e5eaf2; border-radius:8px; margin:0; cursor:pointer; background:#fff; }
</style>
@endpush

@section('contenu')
@php
    $roleDossier = fn ($r) => match ($r) { 'createur' => ['Créateur · administrateur', 'gv-b-bleu'], 'admin' => ['Administrateur', 'gv-b-violet'], 'rattache' => ['Compte de l\'entreprise', 'gv-b-gris'], default => ['Accès limité', 'gv-b-gris'] };
    $roleCabinet = fn ($r) => match ($r) { 'gerant' => ['gérant', 'gv-b-vert'], 'admin' => ['admin du cabinet', 'gv-b-violet'], default => ['collaborateur', 'gv-b-gris'] };
@endphp

<div class="gv-bar">
    <p>Choisissez une comptabilité ou un cabinet, voyez qui y a accès, puis donnez ou retirez un accès. Une personne inconnue est créée avec un mot de passe provisoire annoncé.</p>
</div>

<div class="gv-onglets">
    <button type="button" data-aff-onglet="comptabilites" class="{{ $onglet === 'comptabilites' ? 'on' : '' }}"><i class="fa-solid fa-book"></i> Comptabilités <span class="compte">{{ $entreprises->count() }}</span></button>
    <button type="button" data-aff-onglet="cabinets" class="{{ $onglet === 'cabinets' ? 'on' : '' }}"><i class="fa-solid fa-briefcase"></i> Cabinets <span class="compte">{{ $cabinets->count() }}</span></button>
</div>

{{-- ================= Comptabilités ================= --}}
<div class="aff" data-aff-zone="comptabilites" @if($onglet !== 'comptabilites') hidden @endif>
    <div class="gv-card">
        <div class="gv-card-tete"><input type="search" class="gv-input" placeholder="Rechercher une comptabilité…" data-aff-filtre="comptabilites" autocomplete="off"></div>
        <div class="aff-liste">
            @forelse($entreprises as $e)
                <div class="aff-item" data-aff-choix="comptabilites" data-id="{{ $e->id }}" data-texte="{{ mb_strtolower($e->company_name) }}">
                    <span class="gv-avatar" style="border-radius:10px;background:#eff6ff;color:#2563eb"><i class="fa-solid fa-building"></i></span>
                    <span class="gv-nom" style="font-weight:600">{{ $e->company_name }}</span>
                    <span class="n">{{ ($parEntreprise[$e->id] ?? collect())->count() }}</span>
                </div>
            @empty
                <div class="gv-vide">Aucune comptabilité.</div>
            @endforelse
        </div>
    </div>
    <div>
        <div class="gv-card aff-panneau" data-aff-vide="comptabilites"><div class="gv-vide"><i class="fa-solid fa-hand-pointer"></i>Choisissez une comptabilité à gauche.</div></div>
        @foreach($entreprises as $e)
            @php $membres = $parEntreprise[$e->id] ?? collect(); @endphp
            <div class="gv-card aff-panneau" data-aff-panneau="comptabilites" data-id="{{ $e->id }}" hidden>
                <div class="gv-card-tete"><div><h3>{{ $e->company_name }}</h3><small>{{ $membres->count() }} personne(s) ont accès à cette comptabilité</small></div></div>
                <div class="gv-table-zone">
                    <table class="gv-table">
                        <thead><tr><th>Personne</th><th>Rôle sur le dossier</th><th class="droite">Actions</th></tr></thead>
                        <tbody>
                        @forelse($membres as $m)
                            @php [$lib, $cls] = $roleDossier($m->role ?? null); $nom = trim($m->name . ' ' . $m->last_name) ?: $m->email_adresse; @endphp
                            <tr>
                                <td><div class="gv-personne"><span class="gv-avatar">{{ mb_strtoupper(mb_substr($m->name ?: $m->email_adresse, 0, 1) . mb_substr($m->last_name ?? '', 0, 1)) }}</span><div><div class="gv-nom">{{ $nom }}</div><div class="gv-sous">{{ $m->email_adresse }}</div></div></div></td>
                                <td><span class="gv-badge sans-point {{ $cls }}">{{ $lib }}</span></td>
                                <td><div class="gv-cellule-actions">
                                    <button type="button" class="gv-ico" title="Mot de passe ou adresse" onclick='compte({{ json_encode(["id" => $m->id, "nom" => $nom, "email" => $m->email_adresse]) }})'><i class="fa-solid fa-key"></i></button>
                                    @if(($m->role ?? null) === 'createur')
                                        <span class="gv-ico" title="Le créateur du dossier ne s'en retire pas" style="cursor:default;opacity:.5"><i class="fa-solid fa-lock"></i></span>
                                    @else
                                        <button type="button" class="gv-ico rouge" title="Retirer l'accès"
                                            onclick='retirer({{ json_encode(["url" => route("superadmin.affectations.comptabilite.retirer"), "champ" => "company_id", "cible" => $e->id, "user" => $m->id, "nom" => $nom, "lieu" => $e->company_name, "type" => "comptabilite"]) }})'><i class="fa-solid fa-user-minus"></i></button>
                                    @endif
                                </div></td>
                            </tr>
                        @empty
                            <tr><td colspan="3"><div class="gv-vide">Personne n'a encore accès à cette comptabilité.</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="gv-card-corps">
                    <form method="POST" action="{{ route('superadmin.affectations.comptabilite') }}" class="aff-ajout" autocomplete="off" data-aff-form>
                        @csrf
                        <input type="hidden" name="company_id" value="{{ $e->id }}">
                        <input type="hidden" name="email_adresse" data-aff-email>
                        <div class="gv-section-titre" style="margin-top:0"><i class="fa-solid fa-user-plus"></i> Donner l'accès</div>
                        <div class="aff-ajout-ligne">
                            <div class="aff-picker"><label class="gv-label">Personne</label>
                                <input class="gv-input" data-aff-recherche placeholder="Nom ou adresse email…" autocomplete="off" spellcheck="false" readonly onfocus="this.removeAttribute('readonly')">
                                <div class="aff-suggestions" hidden></div></div>
                            <div><label class="gv-label">Rôle</label>
                                <select class="gv-select" name="role"><option value="admin">Administrateur du dossier</option><option value="comptable">Accès limité (habilitations)</option></select></div>
                            <button class="gv-btn gv-btn-primaire"><i class="fa-solid fa-check"></i> Donner l'accès</button>
                        </div>
                        <div class="aff-nouveau" data-aff-nouveau>
                            <div><label class="gv-label">Prénom (nouveau compte)</label><input class="gv-input" name="name" autocomplete="off"></div>
                            <div><label class="gv-label">Nom</label><input class="gv-input" name="last_name" autocomplete="off"></div>
                        </div>
                        <span class="gv-aide" data-aff-aide></span>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- ================= Cabinets ================= --}}
<div class="aff" data-aff-zone="cabinets" @if($onglet !== 'cabinets') hidden @endif>
    <div class="gv-card">
        <div class="gv-card-tete"><input type="search" class="gv-input" placeholder="Rechercher un cabinet…" data-aff-filtre="cabinets" autocomplete="off"></div>
        <div class="aff-liste">
            @forelse($cabinets as $c)
                <div class="aff-item" data-aff-choix="cabinets" data-id="{{ $c->id }}" data-texte="{{ mb_strtolower($c->nom) }}">
                    <span class="gv-avatar" style="border-radius:10px;background:#f0fdf4;color:#16a34a"><i class="fa-solid fa-briefcase"></i></span>
                    <span><span class="gv-nom" style="font-weight:600">{{ $c->nom }}</span>@if($c->gerant)<span class="gv-sous d-block">gérant : {{ trim($c->gerant->name . ' ' . $c->gerant->last_name) }}</span>@endif</span>
                    <span class="n">{{ ($parCabinet[$c->id] ?? collect())->count() }}</span>
                </div>
            @empty
                <div class="gv-vide">Aucun cabinet.</div>
            @endforelse
        </div>
    </div>
    <div>
        <div class="gv-card aff-panneau" data-aff-vide="cabinets"><div class="gv-vide"><i class="fa-solid fa-hand-pointer"></i>Choisissez un cabinet à gauche.</div></div>
        @foreach($cabinets as $c)
            @php $membres = $parCabinet[$c->id] ?? collect(); $dossiers = $dossiersParCabinet[$c->id] ?? collect(); @endphp
            <div class="gv-card aff-panneau" data-aff-panneau="cabinets" data-id="{{ $c->id }}" hidden>
                <div class="gv-card-tete"><div><h3>{{ $c->nom }}</h3><small>{{ $membres->count() }} membre(s) · {{ $dossiers->count() }} dossier(s) porté(s)</small></div></div>
                <div class="gv-table-zone">
                    <table class="gv-table">
                        <thead><tr><th>Membre</th><th>Rôle dans le cabinet</th><th class="droite">Actions</th></tr></thead>
                        <tbody>
                        @forelse($membres as $m)
                            @php [$lib, $cls] = $roleCabinet($m->role ?? null); $nom = trim($m->name . ' ' . $m->last_name) ?: $m->email_adresse; @endphp
                            <tr>
                                <td><div class="gv-personne"><span class="gv-avatar">{{ mb_strtoupper(mb_substr($m->name ?: $m->email_adresse, 0, 1) . mb_substr($m->last_name ?? '', 0, 1)) }}</span><div><div class="gv-nom">{{ $nom }}</div><div class="gv-sous">{{ $m->email_adresse }}</div></div></div></td>
                                <td><span class="gv-badge sans-point {{ $cls }}">{{ $lib }}</span></td>
                                <td><div class="gv-cellule-actions">
                                    @if($dossiers->isNotEmpty())
                                        <button type="button" class="gv-ico" title="Confier des dossiers du cabinet" onclick="confier({{ $c->id }}, {{ $m->id }})"><i class="fa-solid fa-folder-plus"></i></button>
                                    @endif
                                    <button type="button" class="gv-ico" title="Mot de passe ou adresse" onclick='compte({{ json_encode(["id" => $m->id, "nom" => $nom, "email" => $m->email_adresse]) }})'><i class="fa-solid fa-key"></i></button>
                                    @if(($m->role ?? null) !== 'gerant')
                                        <button type="button" class="gv-ico rouge" title="Retirer du cabinet"
                                            onclick='retirer({{ json_encode(["url" => route("superadmin.affectations.cabinet.retirer"), "champ" => "cabinet_id", "cible" => $c->id, "user" => $m->id, "nom" => $nom, "lieu" => $c->nom, "type" => "cabinet"]) }})'><i class="fa-solid fa-user-minus"></i></button>
                                    @endif
                                </div></td>
                            </tr>
                        @empty
                            <tr><td colspan="3"><div class="gv-vide">Aucun membre.</div></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="gv-card-corps">
                    <form method="POST" action="{{ route('superadmin.affectations.cabinet') }}" class="aff-ajout" autocomplete="off" data-aff-form>
                        @csrf
                        <input type="hidden" name="cabinet_id" value="{{ $c->id }}">
                        <input type="hidden" name="email_adresse" data-aff-email>
                        <div class="gv-section-titre" style="margin-top:0"><i class="fa-solid fa-user-plus"></i> Rattacher au cabinet</div>
                        <div class="aff-ajout-ligne" style="grid-template-columns:minmax(0,1fr) auto">
                            <div class="aff-picker"><label class="gv-label">Personne</label>
                                <input class="gv-input" data-aff-recherche placeholder="Nom ou adresse email…" autocomplete="off" spellcheck="false" readonly onfocus="this.removeAttribute('readonly')">
                                <div class="aff-suggestions" hidden></div></div>
                            <button class="gv-btn gv-btn-primaire"><i class="fa-solid fa-check"></i> Rattacher</button>
                        </div>
                        <div class="aff-nouveau" data-aff-nouveau>
                            <div><label class="gv-label">Prénom (nouveau compte)</label><input class="gv-input" name="name" autocomplete="off"></div>
                            <div><label class="gv-label">Nom</label><input class="gv-input" name="last_name" autocomplete="off"></div>
                        </div>
                        <span class="gv-aide" data-aff-aide></span>
                    </form>
                    @if($dossiers->isNotEmpty())
                        <form method="POST" action="{{ route('superadmin.affectations.cabinet.dossiers') }}" id="confier-{{ $c->id }}" class="aff-ajout mt-3" hidden>
                            @csrf
                            <input type="hidden" name="cabinet_id" value="{{ $c->id }}">
                            <div class="gv-section-titre" style="margin-top:0"><i class="fa-solid fa-folder-plus"></i> Confier des dossiers du cabinet</div>
                            <label class="gv-label">À</label>
                            <select class="gv-select" name="user_id">@foreach($membres as $m)<option value="{{ $m->id }}">{{ trim($m->name . ' ' . $m->last_name) ?: $m->email_adresse }}</option>@endforeach</select>
                            <div class="aff-dossiers">@foreach($dossiers as $d)<label><input type="checkbox" name="dossiers[]" value="{{ $d->id }}"> {{ $d->company_name }}</label>@endforeach</div>
                            <button class="gv-btn gv-btn-primaire gv-btn-sm"><i class="fa-solid fa-check"></i> Confier en administrateur</button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- Fenêtre : mot de passe / adresse d'une personne --}}
<div class="gv-modal" id="modalCompte" aria-modal="true" role="dialog">
    <div class="gv-modal-boite moyen">
        <div class="gv-modal-tete"><div><h4 id="cptTitre">Compte</h4><small id="cptSous"></small></div><button type="button" class="gv-fermer" data-gv-fermer>&times;</button></div>
        <div class="gv-modal-corps">
            <form method="POST" action="{{ route('superadmin.affectations.mot_de_passe') }}" autocomplete="off" class="mb-4">
                @csrf <input type="hidden" name="user_id" data-cpt-id>
                <div class="gv-section-titre"><i class="fa-solid fa-key"></i> Définir un mot de passe</div>
                <div class="d-flex gap-2"><input class="gv-input" type="password" name="password" autocomplete="new-password" placeholder="8 caractères au moins" readonly onfocus="this.removeAttribute('readonly')">
                    <button class="gv-btn gv-btn-primaire">Définir</button></div>
                <span class="gv-aide">Le compte est réactivé dans le même geste.</span>
            </form>
            <form method="POST" action="{{ route('superadmin.affectations.adresse') }}" autocomplete="off">
                @csrf <input type="hidden" name="user_id" data-cpt-id>
                <div class="gv-section-titre"><i class="fa-solid fa-at"></i> Changer l'adresse email</div>
                <div class="d-flex gap-2"><input class="gv-input" name="nouvelle_adresse" autocomplete="off" spellcheck="false" placeholder="nouvelle@adresse.ci">
                    <button class="gv-btn gv-btn-primaire">Changer</button></div>
                <span class="gv-aide">Ses accès ne changent pas.</span>
            </form>
        </div>
    </div>
</div>
@endsection

@push('gv-scripts')
<script>
(function () {
    const personnes = @json($personnes);
    const params = new URLSearchParams(location.search);

    function onglet(nom) {
        document.querySelectorAll('[data-aff-onglet]').forEach(b => b.classList.toggle('on', b.dataset.affOnglet === nom));
        document.querySelectorAll('[data-aff-zone]').forEach(z => z.hidden = z.dataset.affZone !== nom);
        params.set('onglet', nom); history.replaceState(null, '', '?' + params.toString());
    }
    function choisir(zone, id) {
        document.querySelectorAll(`[data-aff-choix="${zone}"]`).forEach(i => i.classList.toggle('on', i.dataset.id === String(id)));
        let trouve = false;
        document.querySelectorAll(`[data-aff-panneau="${zone}"]`).forEach(p => { const ok = p.dataset.id === String(id); p.hidden = !ok; trouve = trouve || ok; });
        document.querySelector(`[data-aff-vide="${zone}"]`).hidden = trouve;
        params.set(zone === 'comptabilites' ? 'company_id' : 'cabinet_id', id); history.replaceState(null, '', '?' + params.toString());
    }
    document.querySelectorAll('[data-aff-onglet]').forEach(b => b.addEventListener('click', () => onglet(b.dataset.affOnglet)));
    document.querySelectorAll('[data-aff-choix]').forEach(i => i.addEventListener('click', () => choisir(i.dataset.affChoix, i.dataset.id)));
    document.querySelectorAll('[data-aff-filtre]').forEach(f => f.addEventListener('input', () => {
        const q = f.value.trim().toLowerCase();
        document.querySelectorAll(`[data-aff-choix="${f.dataset.affFiltre}"]`).forEach(i => i.hidden = q && !i.dataset.texte.includes(q));
    }));
    const ec = @json($entrepriseChoisie), cc = @json($cabinetChoisi);
    if (ec) choisir('comptabilites', ec);
    if (cc) choisir('cabinets', cc);

    // Choix d'une personne : recherche parmi les comptes connus, ou nouvelle adresse.
    const valideCourriel = v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);
    document.querySelectorAll('[data-aff-form]').forEach(form => {
        const champ = form.querySelector('[data-aff-recherche]'), liste = form.querySelector('.aff-suggestions'),
              cache = form.querySelector('[data-aff-email]'), nouveau = form.querySelector('[data-aff-nouveau]'), aide = form.querySelector('[data-aff-aide]');
        const maj = () => {
            const v = champ.value.trim().toLowerCase();
            const connu = personnes.find(p => p.email.toLowerCase() === v);
            cache.value = connu ? connu.email : (valideCourriel(v) ? v : '');
            nouveau.classList.toggle('visible', !connu && valideCourriel(v));
            aide.textContent = connu ? `Compte existant : ${[connu.prenom, connu.famille].join(' ').trim()}.` : (valideCourriel(v) ? 'Adresse inconnue : un compte sera créé, avec le mot de passe provisoire annoncé à l\'enregistrement.' : '');
        };
        champ.addEventListener('input', () => {
            const q = champ.value.trim().toLowerCase();
            const res = q.length < 2 ? [] : personnes.filter(p => (p.email + ' ' + p.prenom + ' ' + p.famille).toLowerCase().includes(q)).slice(0, 8);
            liste.innerHTML = res.map(p => `<div data-email="${GV.echapper(p.email)}">${GV.echapper([p.prenom, p.famille].join(' ').trim() || p.email)}<small>${GV.echapper(p.email)}</small></div>`).join('');
            liste.hidden = res.length === 0;
            maj();
        });
        liste.addEventListener('mousedown', (e) => { const d = e.target.closest('[data-email]'); if (!d) return; e.preventDefault(); champ.value = d.dataset.email; liste.hidden = true; maj(); });
        champ.addEventListener('blur', () => setTimeout(() => liste.hidden = true, 120));
        form.addEventListener('submit', (e) => { maj(); if (!cache.value) { e.preventDefault(); aide.innerHTML = '<span class="gv-erreur">Choisissez une personne dans la liste ou saisissez une adresse email valide.</span>'; champ.focus(); } });
    });

    window.retirer = function (d) {
        GV.confirmer({
            titre: d.type === 'cabinet' ? `Retirer ${d.nom} du cabinet « ${d.lieu} »` : `Retirer l'accès de ${d.nom} à « ${d.lieu} »`,
            texte: 'Voici ce que ce retrait entraîne.',
            etapes: d.type === 'cabinet'
                ? [{ niveau: 'attention', texte: 'La personne ne fait plus partie du cabinet.' }, { texte: 'Les dossiers qu\'elle a ouverts restent au cabinet ; ses accès dossier par dossier ne changent pas.' }]
                : [{ niveau: 'attention', texte: 'La personne ne voit plus cette comptabilité dans son espace.' }, { texte: 'Ses saisies passées restent dans la comptabilité ; son compte est conservé.' }],
            action: d.url, methode: 'DELETE', bouton: 'Retirer', icone: 'fa-user-minus',
            champs: `<input type="hidden" name="${d.champ}" value="${d.cible}"><input type="hidden" name="user_id" value="${d.user}">`,
        });
    };
    window.compte = function (d) {
        document.querySelectorAll('[data-cpt-id]').forEach(i => i.value = d.id);
        document.getElementById('cptTitre').textContent = d.nom; document.getElementById('cptSous').textContent = d.email;
        document.querySelectorAll('#modalCompte input:not([type=hidden])').forEach(i => { if (i.name !== '_token') i.value = ''; });
        GV.ouvrir('modalCompte');
    };
    window.confier = function (cabinet, user) {
        const f = document.getElementById('confier-' + cabinet); f.hidden = false; f.elements.user_id.value = user; f.scrollIntoView({ block: 'center', behavior: 'smooth' });
    };
})();
</script>
@endpush
