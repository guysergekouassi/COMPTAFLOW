<!doctype html>
<html lang="fr" class="layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">
@include('components.head')
@php
    use App\Support\CodeLiaison;
    $statuts = ['active' => 'Active', 'pending' => 'En attente', 'suspended' => 'Suspendue', 'revoked' => 'Révoquée'];
    $permissionsLibelles = ['referentiel' => 'Référentiel', 'ecritures' => 'Écritures', 'pieces_justificatives' => 'Pièces'];
    $codeFlash = session('integration_pairing_code');
    $liste = $onglet === 'externes' ? $externes : $maison;
    $estSelflow = $selection && $selection->code === 'selflow';
    $liee = $selection && !empty($selection->pairing_code_used_at);
    $codeRecu = $selection && !empty($selection->partner_code_received_at ?? null);
    $dossiersLies = $liens->pluck('company_id')->map(fn ($id) => (int) $id)->all();
    $partenairesLies = $liens->pluck('partner_company_id')->filter()->map(fn ($id) => (string) $id)->values()->all();
    $date = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('d/m/Y H:i') : '—';
@endphp
<style>
    .apl, .apl-modal { --b:#1e40af; --b2:#2563eb; --bl:#eff4ff; --line:#e5eaf2; --mut:#64748b; --ink:#0f172a; color:var(--ink); }
    .apl-top { display:flex; flex-wrap:wrap; align-items:center; gap:12px; margin-bottom:18px; }
    .content-wrapper .apl-top > * { width:auto !important; max-width:none !important; }
    .apl-top .apl-intro { flex:1 1 320px; margin:0; color:var(--mut); font-size:13.5px; }
    .apl-tabs { display:inline-flex; background:#eef2f7; border-radius:12px; padding:4px; gap:2px; }
    .apl-tabs a { padding:8px 16px; border-radius:9px; font-weight:700; font-size:13px; color:#475569; text-decoration:none; display:inline-flex; gap:8px; align-items:center; }
    .apl-tabs a.on { background:#fff; color:var(--b); box-shadow:0 1px 3px rgba(15,23,42,.12); }
    .apl-tabs .n { background:#e2e8f0; color:#334155; border-radius:999px; padding:0 8px; font-size:11px; line-height:18px; }
    .apl-tabs a.on .n { background:var(--bl); color:var(--b); }
    .apl-btn { border:0; border-radius:10px; padding:9px 15px; font-weight:700; font-size:13px; display:inline-flex; align-items:center; gap:7px; text-decoration:none; cursor:pointer; white-space:nowrap; }
    .apl-btn.pri { background:var(--b2); color:#fff; } .apl-btn.pri:hover { background:var(--b); color:#fff; }
    .apl-btn.sec { background:#fff; color:#1e293b; border:1px solid var(--line); } .apl-btn.sec:hover { border-color:#cbd5e1; background:#f8fafc; }
    .apl-btn.dan { background:#fff; color:#b91c1c; border:1px solid #fecaca; } .apl-btn.dan:hover { background:#fef2f2; }
    .apl-btn.sm { padding:6px 11px; font-size:12px; border-radius:8px; }
    .apl-btn:disabled { opacity:.45; cursor:not-allowed; }
    .apl-card { background:#fff; border:1px solid var(--line); border-radius:16px; box-shadow:0 1px 2px rgba(15,23,42,.04); }
    .apl-grid { display:grid; grid-template-columns:290px minmax(0,1fr); gap:18px; align-items:start; }
    @media (max-width:1100px) { .apl-grid { grid-template-columns:minmax(0,1fr); } }
    .apl-list { padding:10px; }
    .apl-list h6 { font-size:11px; letter-spacing:.08em; text-transform:uppercase; color:var(--mut); font-weight:800; margin:6px 8px 8px; }
    .apl-item { display:flex; align-items:center; gap:10px; padding:10px; border-radius:12px; text-decoration:none; color:var(--ink); border:1px solid transparent; }
    .apl-item:hover { background:#f8fafc; color:var(--ink); }
    .apl-item.on { background:var(--bl); border-color:#c7d7fe; }
    .apl-sym { width:38px; height:38px; border-radius:11px; display:grid; place-items:center; background:var(--bl); color:var(--b); font-weight:800; font-size:14px; flex:0 0 38px; }
    .apl-item .t { font-weight:700; font-size:13.5px; line-height:1.2; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .apl-item .s { font-size:11.5px; color:var(--mut); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .apl-item .txt { min-width:0; flex:1; }
    .apl-chip { display:inline-flex; align-items:center; gap:5px; font-size:11px; font-weight:700; padding:3px 9px; border-radius:999px; background:#f1f5f9; color:#475569; white-space:nowrap; }
    .apl-chip.ok { background:#ecfdf5; color:#047857; } .apl-chip.wait { background:#fff7ed; color:#c2410c; }
    .apl-chip.off { background:#fef2f2; color:#b91c1c; } .apl-chip.blue { background:var(--bl); color:var(--b); }
    .apl-empty { text-align:center; color:var(--mut); padding:28px 16px; font-size:13px; }
    .apl-empty i { font-size:28px; color:#cbd5e1; display:block; margin-bottom:8px; }
    .apl-detail { padding:22px; }
    .apl-head { display:flex; flex-wrap:wrap; align-items:center; gap:14px; padding-bottom:16px; border-bottom:1px solid var(--line); margin-bottom:18px; }
    .content-wrapper .apl-head > * { width:auto !important; max-width:none !important; }
    .apl-head .apl-sym { width:48px; height:48px; flex-basis:48px; font-size:18px; border-radius:14px; }
    .apl-head h2 { font-size:19px !important; font-weight:800 !important; margin:0 !important; }
    .apl-head .u { font-size:12.5px; color:var(--mut); word-break:break-all; }
    .apl-head .act { margin-left:auto; display:flex; gap:8px; flex-wrap:wrap; }
    .apl-sec { margin-top:22px; }
    .apl-sec > h3 { font-size:14px !important; font-weight:800 !important; margin:0 0 4px !important; display:flex; align-items:center; gap:8px; }
    .apl-sec > p { font-size:12.5px; color:var(--mut); margin:0 0 12px; }
    .apl-steps { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:14px; }
    .content-wrapper .apl-steps > * { width:auto !important; }
    .apl-step { display:flex; align-items:center; gap:8px; font-size:12.5px; font-weight:700; color:#94a3b8; background:#f8fafc; border:1px solid var(--line); border-radius:999px; padding:5px 12px 5px 5px; }
    .apl-step b { width:22px; height:22px; border-radius:50%; display:grid; place-items:center; background:#e2e8f0; color:#64748b; font-size:11px; }
    .apl-step.done { color:#047857; background:#ecfdf5; border-color:#a7f3d0; } .apl-step.done b { background:#10b981; color:#fff; }
    .apl-step.cur { color:var(--b); background:var(--bl); border-color:#c7d7fe; } .apl-step.cur b { background:var(--b2); color:#fff; }
    .apl-codes { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
    @media (max-width:900px) { .apl-codes { grid-template-columns:minmax(0,1fr); } }
    .apl-code { border:1px solid var(--line); border-radius:14px; padding:16px; background:#fbfcfe; display:flex; flex-direction:column; gap:10px; }
    .apl-code .lbl { font-size:11px; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:var(--mut); display:flex; align-items:center; gap:6px; }
    .apl-code .who { font-size:12.5px; color:#334155; }
    .apl-val { display:flex; align-items:center; gap:8px; background:#fff; border:1px dashed #b6c6e6; border-radius:10px; padding:10px 12px; }
    .content-wrapper .apl-val > * { width:auto !important; }
    .apl-val code { flex:1; min-width:0; font:600 13px/1.5 ui-monospace,SFMono-Regular,Menlo,monospace; color:var(--b); word-break:break-all; background:none; padding:0; }
    .apl-val.masq code { color:#94a3b8; letter-spacing:.04em; }
    .apl-new { border:2px solid #93c5fd; background:linear-gradient(180deg,#eff6ff,#fff); border-radius:16px; padding:18px 20px; margin-bottom:18px; }
    .apl-new h4 { font-size:15px !important; font-weight:800 !important; margin:0 0 4px !important; color:var(--b); }
    .apl-new p { margin:0 0 10px; font-size:12.5px; color:#334155; }
    .apl-new .apl-val code { font-size:15px; }
    .apl-pick { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
    @media (max-width:900px) { .apl-pick { grid-template-columns:minmax(0,1fr); } }
    .apl-col { border:1px solid var(--line); border-radius:14px; overflow:hidden; display:flex; flex-direction:column; }
    .apl-col-h { padding:10px 12px; background:#f8fafc; border-bottom:1px solid var(--line); font-weight:800; font-size:12.5px; display:flex; align-items:center; gap:8px; }
    .content-wrapper .apl-col-h > * { width:auto !important; }
    .apl-col-h .n { margin-left:auto; }
    .apl-col input.form-control { border-radius:0; border-width:0 0 1px; font-size:12.5px; }
    .apl-rows { max-height:280px; overflow:auto; min-height:120px; }
    .apl-row { display:flex; align-items:center; gap:10px; padding:9px 12px; border-bottom:1px solid #f1f5f9; cursor:pointer; font-size:13px; margin:0; }
    .apl-row:hover { background:#f8fafc; }
    .apl-row.sel { background:var(--bl); color:var(--b); font-weight:700; }
    .apl-row.dis { color:#94a3b8; cursor:not-allowed; background:#fff; }
    .apl-row input { accent-color:var(--b2); }
    .apl-row .tag { margin-left:auto; }
    .apl-linkbar { margin-top:12px; display:flex; flex-wrap:wrap; align-items:center; gap:14px; padding:12px 14px; background:#f8fafc; border:1px solid var(--line); border-radius:14px; }
    .content-wrapper .apl-linkbar > * { width:auto !important; }
    .apl-linkbar .resume { flex:1 1 260px; font-size:13px; color:#334155; min-width:0; }
    .apl-linkbar label { font-size:12.5px; display:inline-flex; gap:5px; align-items:center; margin:0; }
    .apl-tab { width:100%; border-collapse:separate; border-spacing:0; font-size:13px; }
    .apl-tab th { font-size:11px; text-transform:uppercase; letter-spacing:.05em; color:var(--mut); font-weight:800; padding:8px 10px; border-bottom:1px solid var(--line); text-align:left; background:#f8fafc; }
    .apl-tab td { padding:10px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
    .apl-tab .arrow { color:#94a3b8; text-align:center; width:30px; }
    .apl-note { display:flex; gap:10px; align-items:flex-start; background:#f8fafc; border:1px solid var(--line); border-radius:12px; padding:12px 14px; font-size:12.5px; color:#334155; }
    .content-wrapper .apl-note > * { width:auto !important; }
    .apl-note i { color:var(--b2); margin-top:2px; }
    .apl-info { display:grid; grid-template-columns:repeat(auto-fill,minmax(190px,1fr)); gap:10px; }
    .apl-info div { background:#f8fafc; border-radius:12px; padding:10px 12px; font-size:12px; color:var(--mut); }
    .apl-info strong { display:block; color:var(--ink); font-size:13px; word-break:break-all; margin-top:2px; }
    .apl-req { border:1px solid #fed7aa; background:#fffbf5; border-radius:14px; padding:14px 16px; margin-bottom:10px; }
    .apl-req form { display:flex; flex-wrap:wrap; gap:8px; align-items:flex-end; margin-top:10px; }
    .content-wrapper .apl-req form > * { width:auto !important; }
    .apl-req label { font-size:11.5px; font-weight:700; color:#475569; display:block; margin-bottom:3px; }
    .apl-journal summary { cursor:pointer; font-weight:800; font-size:13px; color:var(--b); }
    .apl-journal pre { white-space:pre-wrap; max-width:460px; font-size:11px; background:#f8fafc; border-radius:8px; padding:8px; margin:6px 0 0; }
    .apl-modal .modal-content { border:0; border-radius:16px; }
    .apl-modal .modal-header { border-bottom:1px solid var(--line); }
    .apl-modal .form-label { font-size:12.5px; font-weight:700; color:#334155; }
    .apl-types { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
    .apl-types label { border:1.5px solid var(--line); border-radius:12px; padding:12px; cursor:pointer; font-size:12.5px; color:var(--mut); margin:0; }
    .apl-types label strong { display:block; color:var(--ink); font-size:13.5px; }
    .apl-types input { display:none; }
    .apl-types label:has(input:checked) { border-color:var(--b2); background:var(--bl); }
</style>
<body>
<div class="layout-wrapper layout-content-navbar">
<div class="layout-container">
@include('components.sidebar')
<div class="layout-page">
@include('components.header', ['page_title' => 'Applications &amp; liaisons'])
<div class="content-wrapper">
<div class="container-xxl flex-grow-1 container-p-y">
<div class="apl">

    <div class="apl-top">
        <p class="apl-intro">Reliez COMPTAFLOW aux autres applications : la Suite FLOW par un simple code, les applications externes par leurs identifiants API.</p>
        <nav class="apl-tabs">
            <a href="{{ route('superadmin.applications.index') }}" class="{{ $onglet === 'maison' ? 'on' : '' }}"><i class="fa-solid fa-house-signal"></i> Apps maison <span class="n">{{ $maison->count() }}</span></a>
            <a href="{{ route('superadmin.applications.index', ['onglet' => 'externes']) }}" class="{{ $onglet === 'externes' ? 'on' : '' }}"><i class="fa-solid fa-plug"></i> Apps externes <span class="n">{{ $externes->count() }}</span></a>
        </nav>
        <button type="button" class="apl-btn pri" data-bs-toggle="modal" data-bs-target="#aplNouvelle"><i class="fa-solid fa-plus"></i> Connecter une application</button>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    @if(session('integration_credentials'))
        <div class="apl-new">
            <h4><i class="fa-solid fa-key me-1"></i> Identifiants API — affichés une seule fois</h4>
            <p>Transmettez-les à l'éditeur de l'application par un canal sûr. Le secret n'est conservé qu'en empreinte : il ne pourra plus être affiché.</p>
            <div class="apl-codes">
                <div><div class="small fw-bold mb-1">Client ID</div><div class="apl-val"><code>{{ session('integration_credentials.client_id') }}</code><button type="button" class="apl-btn sec sm" data-copier="{{ session('integration_credentials.client_id') }}"><i class="fa-regular fa-copy"></i></button></div></div>
                <div><div class="small fw-bold mb-1">Client secret</div><div class="apl-val"><code>{{ session('integration_credentials.client_secret') }}</code><button type="button" class="apl-btn sec sm" data-copier="{{ session('integration_credentials.client_secret') }}"><i class="fa-regular fa-copy"></i></button></div></div>
            </div>
        </div>
    @endif

    @if($onglet === 'externes' && $demandes->isNotEmpty())
        <div class="apl-card apl-detail mb-3">
            <div class="apl-sec mt-0">
                <h3><i class="fa-solid fa-inbox text-warning"></i> Demandes de dossier à traiter <span class="apl-chip wait">{{ $demandes->count() }}</span></h3>
                <p>Une application externe demande la création de son dossier dédié. Indiquez l'exercice puis acceptez : le gérant reçoit un lien d'activation.</p>
                @foreach($demandes as $d)
                    <div class="apl-req">
                        <div class="d-flex flex-wrap gap-2 justify-content-between">
                            <div><strong>{{ $d->company_name }}</strong> <span class="text-muted small">· {{ $d->application_name }} · réf. {{ $d->external_request_id }}</span>
                                <div class="small text-muted">Gérant : {{ $d->manager_name }} — {{ $d->manager_email }}</div></div>
                            <span class="apl-chip wait">En attente</span>
                        </div>
                        <form method="POST" action="{{ route('superadmin.applications.requests.approve', $d->id) }}" data-confirmer="Créer le dossier « {{ $d->company_name }} » et envoyer le lien d'activation au gérant ?">@csrf
                            <div><label>Début d'exercice</label><input class="form-control form-control-sm" type="date" name="exercice_debut" required></div>
                            <div><label>Fin d'exercice</label><input class="form-control form-control-sm" type="date" name="exercice_fin" required></div>
                            <div><label>Intitulé</label><input class="form-control form-control-sm" name="exercice_intitule" placeholder="Exercice 2026"></div>
                            <button class="apl-btn pri sm"><i class="fa-solid fa-check"></i> Accepter</button>
                        </form>
                        <form method="POST" action="{{ route('superadmin.applications.requests.reject', $d->id) }}">@csrf
                            <div style="flex:1 1 260px"><label>Motif du rejet</label><input class="form-control form-control-sm" name="rejection_reason" required maxlength="1000"></div>
                            <button class="apl-btn dan sm"><i class="fa-solid fa-xmark"></i> Rejeter</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="apl-grid">
        <aside class="apl-card apl-list">
            <h6>{{ $onglet === 'externes' ? 'Applications externes' : 'La Suite FLOW' }}</h6>
            @forelse($liste as $app)
                @php
                    $etat = $app->status !== 'active' ? ['off', $statuts[$app->status] ?? $app->status]
                        : ($app->type === 'externe' ? ['ok', 'Active']
                        : ($app->code === 'selflow' ? ['blue', 'Historique'] : ($app->pairing_code_used_at ? ['ok', 'Liée'] : ['wait', 'Code à coller'])));
                @endphp
                <a class="apl-item {{ $selection && $selection->id === $app->id ? 'on' : '' }}" href="{{ route('superadmin.applications.index', array_filter(['onglet' => $onglet === 'externes' ? 'externes' : null, 'application' => $app->id])) }}">
                    <span class="apl-sym">{{ mb_strtoupper(mb_substr($app->name, 0, 1)) }}</span>
                    <span class="txt"><span class="t d-block">{{ $app->name }}</span><span class="s d-block">{{ $app->dossiers_lies }} dossier{{ $app->dossiers_lies > 1 ? 's' : '' }} lié{{ $app->dossiers_lies > 1 ? 's' : '' }}</span></span>
                    <span class="apl-chip {{ $etat[0] }}">{{ $etat[1] }}</span>
                </a>
            @empty
                <div class="apl-empty"><i class="fa-solid fa-diagram-project"></i>Aucune application pour l'instant.<br>Cliquez sur « Connecter une application ».</div>
            @endforelse
        </aside>

        <section class="apl-card apl-detail">
        @if(!$selection)
            <div class="apl-empty"><i class="fa-solid fa-link"></i>Sélectionnez ou connectez une application pour gérer sa liaison.</div>
        @else
            <div class="apl-head">
                <span class="apl-sym">{{ mb_strtoupper(mb_substr($selection->name, 0, 1)) }}</span>
                <div>
                    <h2>{{ $selection->name }}</h2>
                    <div class="u">{{ $selection->app_url ?: 'Adresse non renseignée' }}@if($selection->owner_name) · {{ $selection->owner_name }}@endif</div>
                </div>
                <span class="apl-chip {{ $selection->status === 'active' ? 'ok' : 'off' }}">{{ $statuts[$selection->status] ?? $selection->status }}</span>
                <div class="act">
                    @if($selection->status !== 'revoked')
                        <button type="button" class="apl-btn sec sm" data-bs-toggle="modal" data-bs-target="#aplModifier"><i class="fa-solid fa-pen"></i> Modifier</button>
                    @endif
                    @if($selection->type === 'externe')
                        @if($selection->status === 'active')
                            <form method="POST" action="{{ route('superadmin.applications.secret', $selection->id) }}" data-confirmer="Renouveler le secret de {{ $selection->name }} ? Les jetons en cours seront révoqués.">@csrf<button class="apl-btn sec sm"><i class="fa-solid fa-rotate"></i> Nouveau secret</button></form>
                        @endif
                        @if($selection->status !== 'revoked')
                            <form method="POST" action="{{ route('superadmin.applications.revoke', $selection->id) }}" data-confirmer="Révoquer définitivement {{ $selection->name }} ? Ses liaisons et jetons ne donneront plus accès.">@csrf<button class="apl-btn dan sm"><i class="fa-solid fa-ban"></i> Révoquer</button></form>
                        @endif
                    @elseif(!$estSelflow)
                        <form method="POST" action="{{ route('superadmin.applications.delete', $selection->id) }}" data-confirmer="Supprimer {{ $selection->name }} ? Ses liaisons de dossiers et ses jetons API seront effacés ; les écritures déjà reçues et le journal sont conservés.">@csrf @method('DELETE')<button class="apl-btn dan sm"><i class="fa-regular fa-trash-can"></i> Supprimer</button></form>
                    @endif
                </div>
            </div>

            @if($selection->type === 'maison')
                {{-- ── 1. La liaison entre les deux applications ── --}}
                @if($estSelflow)
                    <div class="apl-note"><i class="fa-solid fa-circle-info"></i><div>SELFLOW est relié par ses <strong>clés de dossier historiques</strong>. Sa liaison et ses dossiers se gèrent dans « Liaisons SELFLOW » ; ils sont repris ici en lecture.
                        @if(Route::has('superadmin.liaisons.index'))<div class="mt-2"><a class="apl-btn sec sm" href="{{ route('superadmin.liaisons.index') }}"><i class="fa-solid fa-link"></i> Ouvrir Liaisons SELFLOW</a></div>@endif</div></div>
                @else
                    <div class="apl-sec mt-0">
                        <h3><i class="fa-solid fa-handshake-simple text-primary"></i> Liaison des deux applications</h3>
                        <p>Collez le code dans {{ $selection->name }} : elle rappelle COMPTAFLOW avec ce code et son adresse, et la liaison est établie aussitôt.</p>
                        <div class="apl-steps">
                            <span class="apl-step done"><b><i class="fa-solid fa-check"></i></b> Code généré</span>
                            <span class="apl-step {{ $liee ? 'done' : 'cur' }}"><b>@if($liee)<i class="fa-solid fa-check"></i>@else 2 @endif</b> Collé dans {{ $selection->name }}</span>
                            <span class="apl-step {{ $liee ? 'done' : '' }}"><b>@if($liee)<i class="fa-solid fa-check"></i>@else 3 @endif</b> {{ $liee ? 'Liée le ' . $date($selection->pairing_code_used_at) : 'Liaison établie' }}</span>
                        </div>

                        @if($codeFlash && $codeFlash['application'] === $selection->name)
                            <div class="apl-new">
                                <h4><i class="fa-solid fa-paste me-1"></i> Code à coller dans {{ $selection->name }}</h4>
                                <p>Copiez-le maintenant : il n'est affiché qu'une fois (COMPTAFLOW n'en garde que l'empreinte). Valable jusqu'au {{ $codeFlash['expires_at'] }}.</p>
                                <div class="apl-val"><code id="aplCodeNeuf">{{ $codeFlash['code'] }}</code><button type="button" class="apl-btn pri sm" data-copier="{{ $codeFlash['code'] }}"><i class="fa-regular fa-copy"></i> Copier</button></div>
                            </div>
                        @endif

                        <div class="apl-codes">
                            <div class="apl-code">
                                <div class="lbl"><i class="fa-solid fa-arrow-right-from-bracket"></i> Code à coller dans {{ $selection->name }}</div>
                                <div class="apl-val masq"><code>{{ CodeLiaison::etiquette($selection->name) }}:cf_link_••••••••••••</code></div>
                                <div class="who">Généré le {{ $date($selection->pairing_rotated_at) }} · expire le {{ $selection->pairing_code_expires_at ? \Illuminate\Support\Carbon::parse($selection->pairing_code_expires_at)->format('d/m/Y') : '—' }}</div>
                                <div class="who">Adresse de COMPTAFLOW à indiquer : <code>{{ $urlComptaflow }}</code> <button type="button" class="apl-btn sec sm" data-copier="{{ $urlComptaflow }}"><i class="fa-regular fa-copy"></i></button></div>
                                <form method="POST" action="{{ route('superadmin.applications.code', $selection->id) }}" data-confirmer="Générer un nouveau code ? L'ancien ne fonctionnera plus et {{ $selection->name }} devra coller le nouveau.">@csrf
                                    <button class="apl-btn sec sm"><i class="fa-solid fa-rotate"></i> Générer un nouveau code</button>
                                </form>
                            </div>
                            <div class="apl-code">
                                <div class="lbl"><i class="fa-solid fa-arrow-right-to-bracket"></i> Code de COMPTAFLOW (fourni par {{ $selection->name }})</div>
                                @if($codeRecu)
                                    <div class="apl-val masq"><code>COMPTAFLOW:••••••••••••</code><span class="apl-chip ok"><i class="fa-solid fa-check"></i> Reçu</span></div>
                                    <div class="who">Reçu le {{ $date($selection->partner_code_received_at) }}. COMPTAFLOW le présente pour lister les dossiers de {{ $selection->name }}.</div>
                                @else
                                    <div class="who">{{ $selection->name }} le transmet en rappelant COMPTAFLOW. S'il l'affiche de son côté (<code>COMPTAFLOW:…</code>), vous pouvez aussi le coller ici.</div>
                                @endif
                                <form method="POST" action="{{ route('superadmin.applications.partner_code', $selection->id) }}" class="d-flex gap-2">@csrf
                                    <input class="form-control form-control-sm" name="partner_code" required maxlength="300" placeholder="COMPTAFLOW:code-fourni-par-{{ strtolower(CodeLiaison::etiquette($selection->name)) }}" autocomplete="off">
                                    <button class="apl-btn sec sm">{{ $codeRecu ? 'Remplacer' : 'Enregistrer' }}</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- ── 2. Les dossiers ── --}}
                <div class="apl-sec">
                    <h3><i class="fa-solid fa-folder-tree text-primary"></i> Dossiers liés</h3>
                    @if(!$estSelflow && $selection->status === 'active')
                        @if(!$liee)
                            <div class="apl-note mb-3"><i class="fa-solid fa-hourglass-half"></i><div>Les dossiers s'associent une fois la liaison établie : {{ $selection->name }} doit d'abord coller le code.</div></div>
                        @else
                            <p>Cliquez un dossier COMPTAFLOW, puis le dossier correspondant dans {{ $selection->name }}, et liez-les. Un dossier n'est lié qu'à un seul dossier de chaque application.</p>
                            <form method="POST" action="{{ route('superadmin.applications.link', $selection->id) }}" id="aplLier">@csrf
                                <input type="hidden" name="company_id" id="aplLocal">
                                <input type="hidden" name="partner_company_id" id="aplDistant">
                                <input type="hidden" name="partner_company_name" id="aplDistantNom">
                                <div class="apl-pick">
                                    <div class="apl-col">
                                        <div class="apl-col-h"><i class="fa-solid fa-building text-primary"></i> Dossiers COMPTAFLOW <span class="apl-chip n">{{ $dossiers->count() }}</span></div>
                                        <input type="search" class="form-control" placeholder="Rechercher un dossier…" data-filtre="aplRowsLocal">
                                        <div class="apl-rows" id="aplRowsLocal">
                                            @forelse($dossiers as $c)
                                                @php($deja = in_array((int) $c->id, $dossiersLies, true))
                                                <label class="apl-row {{ $deja ? 'dis' : '' }}" data-nom="{{ mb_strtolower($c->company_name) }}">
                                                    <input type="radio" name="_local" value="{{ $c->id }}" data-nom="{{ $c->company_name }}" {{ $deja ? 'disabled' : '' }}>
                                                    <span>{{ $c->company_name }}</span>
                                                    @if($deja)<span class="apl-chip ok tag">Déjà lié</span>@endif
                                                </label>
                                            @empty
                                                <div class="apl-empty">Aucun dossier actif.</div>
                                            @endforelse
                                        </div>
                                    </div>
                                    <div class="apl-col">
                                        <div class="apl-col-h"><i class="fa-solid fa-cubes text-primary"></i> Dossiers {{ $selection->name }} <span class="apl-chip n" id="aplNbDistant">—</span></div>
                                        <input type="search" class="form-control" placeholder="Rechercher un dossier…" data-filtre="aplRowsDistant">
                                        <div class="apl-rows" id="aplRowsDistant" data-url="{{ route('superadmin.applications.partner_companies', $selection->id) }}" data-lies='@json($partenairesLies)'>
                                            <div class="apl-empty"><i class="fa-solid fa-cloud-arrow-down"></i>
                                                <button type="button" class="apl-btn sec sm" id="aplCharger">Afficher les dossiers de {{ $selection->name }}</button></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="apl-linkbar">
                                    <div class="resume" id="aplResume">Choisissez un dossier de chaque côté.</div>
                                    @foreach($permissionsLibelles as $cle => $lib)
                                        <label><input type="checkbox" name="permissions[]" value="{{ $cle }}" checked> {{ $lib }}</label>
                                    @endforeach
                                    <button class="apl-btn pri" id="aplBtnLier" disabled><i class="fa-solid fa-link"></i> Lier les deux dossiers</button>
                                </div>
                            </form>
                        @endif
                    @endif

                    <div class="mt-3">
                        @if($liens->isEmpty())
                            <div class="apl-empty"><i class="fa-regular fa-folder-open"></i>Aucun dossier lié pour l'instant.</div>
                        @else
                            <table class="apl-tab">
                                <thead><tr><th>Dossier COMPTAFLOW</th><th></th><th>Dossier {{ $selection->name }}</th><th>Autorisations</th><th>Lié le</th><th></th></tr></thead>
                                <tbody>
                                @foreach($liens as $l)
                                    <tr>
                                        <td><strong>{{ $l->company_name }}</strong></td>
                                        <td class="arrow"><i class="fa-solid fa-arrows-left-right"></i></td>
                                        <td>{{ $l->partner_company_name ?: '—' }}@if($l->partner_company_id) <span class="text-muted small">#{{ $l->partner_company_id }}</span>@endif</td>
                                        <td>@foreach(json_decode($l->permissions, true) ?: [] as $p)<span class="apl-chip blue me-1">{{ $permissionsLibelles[$p] ?? $p }}</span>@endforeach</td>
                                        <td class="small text-muted">{{ $date($l->linked_at) }}</td>
                                        <td class="text-end">
                                            @if(!$estSelflow)
                                            <form method="POST" action="{{ route('superadmin.applications.unlink', [$selection->id, $l->company_id]) }}" data-confirmer="Délier {{ $l->company_name }} de {{ $selection->name }} ? Les jetons API de ce dossier seront supprimés ; les écritures déjà reçues restent.">@csrf @method('DELETE')
                                                <button class="apl-btn dan sm"><i class="fa-solid fa-link-slash"></i> Délier</button></form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                </div>
            @else
                {{-- ── Application externe ── --}}
                <div class="apl-info">
                    <div>Client ID<strong>{{ $selection->client_id ?: '—' }}</strong></div>
                    <div>Secret valable jusqu'au<strong>{{ $selection->client_secret_expires_at ? \Illuminate\Support\Carbon::parse($selection->client_secret_expires_at)->format('d/m/Y') : '—' }}</strong></div>
                    <div>Dernière connexion<strong>{{ $date($selection->last_connected_at) }}</strong></div>
                    <div>Dernier dépôt reçu<strong>{{ $date($selection->last_deposit_at) }}</strong></div>
                </div>
                <div class="apl-sec">
                    <h3><i class="fa-solid fa-folder text-primary"></i> Dossier dédié</h3>
                    <p>Une application externe dépose dans un seul dossier, le sien. Elle ne voit jamais les autres dossiers de COMPTAFLOW.</p>
                    @forelse($liens as $l)
                        <div class="apl-note"><i class="fa-solid fa-building"></i><div><strong>{{ $l->company_name }}</strong> · lié le {{ $date($l->linked_at) }}
                            <div class="mt-1">@foreach(json_decode($l->permissions, true) ?: [] as $p)<span class="apl-chip blue me-1">{{ $permissionsLibelles[$p] ?? $p }}</span>@endforeach</div></div></div>
                    @empty
                        <div class="apl-note"><i class="fa-solid fa-circle-info"></i><div>Aucun dossier dédié. L'application le demande par l'API (la demande apparaît en haut de cet onglet), ou créez-le directement :</div></div>
                        @if($selection->status === 'active')
                        <details class="mt-2"><summary class="fw-bold text-primary small" style="cursor:pointer">Créer le dossier dédié</summary>
                            <form method="POST" action="{{ route('superadmin.applications.company_create', $selection->id) }}" class="row g-2 mt-1">@csrf
                                <div class="col-md-6"><label class="form-label small">Raison sociale</label><input class="form-control form-control-sm" name="company_name" required></div>
                                <div class="col-md-6"><label class="form-label small">E-mail du dossier</label><input class="form-control form-control-sm" type="email" name="email_adresse" required></div>
                                <div class="col-md-6"><label class="form-label small">Activité</label><input class="form-control form-control-sm" name="activity" required></div>
                                <div class="col-md-6"><label class="form-label small">Forme juridique</label><input class="form-control form-control-sm" name="juridique_form" required placeholder="SARL"></div>
                                <div class="col-md-4"><label class="form-label small">Début d'exercice</label><input class="form-control form-control-sm" type="date" name="exercice_debut" required></div>
                                <div class="col-md-4"><label class="form-label small">Fin d'exercice</label><input class="form-control form-control-sm" type="date" name="exercice_fin" required></div>
                                <div class="col-md-4 d-flex align-items-end"><button class="apl-btn pri sm w-100 justify-content-center">Créer et lier</button></div>
                            </form>
                        </details>
                        @endif
                    @endforelse
                </div>
            @endif

            <div class="apl-sec apl-journal">
                <details>
                    <summary><i class="fa-solid fa-clock-rotate-left me-1"></i> Journal des échanges ({{ $journal->count() }} derniers)</summary>
                    @if($journal->isEmpty())
                        <div class="apl-empty">Aucun échange enregistré.</div>
                    @else
                    <div class="table-responsive mt-2">
                        <table class="apl-tab">
                            <thead><tr><th>Date</th><th>Événement</th><th>Dossier</th><th>HTTP</th><th>IP</th><th>Détails</th></tr></thead>
                            <tbody>
                            @foreach($journal as $ev)
                                <tr>
                                    <td class="small text-nowrap">{{ $date($ev->created_at) }}</td>
                                    <td><code class="small">{{ $ev->event }}</code></td>
                                    <td class="small">{{ $ev->company_name ?: '—' }}</td>
                                    <td><span class="apl-chip {{ ($ev->http_status ?? 0) >= 400 ? 'off' : 'ok' }}">{{ $ev->http_status ?: '—' }}</span></td>
                                    <td class="small text-muted">{{ $ev->ip_address }}</td>
                                    <td><details><summary class="small">Voir</summary><pre>{{ json_encode(json_decode($ev->details ?? '{}', true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </details>
            </div>
        @endif
        </section>
    </div>
</div>
</div>
</div>
</div>
</div>
</div>

{{-- Nouvelle application --}}
<div class="modal fade apl-modal" id="aplNouvelle" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
        <form method="POST" action="{{ route('superadmin.applications.store') }}">@csrf
            <div class="modal-header"><h5 class="modal-title fw-bold">Connecter une application</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="apl-types mb-3">
                    <label><input type="radio" name="type" value="maison" {{ old('type', $onglet === 'externes' ? 'externe' : 'maison') === 'maison' ? 'checked' : '' }}><strong><i class="fa-solid fa-house-signal me-1"></i> App maison</strong>Suite FLOW : liaison par code, plusieurs dossiers.</label>
                    <label><input type="radio" name="type" value="externe" {{ old('type', $onglet === 'externes' ? 'externe' : 'maison') === 'externe' ? 'checked' : '' }}><strong><i class="fa-solid fa-plug me-1"></i> App externe</strong>Éditeur tiers : identifiants API, un dossier dédié.</label>
                </div>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Nom de l'application</label><input class="form-control" name="name" required maxlength="160" value="{{ old('name') }}" placeholder="Ex. RH-FLOW"></div>
                    <div class="col-md-6"><label class="form-label">Adresse (URL)</label><input class="form-control" type="url" name="app_url" required maxlength="500" value="{{ old('app_url') }}" placeholder="https://rh.dc-knowing.com"></div>
                    <div class="col-12 apl-si-maison"><label class="form-label">Code fourni par l'application <span class="text-muted fw-normal">(facultatif)</span></label><input class="form-control" name="partner_code" maxlength="300" autocomplete="off" placeholder="COMPTAFLOW:…"></div>
                    <div class="col-md-6 apl-si-externe"><label class="form-label">Éditeur / propriétaire</label><input class="form-control" name="owner_name" maxlength="160" value="{{ old('owner_name') }}"></div>
                    <div class="col-md-6 apl-si-externe"><label class="form-label">E-mail de l'éditeur</label><input class="form-control" type="email" name="owner_email" maxlength="191" value="{{ old('owner_email') }}"></div>
                </div>
                <div class="apl-note mt-3"><i class="fa-solid fa-circle-info"></i><div class="apl-si-maison">COMPTAFLOW génère un code <code>NOMAPP:CODE</code> à coller dans l'application. Elle rappelle COMPTAFLOW avec ce code et son adresse : la liaison est établie.</div><div class="apl-si-externe">COMPTAFLOW génère un Client ID et un secret, affichés une seule fois, à transmettre à l'éditeur avec les contrats de payload.</div></div>
            </div>
            <div class="modal-footer"><button type="button" class="apl-btn sec" data-bs-dismiss="modal">Annuler</button><button class="apl-btn pri"><i class="fa-solid fa-wand-magic-sparkles"></i> Connecter et générer</button></div>
        </form>
    </div></div>
</div>

@if($selection && $selection->status !== 'revoked')
{{-- Modifier --}}
<div class="modal fade apl-modal" id="aplModifier" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
        <form method="POST" action="{{ route('superadmin.applications.update', $selection->id) }}">@csrf @method('PUT')
            <div class="modal-header"><h5 class="modal-title fw-bold">Modifier {{ $selection->name }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body"><div class="row g-3">
                <div class="col-md-6"><label class="form-label">Nom</label><input class="form-control" name="name" required maxlength="160" value="{{ $selection->name }}"></div>
                <div class="col-md-6"><label class="form-label">Adresse (URL)</label><input class="form-control" type="url" name="app_url" maxlength="500" value="{{ $selection->app_url }}" placeholder="https://…"></div>
                <div class="col-md-6"><label class="form-label">Éditeur / propriétaire</label><input class="form-control" name="owner_name" maxlength="160" value="{{ $selection->owner_name }}"></div>
                <div class="col-md-6"><label class="form-label">E-mail</label><input class="form-control" type="email" name="owner_email" maxlength="191" value="{{ $selection->owner_email }}"></div>
                <div class="col-md-6"><label class="form-label">Statut</label><select class="form-select" name="status">
                    @foreach(['active' => 'Active', 'suspended' => 'Suspendue', 'pending' => 'En attente'] as $v => $lib)<option value="{{ $v }}" {{ $selection->status === $v ? 'selected' : '' }}>{{ $lib }}</option>@endforeach
                </select></div>
                <div class="col-md-6"><label class="form-label">Description</label><input class="form-control" name="description" maxlength="2000" value="{{ $selection->description }}"></div>
            </div></div>
            <div class="modal-footer"><button type="button" class="apl-btn sec" data-bs-dismiss="modal">Annuler</button><button class="apl-btn pri">Enregistrer</button></div>
        </form>
    </div></div>
</div>
@endif

{{-- Confirmation centrée (jamais la boîte du navigateur) --}}
<div class="modal fade apl-modal" id="aplConfirmer" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-body text-center p-4">
            <div class="apl-sym mx-auto mb-3" style="background:#fef2f2;color:#b91c1c"><i class="fa-solid fa-triangle-exclamation"></i></div>
            <h5 class="fw-bold mb-2">Confirmer</h5>
            <p class="text-muted mb-4" id="aplConfirmerTexte"></p>
            <div class="d-flex gap-2 justify-content-center"><button type="button" class="apl-btn sec" data-bs-dismiss="modal">Annuler</button><button type="button" class="apl-btn pri" id="aplConfirmerOk">Confirmer</button></div>
        </div>
    </div></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Copier
    document.querySelectorAll('[data-copier]').forEach(function (b) {
        b.addEventListener('click', function () {
            navigator.clipboard && navigator.clipboard.writeText(b.dataset.copier);
            const avant = b.innerHTML; b.innerHTML = '<i class="fa-solid fa-check"></i> Copié';
            setTimeout(function () { b.innerHTML = avant; }, 1500);
        });
    });

    // Confirmation centrée
    const modalEl = document.getElementById('aplConfirmer');
    let aEnvoyer = null;
    document.querySelectorAll('form[data-confirmer]').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            if (f.dataset.confirme === '1' || !window.bootstrap) return;
            e.preventDefault(); aEnvoyer = f;
            document.getElementById('aplConfirmerTexte').textContent = f.dataset.confirmer;
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    });
    document.getElementById('aplConfirmerOk').addEventListener('click', function () {
        if (!aEnvoyer) return;
        aEnvoyer.dataset.confirme = '1'; aEnvoyer.requestSubmit ? aEnvoyer.requestSubmit() : aEnvoyer.submit();
    });

    // Type d'application dans la fenêtre « Connecter »
    const majType = function () {
        const t = (document.querySelector('#aplNouvelle input[name=type]:checked') || {}).value || 'maison';
        document.querySelectorAll('#aplNouvelle .apl-si-maison').forEach(el => el.style.display = t === 'maison' ? '' : 'none');
        document.querySelectorAll('#aplNouvelle .apl-si-externe').forEach(el => el.style.display = t === 'externe' ? '' : 'none');
        const owner = document.querySelector('#aplNouvelle input[name=owner_name]'); if (owner) owner.required = t === 'externe';
    };
    document.querySelectorAll('#aplNouvelle input[name=type]').forEach(r => r.addEventListener('change', majType)); majType();
    @if($errors->any() && old('name'))
        window.bootstrap && bootstrap.Modal.getOrCreateInstance(document.getElementById('aplNouvelle')).show();
    @endif

    // Filtres de recherche
    document.querySelectorAll('[data-filtre]').forEach(function (input) {
        input.addEventListener('input', function () {
            const q = input.value.trim().toLowerCase();
            document.querySelectorAll('#' + input.dataset.filtre + ' .apl-row').forEach(r => r.style.display = !q || (r.dataset.nom || '').includes(q) ? '' : 'none');
        });
    });

    // Choix des deux dossiers
    const form = document.getElementById('aplLier');
    if (!form) return;
    const local = document.getElementById('aplLocal'), distant = document.getElementById('aplDistant'), distantNom = document.getElementById('aplDistantNom');
    const resume = document.getElementById('aplResume'), btn = document.getElementById('aplBtnLier');
    let nomLocal = '';
    const maj = function () {
        btn.disabled = !(local.value && distant.value);
        resume.innerHTML = (nomLocal || '<span class="text-muted">Dossier COMPTAFLOW ?</span>') + ' <i class="fa-solid fa-arrows-left-right mx-2 text-muted"></i> ' + (distantNom.value ? distantNom.value.replace(/[<>&]/g, '') : '<span class="text-muted">Dossier {{ addslashes($selection->name ?? '') }} ?</span>');
    };
    const marquer = function (conteneur, input) {
        conteneur.querySelectorAll('.apl-row').forEach(r => r.classList.toggle('sel', r.contains(input)));
    };
    document.querySelectorAll('#aplRowsLocal input[type=radio]').forEach(function (r) {
        r.addEventListener('change', function () { local.value = r.value; nomLocal = r.dataset.nom.replace(/[<>&]/g, ''); marquer(document.getElementById('aplRowsLocal'), r); maj(); });
    });
    const rows = document.getElementById('aplRowsDistant');
    const charger = async function () {
        rows.innerHTML = '<div class="apl-empty"><i class="fa-solid fa-spinner fa-spin"></i>Chargement…</div>';
        const lies = JSON.parse(rows.dataset.lies || '[]');
        try {
            const r = await fetch(rows.dataset.url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const p = await r.json();
            if (!r.ok) throw new Error(p.message || 'Liste indisponible.');
            const data = p.data || [];
            document.getElementById('aplNbDistant').textContent = data.length;
            if (!data.length) { rows.innerHTML = '<div class="apl-empty">Aucun dossier renvoyé par l\'application.</div>'; return; }
            rows.innerHTML = '';
            data.forEach(function (d) {
                const deja = lies.includes(String(d.id));
                const l = document.createElement('label'); l.className = 'apl-row' + (deja ? ' dis' : ''); l.dataset.nom = String(d.name).toLowerCase();
                const i = document.createElement('input'); i.type = 'radio'; i.name = '_distant'; i.value = d.id; i.disabled = deja;
                const s = document.createElement('span'); s.textContent = d.name;
                l.append(i, s);
                if (deja) { const t = document.createElement('span'); t.className = 'apl-chip ok tag'; t.textContent = 'Déjà lié'; l.append(t); }
                i.addEventListener('change', function () { distant.value = d.id; distantNom.value = d.name; marquer(rows, i); maj(); });
                rows.append(l);
            });
        } catch (e) {
            rows.innerHTML = '';
            const box = document.createElement('div'); box.className = 'apl-empty'; box.innerHTML = '<i class="fa-solid fa-plug-circle-xmark"></i>';
            box.append(document.createTextNode(e.message));
            const again = document.createElement('div'); again.className = 'mt-2'; again.innerHTML = '<button type="button" class="apl-btn sec sm">Réessayer</button>';
            again.querySelector('button').addEventListener('click', charger); box.append(again); rows.append(box);
        }
    };
    document.getElementById('aplCharger')?.addEventListener('click', charger);
    maj();
});
</script>
</body>
</html>
