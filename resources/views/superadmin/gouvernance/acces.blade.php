@extends('superadmin.gouvernance.layout')

@push('styles')
<style>
    .acc-legende { display:flex; gap:16px; flex-wrap:wrap; font-size:12.5px; color:#475569; margin-bottom:14px; }
    .acc-legende span { display:flex; gap:6px; align-items:center; }
    .acc-actions { display:flex; gap:6px; justify-content:flex-end; flex-wrap:wrap; }
    .acc-motif { font-size:11.5px; color:#c2410c; margin-top:3px; max-width:260px; }
</style>
@endpush

@section('gv-contenu')
@php
    $badges = ['a_valider' => ['À valider', 'gv-b-violet'], 'actif' => ['Actif', 'gv-b-vert'], 'desactive' => ['Désactivé', 'gv-b-gris'], 'suspendu' => ['Suspendu', 'gv-b-orange'], 'revoque' => ['Révoqué', 'gv-b-rouge']];
@endphp

<div class="gv-bar">
    <p>Activer, désactiver, suspendre ou révoquer un accès, en un geste et toujours avec confirmation. Pour changer ce qu'un compte peut faire, modifiez ses habilitations.</p>
    <div class="gv-actions">
        @if(Route::has('superadmin.creation.utilisateur'))
            <a href="{{ route('superadmin.creation.utilisateur', ['onglet' => 'habilitations']) }}" class="gv-btn gv-btn-clair"><i class="fa-solid fa-user-shield"></i> Modifier des habilitations</a>
        @endif
    </div>
</div>

<div class="gv-kpis">
    @if(($kpi['a_valider'] ?? 0) > 0)<div class="gv-kpi violet"><i class="fa-solid fa-user-clock"></i><div><b>{{ $kpi['a_valider'] }}</b><small>Inscriptions à valider</small></div></div>@endif
    <div class="gv-kpi vert"><i class="fa-solid fa-circle-check"></i><div><b>{{ $kpi['actifs'] }}</b><small>Comptes actifs</small></div></div>
    <div class="gv-kpi"><i class="fa-solid fa-power-off"></i><div><b>{{ $kpi['desactives'] }}</b><small>Désactivés</small></div></div>
    <div class="gv-kpi orange"><i class="fa-solid fa-user-lock"></i><div><b>{{ $kpi['suspendus'] }}</b><small>Suspendus</small></div></div>
    <div class="gv-kpi rouge"><i class="fa-solid fa-ban"></i><div><b>{{ $kpi['revoques'] }}</b><small>Révoqués</small></div></div>
    <div class="gv-kpi violet"><i class="fa-solid fa-building-lock"></i><div><b>{{ $kpi['entreprises_bloquees'] }}</b><small>Entreprises bloquées</small></div></div>
</div>

<div class="gv-onglets">
    <a href="{{ route('superadmin.access') }}" class="{{ $onglet === 'comptes' ? 'on' : '' }}"><i class="fa-solid fa-users"></i> Comptes <span class="compte">{{ $comptes->count() }}</span></a>
    <a href="{{ route('superadmin.access', ['onglet' => 'entreprises']) }}" class="{{ $onglet === 'entreprises' ? 'on' : '' }}"><i class="fa-solid fa-building"></i> Entreprises <span class="compte">{{ $entreprises->count() }}</span></a>
</div>

<div class="acc-legende">
    @if($onglet === 'comptes')<span><span class="gv-badge gv-b-violet">À valider</span> inscription par Google en attente</span>@endif
    <span><span class="gv-badge gv-b-vert">Actif</span> se connecte normalement</span>
    <span><span class="gv-badge gv-b-gris">Désactivé</span> connexion refusée, rien n'est retiré</span>
    <span><span class="gv-badge gv-b-orange">Suspendu</span> bloqué avec un motif affiché</span>
    @if($onglet === 'comptes')<span><span class="gv-badge gv-b-rouge">Révoqué</span> plus aucun accès, saisies conservées</span>@endif
</div>

<div class="gv-card">
    <div class="gv-card-tete">
        <div class="gv-filtres">
            <input type="search" class="gv-input gv-recherche" id="accRecherche" placeholder="Rechercher…" autocomplete="off">
            <select class="gv-select" id="accStatut">
                <option value="">Tous les statuts</option>
                @foreach($badges as $k => [$l])@if($onglet === 'comptes' || !in_array($k, ['revoque', 'a_valider'], true))<option value="{{ $k }}">{{ $l }}</option>@endif @endforeach
            </select>
        </div>
        <small id="accCompte"></small>
    </div>
    <div class="gv-table-zone">
        @if($onglet === 'comptes')
        <table class="gv-table" id="accTable">
            <thead><tr><th>Compte</th><th>Comptabilités</th><th>Statut</th><th class="droite">Actions</th></tr></thead>
            <tbody>
            @forelse($comptes as $l)
                @php $u = $l['modele']; [$lib, $cls] = $badges[$l['statut']]; $nom = trim($u->name . ' ' . $u->last_name) ?: $u->email_adresse; $acts = []; foreach (['activer', 'desactiver', 'suspendre', 'revoquer'] as $a) { $acts[$a] = ['nom' => $nom, 'type' => 'compte', 'action' => $a, 'dossiers' => $l['dossiers']->count(), 'url' => route('superadmin.access.compte', [$u->id, $a])]; } @endphp
                <tr data-texte="{{ mb_strtolower($nom . ' ' . $u->email_adresse . ' ' . $l['dossiers']->implode(' ')) }}" data-statut="{{ $l['statut'] }}">
                    <td><div class="gv-personne"><span class="gv-avatar">{{ $u->initiales }}</span><div><div class="gv-nom">{{ $nom }}</div><div class="gv-sous">{{ $u->email_adresse }}</div></div></div></td>
                    <td class="gv-sous">{{ $l['dossiers']->take(3)->implode(', ') ?: 'Aucune' }}{{ $l['dossiers']->count() > 3 ? ' +' . ($l['dossiers']->count() - 3) : '' }}</td>
                    <td><span class="gv-badge {{ $cls }}">{{ $lib }}</span>@if($u->is_blocked && $u->block_reason)<div class="acc-motif">{{ $u->block_reason }}</div>@endif</td>
                    <td><div class="acc-actions">
                        @if($l['statut'] !== 'actif')
                            <button class="gv-btn gv-btn-clair gv-btn-sm" onclick='acces(@json($acts["activer"]))'><i class="fa-solid fa-play" style="color:#16a34a"></i> {{ $l['statut'] === 'a_valider' ? 'Valider' : 'Activer' }}</button>
                        @endif
                        @if($l['statut'] === 'actif')
                            <button class="gv-btn gv-btn-clair gv-btn-sm" onclick='acces(@json($acts["desactiver"]))'><i class="fa-solid fa-power-off"></i> Désactiver</button>
                        @endif
                        @if($l['statut'] !== 'suspendu')
                            <button class="gv-btn gv-btn-clair gv-btn-sm" onclick='acces(@json($acts["suspendre"]))'><i class="fa-solid fa-user-lock" style="color:#ea580c"></i> Suspendre</button>
                        @endif
                        @if($l['statut'] !== 'revoque')
                            <button class="gv-btn gv-btn-clair gv-btn-sm" onclick='acces(@json($acts["revoquer"]))'><i class="fa-solid fa-ban" style="color:#dc2626"></i> Révoquer</button>
                        @endif
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="4"><div class="gv-vide"><i class="fa-solid fa-users"></i>Aucun compte.</div></td></tr>
            @endforelse
            </tbody>
        </table>
        @else
        <table class="gv-table" id="accTable">
            <thead><tr><th>Entreprise</th><th class="centre">Membres</th><th>Statut</th><th class="droite">Actions</th></tr></thead>
            <tbody>
            @forelse($entreprises as $l)
                @php $c = $l['modele']; [$lib, $cls] = $badges[$l['statut']]; $acts = []; foreach (['activer', 'desactiver', 'suspendre'] as $a) { $acts[$a] = ['nom' => $c->company_name, 'type' => 'entreprise', 'action' => $a, 'membres' => $l['membres'], 'url' => route('superadmin.access.entreprise', [$c->id, $a])]; } @endphp
                <tr data-texte="{{ mb_strtolower($c->company_name) }}" data-statut="{{ $l['statut'] }}">
                    <td><div class="gv-nom">{{ $c->company_name }}</div><div class="gv-sous">{{ $c->juridique_form }}{{ $c->parent_company_id ? ' · filiale' : '' }}</div></td>
                    <td class="centre">{{ $l['membres'] }}</td>
                    <td><span class="gv-badge {{ $cls }}">{{ $lib }}</span>@if($c->is_blocked && $c->block_reason)<div class="acc-motif">{{ $c->block_reason }}</div>@endif</td>
                    <td><div class="acc-actions">
                        @if($l['statut'] !== 'actif')
                            <button class="gv-btn gv-btn-clair gv-btn-sm" onclick='acces(@json($acts["activer"]))'><i class="fa-solid fa-play" style="color:#16a34a"></i> Activer</button>
                        @endif
                        @if($l['statut'] === 'actif')
                            <button class="gv-btn gv-btn-clair gv-btn-sm" onclick='acces(@json($acts["desactiver"]))'><i class="fa-solid fa-power-off"></i> Désactiver</button>
                        @endif
                        @if($l['statut'] !== 'suspendu')
                            <button class="gv-btn gv-btn-clair gv-btn-sm" onclick='acces(@json($acts["suspendre"]))'><i class="fa-solid fa-lock" style="color:#ea580c"></i> Suspendre</button>
                        @endif
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="4"><div class="gv-vide"><i class="fa-solid fa-building"></i>Aucune entreprise.</div></td></tr>
            @endforelse
            </tbody>
        </table>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const filtrer = () => {
        const q = document.getElementById('accRecherche').value.trim().toLowerCase(), s = document.getElementById('accStatut').value;
        let n = 0;
        document.querySelectorAll('#accTable tbody tr[data-texte]').forEach(tr => { const ok = (!q || tr.dataset.texte.includes(q)) && (!s || tr.dataset.statut === s); tr.hidden = !ok; if (ok) n++; });
        document.getElementById('accCompte').textContent = n + ' ligne(s)';
    };
    ['accRecherche', 'accStatut'].forEach(id => document.getElementById(id).addEventListener('input', filtrer));
    filtrer();

    const motif = '<label class="gv-label mt-2">Motif (affiché à la connexion) *</label><textarea class="gv-textarea" name="motif" rows="2" required maxlength="255" placeholder="Ex. : impayé, enquête en cours…"></textarea>';
    const textes = {
        compte: {
            activer: { titre: 'Activer le compte de ', bouton: 'Activer', couleur: 'bleu', icone: 'fa-play', etapes: d => [{ texte: 'Le compte redevient actif et toute suspension est levée.' }, { texte: 'La personne retrouve les comptabilités auxquelles elle est encore rattachée.' }] },
            desactiver: { titre: 'Désactiver le compte de ', bouton: 'Désactiver', couleur: 'orange', icone: 'fa-power-off', etapes: d => [{ niveau: 'attention', texte: 'La connexion est refusée tant que le compte reste désactivé.' }, { texte: 'Ses affectations, habilitations et saisies sont conservées : la réactivation rend tout.' }] },
            suspendre: { titre: 'Suspendre le compte de ', bouton: 'Suspendre', couleur: 'orange', icone: 'fa-user-lock', champs: motif, etapes: d => [{ niveau: 'attention', texte: 'Le compte est bloqué ; le motif lui est affiché à la connexion.' }, { texte: 'Rien n\'est retiré : levez la suspension avec « Activer ».' }] },
            revoquer: { titre: 'Révoquer les accès de ', bouton: 'Révoquer', couleur: 'rouge', icone: 'fa-ban', etapes: d => [{ niveau: 'danger', texte: `Ses ${d.dossiers} accès à des comptabilités sont retirés (affectations supprimées).` }, { niveau: 'danger', texte: 'Ses jetons d\'API sont supprimés et le compte est désactivé.' }, { texte: 'Ses écritures et autres saisies restent en place : rien n\'est supprimé de la comptabilité.' }] },
        },
        entreprise: {
            activer: { titre: 'Activer « ', bouton: 'Activer', couleur: 'bleu', icone: 'fa-play', etapes: d => [{ texte: 'L\'entreprise et ses filiales redeviennent actives, suspension levée.' }, { texte: 'Les comptes rattachés à l\'entreprise sont réactivés.' }] },
            desactiver: { titre: 'Désactiver « ', bouton: 'Désactiver', couleur: 'orange', icone: 'fa-power-off', etapes: d => [{ niveau: 'attention', texte: 'L\'entreprise et ses filiales sont désactivées.' }, { niveau: 'attention', texte: 'Les comptes qui lui sont rattachés sont désactivés.' }, { texte: 'Aucune donnée n\'est supprimée.' }] },
            suspendre: { titre: 'Suspendre « ', bouton: 'Suspendre', couleur: 'orange', icone: 'fa-lock', champs: motif, etapes: d => [{ niveau: 'attention', texte: 'L\'entreprise et ses filiales sont suspendues, motif affiché.' }, { niveau: 'attention', texte: 'Les comptes qui lui sont rattachés sont suspendus avec le même motif.' }, { texte: 'Aucune donnée n\'est supprimée.' }] },
        },
    };
    window.acces = function (d) {
        const t = textes[d.type][d.action];
        GV.confirmer({
            titre: t.titre + d.nom + (d.type === 'entreprise' ? ' »' : ''),
            texte: 'Voici ce que ce geste entraîne.',
            etapes: t.etapes(d), champs: t.champs, action: d.url, methode: 'POST',
            bouton: t.bouton, couleur: t.couleur, icone: t.icone,
        });
    };
})();
</script>
@endpush
