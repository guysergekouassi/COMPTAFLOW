<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">
@include('components.head')
<style>
body, .layout-page { background:#f5f7fb !important; }
.sia { --bleu:#1e40af; --bleu2:#2563eb; --bord:#e5eaf2; --gris:#64748b; --encre:#0f172a; }
.sia-hero { background:linear-gradient(110deg,#edf4ff,#fff); border:1px solid #dce8fb; border-radius:16px; padding:22px 24px; display:flex; flex-wrap:wrap; gap:16px; align-items:center; justify-content:space-between; margin-bottom:16px; box-shadow:0 8px 24px rgba(28,67,130,.06); }
.content-wrapper .sia-hero > * { width:auto !important; }
.sia-hero h3 { margin:6px 0 4px; font-weight:800; color:var(--encre); font-size:21px; }
.sia-hero p { margin:0; color:var(--gris); font-size:13.5px; max-width:640px; }
.sia-etiquette { display:inline-block; font-size:11px; font-weight:800; letter-spacing:.05em; color:var(--bleu); background:#e8effc; border-radius:6px; padding:3px 8px; }
.sia-stats { display:flex; flex-wrap:wrap; gap:10px; }
.content-wrapper .sia-stats > * { width:auto !important; }
.sia-stat { background:#fff; border:1px solid var(--bord); border-radius:12px; padding:10px 16px; min-width:140px; }
.sia-stat span { display:block; font-size:12px; color:var(--gris); }
.sia-stat strong { font-size:22px; color:#173f86; }
.sia-nav { position:sticky; top:0; z-index:5; display:flex; flex-wrap:wrap; gap:6px; background:#f5f7fb; padding:8px 0 10px; margin-bottom:6px; }
.content-wrapper .sia-nav > * { width:auto !important; }
.sia-nav a { border:1px solid var(--bord); background:#fff; color:#334155; font-weight:700; font-size:13px; padding:7px 14px; border-radius:10px; text-decoration:none; }
.sia-nav a:hover { color:var(--bleu); border-color:#bcd0f7; }
.sia-section { background:#fff; border:1px solid var(--bord); border-radius:16px; padding:20px 22px; margin-bottom:18px; box-shadow:0 4px 14px rgba(28,67,130,.04); scroll-margin-top:60px; }
.sia-section-titre { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:flex-end; gap:10px; margin-bottom:14px; }
.content-wrapper .sia-section-titre > * { width:auto !important; }
.sia-section-titre h4 { margin:0; font-size:16.5px; font-weight:800; color:var(--encre); }
.sia-section-titre p { margin:3px 0 0; font-size:12.5px; color:var(--gris); max-width:760px; }
.sia-grille { display:grid; grid-template-columns:340px minmax(0,1fr); gap:18px; align-items:start; }
@media (max-width:1100px){ .sia-grille { grid-template-columns:minmax(0,1fr); } }
.sia-form-carte { background:#f8fafd; border:1px solid var(--bord); border-radius:14px; padding:16px; }
.sia-form-carte h5 { font-size:14px; font-weight:800; color:var(--encre); margin:0 0 12px; }
.sia label { font-size:12px; font-weight:700; color:#475569; margin-bottom:4px; }
.sia .form-control, .sia .form-select { border-radius:10px; font-size:13px; border-color:#dbe3ee; }
.sia .form-control:focus, .sia .form-select:focus { border-color:var(--bleu2); box-shadow:0 0 0 3px rgba(37,99,235,.12); }
.sia-ligne2 { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
.sia-aide { font-size:11.5px; color:var(--gris); margin-top:4px; }
.sia-btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; border-radius:10px; font-weight:700; font-size:13px; padding:8px 14px; border:1px solid var(--bleu); background:var(--bleu); color:#fff; cursor:pointer; text-decoration:none; }
.sia-btn:hover { background:#1e3a8a; color:#fff; }
.sia-btn.vide { background:#fff; color:var(--bleu); }
.sia-btn.vide:hover { background:#eff4ff; }
.sia-btn.danger { background:#fff; color:#b91c1c; border-color:#fecaca; }
.sia-btn.danger:hover { background:#fef2f2; }
.sia-btn.petit { padding:5px 10px; font-size:12px; }
.sia-modele { border:1px solid var(--bord); border-radius:14px; padding:14px 16px; margin-bottom:10px; background:#fff; }
.sia-modele.indispo { background:#fafbfc; }
.sia-modele-tete { display:flex; flex-wrap:wrap; gap:10px; align-items:flex-start; justify-content:space-between; }
.content-wrapper .sia-modele-tete > * { width:auto !important; }
.sia-modele-nom { font-weight:800; color:var(--encre); font-size:14.5px; }
.sia-modele-id { font-size:12px; color:var(--gris); margin-top:2px; }
.sia-modele-id code { color:#1e3a8a; background:#eef3ff; padding:1px 6px; border-radius:5px; }
.sia-meta { display:flex; flex-wrap:wrap; gap:6px 14px; font-size:12px; color:#475569; margin-top:8px; }
.sia-pastille { display:inline-flex; align-items:center; gap:5px; font-size:11.5px; font-weight:700; border-radius:20px; padding:3px 10px; }
.sia-pastille.ok { background:#e7f6ec; color:#166534; }
.sia-pastille.off { background:#eef1f5; color:#475569; }
.sia-pastille.alerte { background:#fff4e5; color:#9a3412; }
.sia-actions { display:flex; flex-wrap:wrap; gap:6px; margin-top:10px; }
.content-wrapper .sia-actions > * { width:auto !important; }
.sia-modele details summary { list-style:none; cursor:pointer; }
.sia-modele details summary::-webkit-details-marker { display:none; }
.sia-edition { margin-top:12px; border-top:1px dashed var(--bord); padding-top:12px; display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:10px; }
@media (max-width:900px){ .sia-edition { grid-template-columns:1fr 1fr; } }
.sia-vide { text-align:center; color:var(--gris); padding:28px; border:1px dashed #cfd8e6; border-radius:14px; background:#fbfcfe; font-size:13px; }
.sia-chips { display:flex; flex-wrap:wrap; gap:8px; }
.content-wrapper .sia-chips > * { width:auto !important; }
.sia-chip { display:flex; align-items:center; gap:10px; border:1px solid #cfe0fb; background:#f3f7ff; border-radius:12px; padding:9px 14px; }
.sia-chip i { color:var(--bleu2); }
.sia-chip b { color:var(--encre); font-size:13px; }
.sia-chip small { color:var(--gris); font-size:11.5px; display:block; }
.sia-filtre { max-width:320px; }
.sia-table { width:100%; border-collapse:separate; border-spacing:0; font-size:13px; }
.sia-table th { font-size:11px; text-transform:uppercase; letter-spacing:.04em; color:var(--gris); font-weight:800; padding:8px 10px; border-bottom:1px solid var(--bord); background:#f8fafd; white-space:nowrap; }
.sia-table td { padding:10px; border-bottom:1px solid #eef2f7; vertical-align:top; }
.sia-table tr:hover td { background:#fbfdff; }
.sia-table tr.sia-cible td { background:#f0f6ff; }
.sia-entreprise { font-weight:700; color:var(--encre); }
.sia-entreprise small { display:block; color:var(--gris); font-weight:500; font-size:11.5px; }
.sia-quota { display:flex; gap:6px; }
.content-wrapper .sia-quota > * { width:auto !important; }
.sia-quota select { width:150px !important; }
.sia-quota input { width:120px !important; }
.sia-conso { font-size:11.5px; color:#475569; margin-top:6px; min-width:180px; }
.sia-barre { height:6px; border-radius:4px; background:#e2e8f0; overflow:hidden; margin-top:4px; }
.sia-barre span { display:block; height:100%; border-radius:4px; background:var(--bleu2); }
.sia-barre span.plein { background:#dc2626; }
.sia-switch { display:flex; align-items:center; gap:8px; white-space:nowrap; }
.content-wrapper .sia-switch > * { width:auto !important; }
.sia-switch.form-switch { padding-left:0; }
.sia .sia-switch .form-check-input { flex:0 0 2.4em; width:2.4em !important; min-width:2.4em; height:1.25em; margin:0 !important; float:none; cursor:pointer; }
.sia-consignes-ligne summary { cursor:pointer; color:var(--bleu); font-size:12px; font-weight:700; }
.sia-consignes-ligne textarea { margin-top:6px; min-width:260px; font-size:12.5px; }
.sia-defaut { background:#f8fafd; border:1px solid var(--bord); border-radius:12px; padding:10px 14px; margin-top:10px; }
.sia-defaut summary { cursor:pointer; font-weight:700; font-size:13px; color:#334155; }
.sia-defaut pre { white-space:pre-wrap; font-size:12px; color:#334155; background:#fff; border:1px solid var(--bord); border-radius:10px; padding:12px; margin:10px 0 0; max-height:320px; overflow:auto; font-family:inherit; }
.sia-ordre { display:flex; flex-wrap:wrap; gap:8px; align-items:center; font-size:12.5px; color:#334155; margin-bottom:12px; }
.content-wrapper .sia-ordre > * { width:auto !important; }
.sia-ordre span { background:#eef3ff; color:#1e3a8a; border-radius:8px; padding:4px 10px; font-weight:700; }
</style>
<body>
<div class="layout-wrapper layout-content-navbar"><div class="layout-container">
@include('components.sidebar')
<div class="layout-page">
@include('components.header', ['page_title' => 'Intelligence <span class="text-gradient" style="background:linear-gradient(135deg,#1e40af,#1e3a8a);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">artificielle</span>'])
<div class="content-wrapper"><div class="container-xxl flex-grow-1 container-p-y sia">

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

@php
    $disponibles = $credentials->where('is_active', true);
    $avecIa = $liens->filter(fn ($l) => $l->actif && $l->credential && $l->credential->is_active)->count();
@endphp

<div class="sia-hero">
    <div>
        <span class="sia-etiquette">SUPER ADMIN · IA</span>
        <h3>Intelligence artificielle</h3>
        <p>Ajoutez vos fournisseurs, modèles et clés API sans toucher au code, puis choisissez quelles entreprises ont accès à l'IA, avec quel modèle, quel quota et quelles consignes. Par défaut, une entreprise n'a pas d'IA.</p>
    </div>
    <div class="sia-stats">
        <div class="sia-stat"><span>Modèles disponibles</span><strong>{{ $disponibles->count() }}</strong></div>
        <div class="sia-stat"><span>Entreprises avec IA</span><strong>{{ $avecIa }}</strong></div>
        <div class="sia-stat"><span>Entreprises sans IA</span><strong>{{ $companies->count() - $avecIa }}</strong></div>
    </div>
</div>

<nav class="sia-nav">
    <a href="#modeles"><i class="fa-solid fa-key me-1"></i>1. Modèles & clés</a>
    <a href="#actives"><i class="fa-solid fa-circle-check me-1"></i>2. Modèles activés</a>
    <a href="#entreprises"><i class="fa-solid fa-building me-1"></i>3. Entreprises & IA</a>
    <a href="#consignes"><i class="fa-solid fa-list-check me-1"></i>4. Consignes</a>
</nav>

{{-- 1. MODÈLES & CLÉS --}}
<section class="sia-section" id="modeles">
    <div class="sia-section-titre">
        <div><h4>1. Fournisseurs, modèles et clés API</h4>
        <p>Chaque ligne associe un fournisseur, l'identifiant exact du modèle et sa clé API. Les clés sont chiffrées en base et ne sont jamais réaffichées ; laisser le champ vide en modification conserve la clé. Les prix servent au calcul du coût (FCFA par million de jetons).</p></div>
    </div>
    <div class="sia-grille">
        <form class="sia-form-carte" method="POST" action="{{ route('superadmin.ai-credentials.store') }}">@csrf
            <h5><i class="fa-solid fa-plus me-1 text-primary"></i>Ajouter un modèle</h5>
            <div class="mb-2"><label for="n-provider">Fournisseur</label>
                <input id="n-provider" name="provider" class="form-control" list="sia-fournisseurs" value="{{ old('provider') }}" placeholder="Choisir ou saisir un fournisseur" required>
                <datalist id="sia-fournisseurs">@foreach($fournisseurs as $f)<option value="{{ $f }}">@endforeach</datalist></div>
            <div class="mb-2"><label for="n-model">Identifiant exact du modèle</label>
                <input id="n-model" name="model" class="form-control" value="{{ old('model') }}" placeholder="Tel que l'indique le fournisseur" required></div>
            <div class="mb-2"><label for="n-libelle">Libellé affiché aux utilisateurs</label>
                <input id="n-libelle" name="libelle" class="form-control" value="{{ old('libelle') }}" placeholder="Ex. ComptaFlow IA Pro">
                <div class="sia-aide">Visible en pied du chat. À défaut : fournisseur · modèle.</div></div>
            <div class="mb-2"><label for="n-cle">Clé API</label>
                <input id="n-cle" name="api_key" type="password" class="form-control" autocomplete="new-password" placeholder="Saisir la clé API" required></div>
            <div class="mb-2"><label for="n-nomcle">Nom de la clé <span class="fw-normal text-muted">(facultatif)</span></label>
                <input id="n-nomcle" name="nom_cle" class="form-control" value="{{ old('nom_cle') }}" placeholder="Ex. Clé principale, Clé client X"></div>
            <div class="sia-ligne2 mb-2">
                <div><label for="n-pe">Prix entrée</label><input id="n-pe" name="prix_entree" type="number" step="0.0001" min="0" class="form-control" value="{{ old('prix_entree', 0) }}"></div>
                <div><label for="n-ps">Prix sortie</label><input id="n-ps" name="prix_sortie" type="number" step="0.0001" min="0" class="form-control" value="{{ old('prix_sortie', 0) }}"></div>
            </div>
            <div class="sia-aide mb-2">FCFA par million de jetons envoyés (entrée) et reçus (sortie).</div>
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="n-dispo" checked><label class="form-check-label" for="n-dispo">Disponible pour les entreprises</label></div>
            <button class="sia-btn w-100" type="submit"><i class="fa-solid fa-shield-halved"></i>Enregistrer le modèle</button>
        </form>

        <div>
            @forelse($credentials as $c)
                <div class="sia-modele {{ $c->is_active ? '' : 'indispo' }}" id="modele-{{ $c->id }}">
                    <div class="sia-modele-tete">
                        <div>
                            <div class="sia-modele-nom">{{ $c->libelleAffiche() }}</div>
                            <div class="sia-modele-id">{{ $c->provider }} · <code>{{ $c->model }}</code>@if($c->nom_cle) · {{ $c->nom_cle }}@endif</div>
                        </div>
                        <span class="sia-pastille {{ $c->is_active ? 'ok' : 'off' }}"><i class="fa-solid {{ $c->is_active ? 'fa-circle-check' : 'fa-circle-pause' }}"></i>{{ $c->is_active ? 'Disponible' : 'Indisponible' }}</span>
                    </div>
                    <div class="sia-meta">
                        <span><i class="fa-solid fa-key me-1"></i>Clé chiffrée enregistrée</span>
                        <span><i class="fa-solid fa-coins me-1"></i>{{ rtrim(rtrim(number_format($c->prix_entree, 4, ',', ' '), '0'), ',') }} / {{ rtrim(rtrim(number_format($c->prix_sortie, 4, ',', ' '), '0'), ',') }} FCFA par M jetons</span>
                        <span><i class="fa-solid fa-building me-1"></i>{{ $c->entreprises_actives_count }} entreprise(s)</span>
                        <span><i class="fa-regular fa-clock me-1"></i>{{ $c->updated_at?->format('d/m/Y H:i') }}</span>
                    </div>
                    @if($c->notes)<div class="sia-aide">{{ $c->notes }}</div>@endif
                    <details @if($errors->any() && old('_modele') == $c->id) open @endif>
                        <summary class="sia-actions">
                            <span class="sia-btn vide petit"><i class="fa-solid fa-pen"></i>Modifier</span>
                            <button type="button" class="sia-btn vide petit" onclick="event.preventDefault();siaTester(this,'{{ route('superadmin.ai-credentials.test', $c) }}')"><i class="fa-solid fa-plug"></i>Tester</button>
                            <button type="submit" form="sia-toggle-{{ $c->id }}" class="sia-btn vide petit" onclick="event.stopPropagation()">{{ $c->is_active ? 'Rendre indisponible' : 'Rendre disponible' }}</button>
                            <button type="submit" form="sia-suppr-{{ $c->id }}" class="sia-btn danger petit" onclick="event.stopPropagation();return confirm('Supprimer ce modèle ? Les entreprises qui l\'utilisent n\'auront plus d\'IA.')"><i class="fa-solid fa-trash"></i></button>
                        </summary>
                        <form method="POST" action="{{ route('superadmin.ai-credentials.update', $c) }}" class="sia-edition">@csrf @method('PUT')
                            <input type="hidden" name="_modele" value="{{ $c->id }}">
                            <div><label>Fournisseur</label><input name="provider" class="form-control" list="sia-fournisseurs" value="{{ $c->provider }}" required></div>
                            <div><label>Identifiant du modèle</label><input name="model" class="form-control" value="{{ $c->model }}" required></div>
                            <div><label>Libellé affiché</label><input name="libelle" class="form-control" value="{{ $c->libelle }}"></div>
                            <div><label>Nom de la clé</label><input name="nom_cle" class="form-control" value="{{ $c->nom_cle }}"></div>
                            <div><label>Nouvelle clé API</label><input name="api_key" type="password" class="form-control" autocomplete="new-password" placeholder="Vide = conserver"></div>
                            <div><label>Prix entrée</label><input name="prix_entree" type="number" step="0.0001" min="0" class="form-control" value="{{ $c->prix_entree }}"></div>
                            <div><label>Prix sortie</label><input name="prix_sortie" type="number" step="0.0001" min="0" class="form-control" value="{{ $c->prix_sortie }}"></div>
                            <div class="d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="d-{{ $c->id }}" @checked($c->is_active)><label class="form-check-label" for="d-{{ $c->id }}">Disponible</label></div></div>
                            <div style="grid-column:1/-1"><label>Notes</label><input name="notes" class="form-control" value="{{ $c->notes }}" placeholder="Usage, environnement, remarques"></div>
                            <div style="grid-column:1/-1"><button class="sia-btn" type="submit"><i class="fa-solid fa-floppy-disk"></i>Enregistrer les modifications</button></div>
                        </form>
                    </details>
                    <form id="sia-toggle-{{ $c->id }}" method="POST" action="{{ route('superadmin.ai-credentials.toggle', $c) }}" class="d-none">@csrf</form>
                    <form id="sia-suppr-{{ $c->id }}" method="POST" action="{{ route('superadmin.ai-credentials.delete', $c) }}" class="d-none">@csrf @method('DELETE')</form>
                </div>
            @empty
                <div class="sia-vide"><i class="fa-solid fa-key fa-lg d-block mb-2 text-primary"></i>Aucun modèle enregistré. Ajoutez un fournisseur, l'identifiant du modèle et sa clé API à gauche.</div>
            @endforelse
        </div>
    </div>
</section>

{{-- 2. MODÈLES ACTIVÉS --}}
<section class="sia-section" id="actives">
    <div class="sia-section-titre"><div><h4>2. Modèles activés</h4><p>Modèles disponibles, attribuables aux entreprises.</p></div></div>
    @if($disponibles->isEmpty())
        <div class="sia-vide">Aucun modèle disponible : aucune entreprise ne peut utiliser l'IA.</div>
    @else
        <div class="sia-chips">
            @foreach($disponibles as $c)
                <div class="sia-chip"><i class="fa-solid fa-microchip"></i><div><b>{{ $c->libelleAffiche() }}</b><small>{{ $c->provider }} · {{ $c->model }}@if($c->nom_cle) · {{ $c->nom_cle }}@endif · {{ $c->entreprises_actives_count }} entreprise(s)</small></div></div>
            @endforeach
        </div>
    @endif
</section>

{{-- 3. ENTREPRISES --}}
<section class="sia-section" id="entreprises">
    <div class="sia-section-titre">
        <div><h4>3. Entreprises liées à l'IA</h4>
        <p>Activez l'IA entreprise par entreprise, choisissez son modèle (et donc sa clé) et fixez un plafond mensuel qu'elle ne pourra pas dépasser. Une entreprise sans IA voit les menus IA grisés et un message « Abonnement supérieur requis ».</p></div>
        <input type="search" id="sia-filtre" class="form-control sia-filtre" placeholder="Rechercher une entreprise…">
    </div>
    <div class="table-responsive">
    <table class="sia-table">
        <thead><tr><th>Entreprise</th><th>IA</th><th>Modèle utilisé</th><th>Quota mensuel</th><th>Consignes propres</th><th></th></tr></thead>
        <tbody>
        @forelse($companies as $co)
            @php $lien = $liens->get($co->id); $quota = $quotas->get($co->id); @endphp
            <tr id="entreprise-{{ $co->id }}" data-sia-ligne data-recherche="{{ mb_strtolower($co->company_name) }}">
                <td class="sia-entreprise">{{ $co->company_name }}<small>{{ $co->pack ? 'Forfait '.$co->pack : 'Forfait non renseigné' }}</small>
                    @if($lien && $lien->actif && (!$lien->credential || !$lien->credential->is_active))
                        <span class="sia-pastille alerte mt-1"><i class="fa-solid fa-triangle-exclamation"></i>Modèle indisponible</span>
                    @endif
                </td>
                <td>
                    <div class="sia-switch form-check form-switch m-0">
                        <input class="form-check-input" type="checkbox" role="switch" name="actif" value="1" form="sia-e-{{ $co->id }}" id="sia-actif-{{ $co->id }}" @checked($lien?->actif)>
                        <label class="form-check-label small" for="sia-actif-{{ $co->id }}">{{ $lien?->actif ? 'Activée' : 'Désactivée' }}</label>
                    </div>
                </td>
                <td>
                    <select name="ai_provider_credential_id" form="sia-e-{{ $co->id }}" class="form-select form-select-sm" style="min-width:200px">
                        <option value="">— Aucun modèle —</option>
                        @foreach($credentials as $c)
                            @if($c->is_active || $lien?->ai_provider_credential_id === $c->id)
                                <option value="{{ $c->id }}" @selected($lien?->ai_provider_credential_id === $c->id)>{{ $c->libelleAffiche() }}{{ $c->nom_cle ? ' — '.$c->nom_cle : '' }}{{ $c->is_active ? '' : ' (indisponible)' }}</option>
                            @endif
                        @endforeach
                    </select>
                </td>
                <td>
                    <div class="sia-quota">
                        <select name="quota_type" form="sia-e-{{ $co->id }}" class="form-select form-select-sm">
                            <option value="">Sans plafond</option>
                            @foreach(\App\Models\IaEntreprise::QUOTA_TYPES as $k => $v)<option value="{{ $k }}" @selected($lien?->quota_type === $k)>{{ $v }}</option>@endforeach
                        </select>
                        <input type="number" min="0" step="any" name="quota_mensuel" form="sia-e-{{ $co->id }}" class="form-control form-control-sm" value="{{ $lien?->quota_mensuel !== null ? rtrim(rtrim(number_format($lien->quota_mensuel, 2, '.', ''), '0'), '.') : '' }}" placeholder="Valeur / mois">
                    </div>
                    @if($quota)
                        <div class="sia-conso">Ce mois : {{ number_format($quota['consomme'], 0, ',', ' ') }} / {{ number_format($quota['limite'], 0, ',', ' ') }} {{ $quota['type'] === 'montant' ? 'FCFA' : ($quota['type'] === 'tokens' ? 'jetons' : 'scans') }}
                            <div class="sia-barre"><span class="{{ $quota['atteint'] ? 'plein' : '' }}" style="width:{{ $quota['pourcentage'] }}%"></span></div></div>
                    @endif
                </td>
                <td>
                    <details class="sia-consignes-ligne" @if(trim((string) $lien?->instructions) !== '') open @endif>
                        <summary>{{ trim((string) $lien?->instructions) !== '' ? 'Consignes définies' : 'Ajouter des consignes' }}</summary>
                        <textarea name="instructions" form="sia-e-{{ $co->id }}" class="form-control" rows="3" placeholder="Ex. Toujours imputer le carburant en 6042…">{{ $lien?->instructions }}</textarea>
                    </details>
                </td>
                <td>
                    <form id="sia-e-{{ $co->id }}" method="POST" action="{{ route('superadmin.ia.entreprises.save', $co->id) }}">@csrf
                        <button class="sia-btn petit" type="submit"><i class="fa-solid fa-floppy-disk"></i>Enregistrer</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="sia-vide">Aucune entreprise.</div></td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</section>

{{-- 4. CONSIGNES --}}
<section class="sia-section" id="consignes">
    <div class="sia-section-titre"><div><h4>4. Consignes d'imputation et de saisie</h4>
        <p>Les consignes par défaut du logiciel restent la base. Les consignes globales s'y ajoutent pour toutes les entreprises, puis celles propres à chaque entreprise (section 3). Elles s'appliquent au chat (Analyse IA comptable, Assistant IA Premium), au scan unitaire et au scan par lot.</p></div></div>
    <div class="sia-ordre">Ordre d'application : <span>1. Consignes par défaut</span><i class="fa-solid fa-chevron-right text-muted"></i><span>2. Consignes globales</span><i class="fa-solid fa-chevron-right text-muted"></i><span>3. Consignes de l'entreprise</span></div>
    <form method="POST" action="{{ route('superadmin.ia.consignes.save') }}">@csrf
        <label for="sia-globales">Consignes globales (toutes les entreprises)</label>
        <textarea id="sia-globales" name="instructions_globales" class="form-control" rows="6" placeholder="Ex. Les frais bancaires sont imputés en 631. Les libellés restent en majuscules…">{{ old('instructions_globales', $consignesGlobales) }}</textarea>
        <div class="mt-2"><button class="sia-btn" type="submit"><i class="fa-solid fa-floppy-disk"></i>Enregistrer les consignes globales</button></div>
    </form>
    @foreach(['chat' => 'Consignes par défaut — chat', 'scan' => 'Consignes par défaut — scan unitaire et scan par lot'] as $usage => $titre)
        <details class="sia-defaut"><summary>{{ $titre }} <span class="fw-normal text-muted">(intégrées au logiciel, lecture seule)</span></summary>
            <pre>{{ \App\Services\IA\ConfigurationIa::CONSIGNES_PAR_DEFAUT[$usage] }}</pre></details>
    @endforeach
</section>

</div></div>
@include('components.footer')
</div></div></div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const filtre = document.getElementById('sia-filtre');
    if (filtre) filtre.addEventListener('input', function () {
        const t = this.value.trim().toLocaleLowerCase('fr');
        document.querySelectorAll('[data-sia-ligne]').forEach(l => l.classList.toggle('d-none', !!t && !(l.dataset.recherche || '').includes(t)));
    });
    if (location.hash.startsWith('#entreprise-')) document.querySelector(location.hash)?.classList.add('sia-cible');
});
async function siaTester(bouton, url) {
    const ancien = bouton.innerHTML; bouton.disabled = true; bouton.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Test…';
    try {
        const r = await fetch(url, {method: 'POST', headers: {'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json'}});
        const d = await r.json();
        if (window.Swal) await Swal.fire({icon: d.success ? 'success' : 'warning', title: d.success ? 'Connexion réussie' : 'Test non concluant', text: d.message || 'Le test n’a pas abouti.', confirmButtonColor: '#1e40af'});
        else alert(d.message || 'Test terminé');
    } catch (e) {
        if (window.Swal) await Swal.fire({icon: 'warning', title: 'Test indisponible', text: 'Le service de test est momentanément indisponible. Contactez le support technique DC-KNOWING.'});
    } finally { bouton.disabled = false; bouton.innerHTML = ancien; }
}
</script>
</body></html>
