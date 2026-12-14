<!doctype html>
<html lang="fr" class="layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">
@include('components.head')
<style>
    .pyl { --b:#1e40af; --b2:#2563eb; --bl:#eff4ff; --line:#e5eaf2; --mut:#64748b; --ink:#0f172a; color:var(--ink); }
    .pyl-top { display:flex; flex-wrap:wrap; gap:12px; align-items:center; margin-bottom:18px; }
    .content-wrapper .pyl-top > * { width:auto !important; max-width:none !important; }
    .pyl-top p { flex:1 1 360px; margin:0; color:var(--mut); font-size:13.5px; }
    .pyl-btn { border:0; border-radius:10px; padding:8px 14px; font-weight:700; font-size:12.5px; display:inline-flex; align-items:center; gap:7px; text-decoration:none; cursor:pointer; white-space:nowrap; }
    .pyl-btn.pri { background:var(--b2); color:#fff; } .pyl-btn.pri:hover { background:var(--b); color:#fff; }
    .pyl-btn.sec { background:#fff; color:#1e293b; border:1px solid var(--line); } .pyl-btn.sec:hover { background:#f8fafc; color:#1e293b; }
    .pyl-flow { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; margin-bottom:18px; }
    @media (max-width:1100px) { .pyl-flow { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    .pyl-step { background:#fff; border:1.5px solid var(--line); border-radius:16px; padding:14px 16px; cursor:pointer; text-align:left; position:relative; transition:.15s; }
    .pyl-step:hover { border-color:#bfd0f5; }
    .pyl-step.on { border-color:var(--b2); background:var(--bl); box-shadow:0 6px 18px -10px rgba(37,99,235,.6); }
    .pyl-step .num { font-size:11px; font-weight:800; color:var(--mut); letter-spacing:.06em; text-transform:uppercase; }
    .pyl-step .ic { width:36px; height:36px; border-radius:11px; background:var(--bl); color:var(--b); display:grid; place-items:center; float:right; }
    .pyl-step.on .ic { background:var(--b2); color:#fff; }
    .pyl-step h3 { font-size:14.5px !important; font-weight:800 !important; margin:6px 0 4px !important; }
    .pyl-step p { font-size:12px; color:var(--mut); margin:0; }
    .pyl-step .main { position:absolute; top:-9px; left:14px; background:var(--b2); color:#fff; font-size:10px; font-weight:800; border-radius:999px; padding:2px 9px; }
    .pyl-grid { display:grid; grid-template-columns:minmax(0,1fr) 320px; gap:18px; align-items:start; }
    @media (max-width:1200px) { .pyl-grid { grid-template-columns:minmax(0,1fr); } }
    .pyl-card { background:#fff; border:1px solid var(--line); border-radius:16px; box-shadow:0 1px 2px rgba(15,23,42,.04); }
    .pyl-doc-h { display:flex; flex-wrap:wrap; gap:10px; align-items:center; padding:14px 18px; border-bottom:1px solid var(--line); }
    .content-wrapper .pyl-doc-h > * { width:auto !important; }
    .pyl-doc-h h2 { font-size:16px !important; font-weight:800 !important; margin:0 !important; flex:1 1 auto; }
    .pyl-routes { display:flex; flex-wrap:wrap; gap:6px; padding:10px 18px; border-bottom:1px solid var(--line); background:#fbfcfe; }
    .content-wrapper .pyl-routes > * { width:auto !important; }
    .pyl-routes code { font-size:11.5px; background:var(--bl); color:var(--b); border-radius:7px; padding:3px 8px; }
    .pyl-pre { margin:0; padding:18px; font:12.5px/1.65 ui-monospace,SFMono-Regular,Menlo,monospace; color:#1e293b; white-space:pre-wrap; overflow-wrap:anywhere; max-height:70vh; overflow:auto; background:#fff; border-radius:0 0 16px 16px; }
    .pyl-side { padding:16px 18px; margin-bottom:14px; }
    .pyl-side h4 { font-size:13.5px !important; font-weight:800 !important; margin:0 0 8px !important; display:flex; gap:8px; align-items:center; }
    .pyl-side p, .pyl-side li { font-size:12.5px; color:#334155; }
    .pyl-side ol { padding-left:18px; margin:0; }
    .pyl-side li { margin-bottom:5px; }
    .pyl-dep { display:flex; justify-content:space-between; gap:8px; padding:8px 0; border-bottom:1px solid #f1f5f9; font-size:12px; }
    .content-wrapper .pyl-dep > * { width:auto !important; }
    .pyl-chip { font-size:10.5px; font-weight:800; border-radius:999px; padding:2px 8px; background:#ecfdf5; color:#047857; white-space:nowrap; }
    .pyl-chip.ko { background:#fef2f2; color:#b91c1c; }
</style>
<body>
<div class="layout-wrapper layout-content-navbar">
<div class="layout-container">
@include('components.sidebar')
<div class="layout-page">
@include('components.header', ['page_title' => 'Contrats de payload API'])
<div class="content-wrapper">
<div class="container-xxl flex-grow-1 container-p-y">
<div class="pyl">
    <div class="pyl-top">
        <p>Ce qu'une application — maison ou externe — envoie pour déverser ses écritures dans COMPTAFLOW. Transmettez ces quatre contrats à l'éditeur : ils décrivent exactement l'API en service.</p>
        @if(Route::has('superadmin.integration-docs.index'))<a class="pyl-btn sec" href="{{ route('superadmin.integration-docs.index') }}"><i class="fa-solid fa-book-open"></i> Documentation</a>@endif
        @if(Route::has('superadmin.applications.index'))<a class="pyl-btn sec" href="{{ route('superadmin.applications.index') }}"><i class="fa-solid fa-diagram-project"></i> Applications &amp; liaisons</a>@endif
    </div>

    <div class="pyl-flow">
        @foreach($contrats as $cle => $c)
            <div role="button" tabindex="0" class="pyl-step {{ $cle === 'ecritures' ? 'on' : '' }}" data-contrat="{{ $cle }}">
                @if($cle === 'ecritures')<span class="main">Payload principal</span>@endif
                <span class="ic"><i class="fa-solid {{ $c['icone'] }}"></i></span>
                <span class="num">Étape {{ $loop->iteration }}</span>
                <h3>{{ $c['titre'] }}</h3>
                <p>{{ $c['resume'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="pyl-grid">
        <div>
            @foreach($contrats as $cle => $c)
                <article class="pyl-card" data-panneau="{{ $cle }}" @if($cle !== 'ecritures') hidden @endif>
                    <div class="pyl-doc-h">
                        <h2>{{ $loop->iteration }}. {{ $c['titre'] }}</h2>
                        <button type="button" class="pyl-btn sec" data-copier-de="pyl-pre-{{ $cle }}"><i class="fa-regular fa-copy"></i> Copier</button>
                        <a class="pyl-btn pri" href="{{ route('superadmin.payloads.download', $cle) }}"><i class="fa-solid fa-download"></i> Télécharger le TXT</a>
                    </div>
                    <div class="pyl-routes">@foreach($c['routes'] as $r)<code>{{ $r }}</code>@endforeach</div>
                    @if($c['contenu'] !== null)
                        <pre class="pyl-pre" id="pyl-pre-{{ $cle }}">{{ $c['contenu'] }}</pre>
                    @else
                        <div class="p-4 text-muted">Fichier absent de ce déploiement.</div>
                    @endif
                </article>
            @endforeach
        </div>
        <aside>
            <div class="pyl-card pyl-side">
                <h4><i class="fa-solid fa-route text-primary"></i> Dans l'ordre</h4>
                <ol>
                    <li>Lier l'application (code ou identifiants API).</li>
                    <li>Demander un jeton Bearer pour le dossier lié.</li>
                    <li>Envoyer le référentiel.</li>
                    <li>Déverser les écritures, une opération par appel.</li>
                    <li>Joindre le PDF de l'opération.</li>
                </ol>
            </div>
            <div class="pyl-card pyl-side">
                <h4><i class="fa-solid fa-wand-magic-sparkles text-primary"></i> Détection automatique</h4>
                <p class="mb-0">À la réception, COMPTAFLOW reconnaît seul l'application et le dossier (par le jeton), l'exercice (par la date), les comptes, journaux et tiers (par leur numéro d'origine). Aucun import manuel : les écritures arrivent approuvées et numérotées.</p>
            </div>
            <div class="pyl-card pyl-side">
                <h4><i class="fa-solid fa-inbox text-primary"></i> Derniers dépôts reçus</h4>
                @forelse($depots as $d)
                    <div class="pyl-dep">
                        <span><strong>{{ $d->application ?: '—' }}</strong> → {{ $d->company_name ?: '—' }}<br><span class="text-muted">{{ str_replace(['deposit.ecritures', 'deposit.referentiel', 'deposit.justificatif'], ['Écritures', 'Référentiel', 'Pièce'], $d->event) }} · {{ \Illuminate\Support\Carbon::parse($d->created_at)->format('d/m/Y H:i') }}</span></span>
                        <span class="pyl-chip {{ ($d->http_status ?? 0) >= 400 ? 'ko' : '' }}">{{ $d->http_status }}</span>
                    </div>
                @empty
                    <p class="text-muted mb-0">Aucun dépôt reçu pour l'instant.</p>
                @endforelse
            </div>
        </aside>
    </div>
</div>
</div>
</div>
</div>
</div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-contrat]').forEach(function (b) {
        b.addEventListener('click', function () {
            document.querySelectorAll('[data-contrat]').forEach(x => x.classList.toggle('on', x === b));
            document.querySelectorAll('[data-panneau]').forEach(p => p.hidden = p.dataset.panneau !== b.dataset.contrat);
        });
    });
    document.querySelectorAll('[data-copier-de]').forEach(function (b) {
        b.addEventListener('click', function () {
            const el = document.getElementById(b.dataset.copierDe);
            if (el && navigator.clipboard) navigator.clipboard.writeText(el.textContent);
            const avant = b.innerHTML; b.innerHTML = '<i class="fa-solid fa-check"></i> Copié';
            setTimeout(() => b.innerHTML = avant, 1500);
        });
    });
});
</script>
</body>
</html>
