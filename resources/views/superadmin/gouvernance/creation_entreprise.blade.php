@extends('superadmin.gouvernance.layout')

@push('gv-styles')
<style>
    .cre { display:grid; grid-template-columns:minmax(0,1fr) 300px; gap:18px; align-items:start; }
    @media (max-width:1100px) { .cre { grid-template-columns:minmax(0,1fr); } .cre-resume { position:static !important; } }
    .cre-etape { display:flex; align-items:center; gap:10px; }
    .cre-etape .num { width:28px; height:28px; border-radius:50%; background:#1e40af; color:#fff; display:grid; place-items:center; font-weight:800; font-size:13px; flex:none; }
    .cre-resume { position:sticky; top:16px; }
    .cre-resume ul { list-style:none; padding:0; margin:0; }
    .cre-resume li { display:flex; gap:10px; padding:8px 0; border-bottom:1px dashed #e5eaf2; font-size:13px; }
    .cre-resume li:last-child { border-bottom:0; }
    .cre-resume li i { color:#16a34a; margin-top:3px; }
    .cre-ex { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1fr) 120px 36px; gap:10px; align-items:end; margin-bottom:10px; }
    .cre-ex .duree { font-size:12px; color:#64748b; padding-bottom:9px; }
    .cre-choix { display:flex; gap:8px; margin-bottom:14px; flex-wrap:wrap; }
    .cre-choix label { border:1.5px solid #dbe3ee; border-radius:10px; padding:8px 14px; font-size:13px; font-weight:700; cursor:pointer; display:flex; gap:8px; align-items:center; margin:0; }
    .cre-choix label:has(input:checked) { border-color:#2563eb; background:#eff6ff; color:#1e40af; }
</style>
@endpush

@section('contenu')
@php $ex = old('exercices', $exercicesParDefaut); $mode = old('admin_mode', 'nouveau'); @endphp

<div class="gv-bar">
    <p>L'entreprise, ses exercices comptables, son administrateur et son offre : tout est créé en une fois, dans une seule transaction.</p>
    <div class="gv-actions">
        @if(Route::has('superadmin.creation.utilisateur'))
            <a href="{{ route('superadmin.creation.utilisateur') }}" class="gv-btn gv-btn-clair"><i class="fa-solid fa-user-plus"></i> Nouvel utilisateur</a>
        @endif
    </div>
</div>

@if($errors->any())
    <div class="gv-alerte ko"><i class="fa-solid fa-triangle-exclamation mt-1"></i><div>Le formulaire contient {{ $errors->count() }} erreur(s) : corrigez les champs signalés en rouge.
        @error('exercices')<br><b>{{ $message }}</b>@enderror</div></div>
@endif

<form method="POST" action="{{ route('superadmin.creation.entreprise.enregistrer') }}" autocomplete="off" class="cre" id="formCreationEntreprise" novalidate>
    @csrf
    {{-- Leurres : certains navigateurs ignorent autocomplete="off" et remplissent le premier couple email / mot de passe trouvé. --}}
    <input type="text" name="leurre_identifiant" tabindex="-1" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px" autocomplete="username">
    <input type="password" name="leurre_secret" tabindex="-1" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px" autocomplete="current-password">

    <div>
        {{-- 1. Entreprise --}}
        <div class="gv-card">
            <div class="gv-card-tete"><div class="cre-etape"><span class="num">1</span><h3>L'entreprise</h3></div></div>
            <div class="gv-card-corps">
                <div class="gv-grille-3">
                    <div class="gv-champ gv-plein"><label class="gv-label">Raison sociale *</label>
                        <input class="gv-input" name="company_name" value="{{ old('company_name') }}" autocomplete="off" placeholder="Ex. : SOCIÉTÉ IVOIRIENNE DE NÉGOCE">
                        @error('company_name')<span class="gv-erreur">{{ $message }}</span>@enderror</div>
                    <div class="gv-champ"><label class="gv-label">Forme juridique *</label>
                        <select class="gv-select" name="juridique_form">@foreach($formes as $f)<option @selected(old('juridique_form', 'SARL') === $f)>{{ $f }}</option>@endforeach</select>
                        @error('juridique_form')<span class="gv-erreur">{{ $message }}</span>@enderror</div>
                    <div class="gv-champ"><label class="gv-label">Activité *</label>
                        <input class="gv-input" name="activity" value="{{ old('activity') }}" autocomplete="off" placeholder="Ex. : Commerce général">
                        @error('activity')<span class="gv-erreur">{{ $message }}</span>@enderror</div>
                    <div class="gv-champ"><label class="gv-label">Capital social (FCFA)</label>
                        <input class="gv-input" name="social_capital" value="{{ old('social_capital') }}" inputmode="decimal" autocomplete="off">
                        @error('social_capital')<span class="gv-erreur">{{ $message }}</span>@enderror</div>
                    <div class="gv-champ"><label class="gv-label">Téléphone</label><input class="gv-input" name="phone_number" value="{{ old('phone_number') }}" autocomplete="off"></div>
                    <div class="gv-champ"><label class="gv-label">Email de l'entreprise</label>
                        <input class="gv-input" name="entreprise_courriel" value="{{ old('entreprise_courriel') }}" autocomplete="off" spellcheck="false">
                        @error('entreprise_courriel')<span class="gv-erreur">{{ $message }}</span>@enderror</div>
                    <div class="gv-champ"><label class="gv-label">Société mère</label>
                        <select class="gv-select" name="parent_company_id"><option value="">Aucune</option>@foreach($meres as $m)<option value="{{ $m->id }}" @selected((int) old('parent_company_id') === $m->id)>{{ $m->company_name }}</option>@endforeach</select></div>
                    <div class="gv-champ"><label class="gv-label">Adresse</label><input class="gv-input" name="adresse" value="{{ old('adresse') }}" autocomplete="off"></div>
                    <div class="gv-champ"><label class="gv-label">Ville</label><input class="gv-input" name="city" value="{{ old('city', 'Abidjan') }}" autocomplete="off"></div>
                    <div class="gv-champ"><label class="gv-label">Pays</label><input class="gv-input" name="country" value="{{ old('country', "Côte d'Ivoire") }}" autocomplete="off"></div>
                    <div class="gv-champ"><label class="gv-label">NCC</label><input class="gv-input" name="ncc" value="{{ old('ncc') }}" autocomplete="off"></div>
                    <div class="gv-champ"><label class="gv-label">RCCM</label><input class="gv-input" name="rccm" value="{{ old('rccm') }}" autocomplete="off"></div>
                    <div class="gv-champ"><label class="gv-label">Régime d'imposition</label>
                        <select class="gv-select" name="regime"><option value="">Non renseigné</option>@foreach($regimes as $k => $v)<option value="{{ $k }}" @selected(old('regime') === $k)>{{ $v }}</option>@endforeach</select></div>
                </div>
            </div>
        </div>

        {{-- 2. Exercices --}}
        <div class="gv-card">
            <div class="gv-card-tete"><div class="cre-etape"><span class="num">2</span><h3>Ses exercices comptables</h3></div>
                <button type="button" class="gv-btn gv-btn-clair gv-btn-sm" id="ajouterExercice"><i class="fa-solid fa-plus"></i> Ajouter un exercice</button></div>
            <div class="gv-card-corps">
                <div id="listeExercices" data-erreur-pour="exercices">
                    @foreach($ex as $i => $e)
                        <div class="cre-ex">
                            <div class="gv-champ"><label class="gv-label">Début</label><input type="date" class="gv-input" name="exercices[{{ $i }}][debut]" value="{{ $e['debut'] ?? '' }}" autocomplete="off">
                                @error("exercices.$i.debut")<span class="gv-erreur">{{ $message }}</span>@enderror</div>
                            <div class="gv-champ"><label class="gv-label">Fin</label><input type="date" class="gv-input" name="exercices[{{ $i }}][fin]" value="{{ $e['fin'] ?? '' }}" autocomplete="off">
                                @error("exercices.$i.fin")<span class="gv-erreur">{{ $message }}</span>@enderror</div>
                            <span class="duree"></span>
                            <button type="button" class="gv-ico rouge" title="Retirer cet exercice" data-retirer><i class="fa-solid fa-xmark"></i></button>
                        </div>
                    @endforeach
                </div>
                <span class="gv-aide">L'intitulé est posé automatiquement (« Exercice 2026 »). Les journaux de l'exercice sont préparés à la création.</span>
            </div>
        </div>

        {{-- 3. Administrateur --}}
        <div class="gv-card">
            <div class="gv-card-tete"><div class="cre-etape"><span class="num">3</span><h3>Son administrateur</h3></div></div>
            <div class="gv-card-corps">
                <div class="cre-choix">
                    <label><input type="radio" name="admin_mode" value="nouveau" @checked($mode === 'nouveau')> Nouveau compte</label>
                    <label><input type="radio" name="admin_mode" value="existant" @checked($mode === 'existant')> Compte existant</label>
                </div>
                <div id="adminNouveau" class="gv-grille-3" @if($mode !== 'nouveau') hidden @endif>
                    <div class="gv-champ"><label class="gv-label">Prénom *</label><input class="gv-input" name="admin_prenom" value="{{ old('admin_prenom') }}" autocomplete="off">
                        @error('admin_prenom')<span class="gv-erreur">{{ $message }}</span>@enderror</div>
                    <div class="gv-champ"><label class="gv-label">Nom</label><input class="gv-input" name="admin_nom" value="{{ old('admin_nom') }}" autocomplete="off"></div>
                    <div class="gv-champ"><label class="gv-label">Email de connexion *</label><input class="gv-input" name="admin_courriel" value="{{ old('admin_courriel') }}" autocomplete="off" spellcheck="false" readonly onfocus="this.removeAttribute('readonly')">
                        @error('admin_courriel')<span class="gv-erreur">{{ $message }}</span>@enderror</div>
                    <div class="gv-champ"><label class="gv-label">Mot de passe provisoire *</label><input class="gv-input" type="password" name="admin_secret" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')">
                        <span class="gv-aide">8 caractères au moins, lettres et chiffres.</span>
                        @error('admin_secret')<span class="gv-erreur">{{ $message }}</span>@enderror</div>
                    <div class="gv-champ"><label class="gv-label">Confirmer le mot de passe *</label><input class="gv-input" type="password" name="admin_secret_confirmation" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')"></div>
                </div>
                <div id="adminExistant" @if($mode !== 'existant') hidden @endif>
                    <div class="gv-champ"><label class="gv-label">Compte *</label>
                        <select class="gv-select" name="admin_existant_id"><option value="">Choisir un compte…</option>
                            @foreach($comptes as $c)<option value="{{ $c->id }}" @selected((int) old('admin_existant_id') === $c->id)>{{ trim($c->name . ' ' . $c->last_name) }} — {{ $c->email_adresse }}</option>@endforeach</select>
                        @error('admin_existant_id')<span class="gv-erreur">{{ $message }}</span>@enderror
                        <span class="gv-aide">Le compte garde ses autres comptabilités ; il devient administrateur de celle-ci.</span></div>
                </div>
                <label class="d-flex align-items-center gap-2 mt-3" style="font-size:13px;cursor:pointer"><input type="checkbox" name="creer_compte_selflow" value="1" @checked(old('creer_compte_selflow'))> Créer aussi l'entreprise sur SELFLOW (mêmes identifiants)</label>
            </div>
        </div>

        {{-- 4. Offre --}}
        <div class="gv-card">
            <div class="gv-card-tete"><div class="cre-etape"><span class="num">4</span><h3>Son offre</h3></div></div>
            <div class="gv-card-corps">
                @if(view()->exists('superadmin.abonnements.partials.choix_offre') && \App\Services\Abonnements\GestionAbonnements::disponible())
                    <p class="gv-sous mb-3">L'entreprise créée ici est indépendante : elle souscrit sa propre offre. L'offre et la périodicité fixent l'échéance ; passé ce jour, l'accès est coupé jusqu'au réabonnement.</p>
                    @includeIf('superadmin.abonnements.partials.styles')
                    @includeIf('superadmin.abonnements.partials.choix_offre', ['cible' => 'entreprise', 'prefixe' => 'creation'])
                @else
                    <div class="gv-alerte info mb-0"><i class="fa-solid fa-circle-info mt-1"></i><div>Le choix de l'offre apparaîtra ici avec le module Abonnements. En attendant, l'entreprise est créée sans abonnement.</div></div>
                @endif
            </div>
        </div>
    </div>

    <aside class="gv-card cre-resume">
        <div class="gv-card-tete"><h3>Ce qui sera créé</h3></div>
        <div class="gv-card-corps">
            <ul>
                <li><i class="fa-solid fa-circle-check"></i><span><b id="resNom">L'entreprise</b> et ses catégories de trésorerie (TFT)</span></li>
                <li><i class="fa-solid fa-circle-check"></i><span><b id="resEx">1</b> exercice(s) comptable(s) avec leurs journaux</span></li>
                <li><i class="fa-solid fa-circle-check"></i><span>Son administrateur, avec toutes les habilitations</span></li>
                <li><i class="fa-solid fa-circle-check"></i><span>Son offre d'abonnement</span></li>
            </ul>
            <button class="gv-btn gv-btn-primaire w-100 mt-3" style="justify-content:center"><i class="fa-solid fa-building-circle-check"></i> Créer l'entreprise</button>
        </div>
    </aside>
</form>

<template id="modeleExercice">
    <div class="cre-ex">
        <div class="gv-champ"><label class="gv-label">Début</label><input type="date" class="gv-input" data-champ="debut" autocomplete="off"></div>
        <div class="gv-champ"><label class="gv-label">Fin</label><input type="date" class="gv-input" data-champ="fin" autocomplete="off"></div>
        <span class="duree"></span>
        <button type="button" class="gv-ico rouge" title="Retirer cet exercice" data-retirer><i class="fa-solid fa-xmark"></i></button>
    </div>
</template>
@endsection

@push('gv-scripts')
<script>
(function () {
    const liste = document.getElementById('listeExercices');
    function renumeroter() {
        const lignes = [...liste.querySelectorAll('.cre-ex')];
        lignes.forEach((l, i) => {
            l.querySelectorAll('input[type=date]').forEach(inp => {
                const champ = inp.dataset.champ || (inp.name.includes('[fin]') ? 'fin' : 'debut');
                inp.dataset.champ = champ; inp.name = `exercices[${i}][${champ}]`;
            });
            const d = l.querySelector('[data-champ=debut]').value, f = l.querySelector('[data-champ=fin]').value;
            let txt = '';
            if (d && f) { const mois = Math.round((new Date(f) - new Date(d)) / (1000 * 3600 * 24 * 30.44)); txt = mois > 0 ? mois + ' mois' : 'dates à revoir'; }
            l.querySelector('.duree').textContent = txt;
            l.querySelector('[data-retirer]').style.visibility = lignes.length > 1 ? 'visible' : 'hidden';
        });
        document.getElementById('resEx').textContent = lignes.length;
    }
    document.getElementById('ajouterExercice').addEventListener('click', () => {
        const lignes = liste.querySelectorAll('.cre-ex');
        if (lignes.length >= 5) return;
        const n = document.getElementById('modeleExercice').content.cloneNode(true);
        const derniere = lignes[lignes.length - 1];
        const fin = derniere?.querySelector('[data-champ=fin], input[name$="[fin]"]')?.value;
        if (fin) {
            const d = new Date(fin); d.setDate(d.getDate() + 1);
            const f = new Date(d); f.setFullYear(f.getFullYear() + 1); f.setDate(f.getDate() - 1);
            n.querySelector('[data-champ=debut]').value = d.toISOString().slice(0, 10);
            n.querySelector('[data-champ=fin]').value = f.toISOString().slice(0, 10);
        }
        liste.appendChild(n); renumeroter();
    });
    liste.addEventListener('click', (e) => { const b = e.target.closest('[data-retirer]'); if (b) { b.closest('.cre-ex').remove(); renumeroter(); } });
    liste.addEventListener('input', renumeroter);
    renumeroter();

    document.querySelectorAll('input[name=admin_mode]').forEach(r => r.addEventListener('change', () => {
        const existant = document.querySelector('input[name=admin_mode]:checked').value === 'existant';
        document.getElementById('adminNouveau').hidden = existant;
        document.getElementById('adminExistant').hidden = !existant;
    }));
    const nom = document.querySelector('input[name=company_name]');
    const majNom = () => { document.getElementById('resNom').textContent = nom.value.trim() || "L'entreprise"; };
    nom.addEventListener('input', majNom); majNom();
})();
</script>
@endpush
