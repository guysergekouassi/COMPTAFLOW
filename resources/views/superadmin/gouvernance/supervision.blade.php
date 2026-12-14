@extends('superadmin.gouvernance.layout')

@push('gv-styles')
<style>
    .sup-grille { display:grid; grid-template-columns:repeat(auto-fill,minmax(340px,1fr)); gap:16px; }
    .sup-carte { background:#fff; border:1px solid #e5eaf2; border-radius:16px; padding:16px; box-shadow:0 10px 30px -24px rgba(15,23,42,.45); display:flex; flex-direction:column; gap:12px; }
    .sup-carte .tete { display:flex; gap:12px; align-items:center; }
    .sup-carte .tete .gv-avatar { width:44px; height:44px; font-size:14px; background:linear-gradient(135deg,#7c3aed,#1e40af); }
    .sup-puces { display:flex; flex-wrap:wrap; gap:6px; }
    .sup-puces span { background:#eff6ff; color:#1e40af; border-radius:8px; padding:3px 8px; font-size:11.5px; font-weight:700; }
    .sup-pied { display:flex; justify-content:space-between; align-items:center; border-top:1px solid #f1f5f9; padding-top:10px; }
    .sup-espaces { display:grid; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:10px; }
    .sup-espace { display:flex; gap:10px; align-items:flex-start; border:1.5px solid #dbe3ee; border-radius:12px; padding:10px 12px; cursor:pointer; margin:0; }
    .sup-espace:has(input:checked) { border-color:#2563eb; background:#eff6ff; }
    .sup-espace i { color:#2563eb; width:18px; text-align:center; margin-top:3px; }
    .sup-espace b { font-size:13.5px; display:block; }
    .sup-espace small { font-size:12px; color:#64748b; }
    .sup-espace input { margin-top:4px; accent-color:#1e40af; }
    .sup-principal { display:flex; gap:12px; align-items:center; background:linear-gradient(90deg,#eff6ff,#fff); border:1px solid #bfdbfe; border-radius:14px; padding:12px 16px; margin-bottom:18px; font-size:13px; }
</style>
@endpush

@section('contenu')
<div class="gv-bar">
    <p>Les super admins secondaires sont des super admins aux droits limités : ils ne supervisent pas une entreprise, ils reçoivent des espaces de la console. Tout le reste leur est refusé, y compris cette page.</p>
    <div class="gv-actions"><button type="button" class="gv-btn gv-btn-primaire" onclick="ouvrirSecondaire(null)"><i class="fa-solid fa-user-shield"></i> Nouveau super admin secondaire</button></div>
</div>

<div class="sup-principal">
    <i class="fa-solid fa-crown" style="color:#ca8a04;font-size:18px"></i>
    <div>Super admin principal : <b>{{ $principaux->map(fn ($p) => trim($p->name . ' ' . $p->last_name) . ' (' . $p->email_adresse . ')')->implode(', ') }}</b> — accès complet, non délégable.</div>
</div>

@if($admins->isEmpty())
    <div class="gv-card"><div class="gv-vide"><i class="fa-solid fa-user-shield"></i>Aucun super admin secondaire pour l'instant.<br>
        <button type="button" class="gv-btn gv-btn-primaire mt-3" onclick="ouvrirSecondaire(null)"><i class="fa-solid fa-plus"></i> Créer le premier</button></div></div>
@else
    <div class="sup-grille">
        @foreach($admins as $a)
            @php
                $siens = \App\Support\DroitsSuperAdmin::espacesDe($a);
                $donnees = ['id' => $a->id, 'prenom' => $a->name, 'nom' => $a->last_name, 'courriel' => $a->email_adresse, 'is_active' => (bool) $a->is_active, 'espaces' => $siens, 'action' => route('superadmin.secondary.update', $a->id)];
            @endphp
            <div class="sup-carte">
                <div class="tete">
                    <span class="gv-avatar">{{ $a->initiales }}</span>
                    <div style="min-width:0"><div class="gv-nom">{{ trim($a->name . ' ' . $a->last_name) }}</div><div class="gv-sous">{{ $a->email_adresse }}</div></div>
                    <span class="gv-badge {{ $a->is_active ? 'gv-b-vert' : 'gv-b-gris' }}" style="margin-left:auto">{{ $a->is_active ? 'Actif' : 'Désactivé' }}</span>
                </div>
                <div>
                    <div class="gv-label">{{ count($siens) }} espace(s) confié(s)</div>
                    <div class="sup-puces">@forelse($siens as $cle)<span>{{ \App\Support\DroitsSuperAdmin::libelle($cle) }}</span>@empty<span style="background:#fef2f2;color:#b91c1c">Aucun : tableau de bord seulement</span>@endforelse</div>
                </div>
                <div class="sup-pied">
                    <span class="gv-sous">Créé le {{ optional($a->created_at)->format('d/m/Y') }}</span>
                    <div class="gv-cellule-actions">
                        <button type="button" class="gv-ico" title="Modifier" onclick='ouvrirSecondaire(@json($donnees))'><i class="fa-solid fa-pen"></i></button>
                        <button type="button" class="gv-ico rouge" title="Supprimer" onclick="GV.supprimer('{{ route('superadmin.secondary.apercu_suppression', $a->id) }}', '{{ route('superadmin.secondary.destroy', $a->id) }}', 'Supprimer')"><i class="fa-solid fa-trash-can"></i></button>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif

<div class="gv-modal" id="modalSecondaire" aria-modal="true" role="dialog">
    <form class="gv-modal-boite" method="POST" data-gv-ajax autocomplete="off" id="formSecondaire">
        @csrf
        <input type="hidden" name="_method" value="POST" id="supMethode">
        <input type="text" name="leurre_identifiant" tabindex="-1" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px" autocomplete="username">
        <input type="password" name="leurre_secret" tabindex="-1" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px" autocomplete="current-password">
        <div class="gv-modal-tete"><div><h4 id="supTitre">Nouveau super admin secondaire</h4><small>Identité, connexion et espaces confiés.</small></div><button type="button" class="gv-fermer" data-gv-fermer>&times;</button></div>
        <div class="gv-modal-corps">
            <div class="gv-erreurs-globales"></div>
            <div class="gv-section-titre"><i class="fa-solid fa-id-card"></i> Identité et connexion</div>
            <div class="gv-grille-3 mb-4">
                <div class="gv-champ"><label class="gv-label">Prénom *</label><input class="gv-input" name="prenom" autocomplete="off"></div>
                <div class="gv-champ"><label class="gv-label">Nom</label><input class="gv-input" name="nom" autocomplete="off"></div>
                <div class="gv-champ"><label class="gv-label">Email de connexion *</label><input class="gv-input" name="courriel" autocomplete="off" spellcheck="false" readonly onfocus="this.removeAttribute('readonly')"></div>
                <div class="gv-champ"><label class="gv-label" id="supSecretLabel">Mot de passe *</label><input class="gv-input" type="password" name="secret" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')">
                    <span class="gv-aide">10 caractères au moins, lettres et chiffres.</span></div>
                <div class="gv-champ"><label class="gv-label">Confirmer le mot de passe</label><input class="gv-input" type="password" name="secret_confirmation" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')"></div>
                <div class="gv-champ" id="supActifBloc" style="align-self:end"><label class="d-flex gap-2 align-items-center" style="font-size:13.5px;font-weight:600;cursor:pointer"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1"> Compte actif</label></div>
            </div>
            <div class="gv-section-titre"><i class="fa-solid fa-key"></i> Espaces confiés</div>
            <div class="gvh-outils d-flex gap-2 mb-2">
                <button type="button" class="gv-btn gv-btn-clair gv-btn-sm" onclick="document.querySelectorAll('#formSecondaire input[name=&quot;espaces[]&quot;]').forEach(c => c.checked = true)">Tout cocher</button>
                <button type="button" class="gv-btn gv-btn-clair gv-btn-sm" onclick="document.querySelectorAll('#formSecondaire input[name=&quot;espaces[]&quot;]').forEach(c => c.checked = false)">Tout décocher</button>
            </div>
            <div class="sup-espaces" data-erreur-pour="espaces">
                @foreach($espaces as $cle => [$libelle, $description, $icone])
                    <label class="sup-espace"><input type="checkbox" name="espaces[]" value="{{ $cle }}"><i class="fa-solid {{ $icone }}"></i><span><b>{{ $libelle }}</b><small>{{ $description }}</small></span></label>
                @endforeach
            </div>
            <div class="gv-alerte info mt-3 mb-0"><i class="fa-solid fa-circle-info mt-1"></i><div>Toujours accessibles : le tableau de bord, les notifications et son propre mot de passe. Jamais délégable : la Supervision interne.</div></div>
        </div>
        <div class="gv-modal-pied">
            <button type="button" class="gv-btn gv-btn-clair" data-gv-fermer>Annuler</button>
            <button type="submit" class="gv-btn gv-btn-primaire"><i class="fa-solid fa-floppy-disk"></i> <span id="supBouton">Créer</span></button>
        </div>
    </form>
</div>
@endsection

@push('gv-scripts')
<script>
(function () {
    const f = document.getElementById('formSecondaire');
    window.ouvrirSecondaire = function (d) {
        f.reset(); f.querySelectorAll('.gv-erreur').forEach(n => n.remove());
        const nouveau = !d;
        f.action = nouveau ? @json(route('superadmin.secondary.store')) : d.action;
        document.getElementById('supMethode').value = nouveau ? 'POST' : 'PUT';
        document.getElementById('supTitre').textContent = nouveau ? 'Nouveau super admin secondaire' : 'Modifier ' + [d.prenom, d.nom].filter(Boolean).join(' ');
        document.getElementById('supBouton').textContent = nouveau ? 'Créer' : 'Enregistrer';
        document.getElementById('supSecretLabel').textContent = nouveau ? 'Mot de passe *' : 'Nouveau mot de passe';
        document.getElementById('supActifBloc').hidden = nouveau;
        if (!nouveau) {
            f.elements.prenom.value = d.prenom || ''; f.elements.nom.value = d.nom || ''; f.elements.courriel.value = d.courriel || '';
            f.querySelector('input[type=checkbox][name=is_active]').checked = d.is_active;
            f.querySelectorAll('input[name="espaces[]"]').forEach(c => c.checked = d.espaces.includes(c.value));
        }
        GV.ouvrir('modalSecondaire');
    };
    if (@json($nouveau)) ouvrirSecondaire(null);
})();
</script>
@endpush
