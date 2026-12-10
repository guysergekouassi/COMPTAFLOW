<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">
@include('components.head')
@include('admin.equipe._styles')
<style>
    .ac-stats { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; margin-bottom:16px; }
    .ac-stat { background:#fff; border:1px solid var(--bord); border-radius:14px; padding:14px 16px; display:flex; align-items:center; gap:12px; }
    .ac-stat i { width:38px; height:38px; border-radius:11px; display:grid; place-items:center; font-size:15px; }
    .ac-stat b { display:block; font-size:20px; line-height:1.1; }
    .ac-stat small { color:var(--gris); }
    .ac-grille { display:grid; grid-template-columns:300px minmax(0,1fr); gap:16px; align-items:start; }
    @media (max-width: 1000px) { .ac-grille { grid-template-columns:minmax(0,1fr); } }
    .ac-liste { padding:12px; position:sticky; top:80px; }
    .ac-liste .eq-recherche { max-width:none; margin-bottom:8px; }
    .ac-personne { display:flex; align-items:center; gap:10px; padding:9px 10px; border-radius:11px; text-decoration:none; color:var(--encre); }
    .ac-personne:hover { background:#f1f5f9; color:var(--encre); }
    .ac-personne.on { background:#e8effc; }
    .ac-personne .eq-avatar { width:32px; height:32px; flex-basis:32px; font-size:11.5px; }
    .ac-personne strong { display:block; font-size:13px; }
    .ac-personne .ac-sous { display:flex; align-items:center; gap:6px; font-size:11.5px; color:var(--gris); }
    .ac-pastille { width:8px; height:8px; border-radius:50%; flex:0 0 8px; }
    .ac-pastille.actif { background:#22c55e; } .ac-pastille.suspendu { background:#f97316; } .ac-pastille.desactive { background:#94a3b8; }
    .ac-fiche-tete { display:flex; align-items:center; gap:14px; flex-wrap:wrap; padding-bottom:16px; border-bottom:1px solid var(--bord); margin-bottom:16px; }
    .ac-fiche-tete .eq-avatar { width:52px; height:52px; flex-basis:52px; font-size:17px; }
    .ac-fiche-tete h3 { font-size:18px !important; font-weight:800 !important; margin:0 !important; }
    .ac-infos { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:10px; margin-bottom:18px; }
    @media (max-width: 900px) { .ac-infos { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    .ac-info { background:#f8fafc; border-radius:12px; padding:10px 12px; }
    .ac-info small { display:block; font-size:11px; text-transform:uppercase; letter-spacing:.05em; color:#94a3b8; font-weight:800; }
    .ac-info span { font-weight:700; }
    .ac-titre { font-size:13px !important; font-weight:800 !important; text-transform:uppercase; letter-spacing:.05em; color:#334155; margin:0 0 10px !important; }
    .ac-acces { display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:8px; margin-bottom:18px; }
    .ac-acces div { border:1px solid var(--bord); border-radius:10px; padding:8px 12px; display:flex; justify-content:space-between; gap:8px; }
    .ac-acces b { color:var(--bleu); }
    .ac-gestes { display:grid; grid-template-columns:repeat(auto-fill,minmax(240px,1fr)); gap:10px; }
    .ac-geste { border:1px solid var(--bord); border-radius:12px; padding:12px 14px; display:flex; flex-direction:column; gap:8px; }
    .ac-geste strong { font-size:13.5px; } .ac-geste p { margin:0; color:var(--gris); font-size:12.5px; }
    .ac-geste form { display:flex; gap:6px; flex-wrap:wrap; margin-top:auto; }
    .ac-geste input[type=text] { flex:1; min-width:120px; border:1px solid var(--bord); border-radius:9px; padding:7px 10px; font-size:13px; outline:none; }
    .ac-note { background:#fff7ed; border:1px solid #fed7aa; color:#9a3412; border-radius:12px; padding:10px 14px; margin-bottom:14px; }
    .ac-protege { background:#f8fafc; border:1px dashed #cbd5e1; border-radius:12px; padding:14px; color:#475569; }
</style>
<body>
<div class="layout-wrapper layout-content-navbar">
<div class="layout-container">
    @include('components.sidebar')
    <div class="layout-page">
        @include('components.header', ['page_title' => 'Contrôle <span class="text-gradient">d\'accès</span>'])
        <div class="content-wrapper">
        <div class="eq-page">
        <div class="eq">
            <div class="eq-tete">
                <p>
                    @if($entreprise)
                        <span class="eq-entreprise"><i class="fa-solid fa-building"></i> {{ $entreprise->company_name }}</span>
                        &nbsp;Qui peut entrer, et ce qu'il peut ouvrir.
                    @else
                        Ouvrez une comptabilité pour en contrôler les accès.
                    @endif
                </p>
                @if(auth()->user()->hasPermission('user_management') || auth()->user()->hasPermission('admin.habilitations.index'))
                    <a class="eq-btn eq-btn-clair" href="{{ route('user_management') }}"><i class="fa-solid fa-users"></i> Équipe & accès</a>
                @endif
            </div>

            @if(session('success'))<div class="eq-alerte ok"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>@endif
            @if(session('error'))<div class="eq-alerte ko"><i class="fa-solid fa-circle-exclamation"></i> {{ session('error') }}</div>@endif
            @if($errors->any())<div class="eq-alerte ko"><i class="fa-solid fa-circle-exclamation"></i> {{ $errors->first() }}</div>@endif

            <div class="ac-stats">
                <div class="ac-stat"><i class="fa-solid fa-user-check" style="background:#ecfdf5;color:#047857"></i><div><b>{{ $compteurs['actif'] }}</b><small>Actifs</small></div></div>
                <div class="ac-stat"><i class="fa-solid fa-user-clock" style="background:#fff7ed;color:#c2410c"></i><div><b>{{ $compteurs['suspendu'] }}</b><small>Suspendus</small></div></div>
                <div class="ac-stat"><i class="fa-solid fa-user-slash" style="background:#f1f5f9;color:#64748b"></i><div><b>{{ $compteurs['desactive'] }}</b><small>Désactivés</small></div></div>
            </div>

            @if($lignes->isEmpty())
                <div class="eq-carte" style="text-align:center;color:#64748b;padding:40px">Aucun membre dans cette entreprise.</div>
            @else
            @php $sel = $lignes->first(fn ($l) => $l['user']->id === $choisi) ?? $lignes->first(); $u = $sel['user']; @endphp
            <div class="ac-grille">
                <div class="eq-carte ac-liste">
                    <div class="eq-recherche"><i class="fa-solid fa-magnifying-glass"></i><input type="search" id="acFiltre" placeholder="Rechercher un membre…" autocomplete="off"></div>
                    @foreach($lignes as $l)
                        <a href="{{ route('admin.access', ['utilisateur' => $l['user']->id]) }}" class="ac-personne {{ $l['user']->id === $u->id ? 'on' : '' }}" data-texte="{{ mb_strtolower($l['user']->name . ' ' . $l['user']->last_name . ' ' . $l['user']->email_adresse) }}">
                            <span class="eq-avatar">{{ $l['user']->initiales }}</span>
                            <span style="min-width:0">
                                <strong>{{ $l['user']->name }} {{ $l['user']->last_name }}</strong>
                                <span class="ac-sous"><span class="ac-pastille {{ $l['statut'] }}"></span>{{ ['actif' => 'Actif', 'suspendu' => 'Suspendu', 'desactive' => 'Désactivé'][$l['statut']] }} · {{ $l['type'] }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>

                <div class="eq-carte">
                    <div class="ac-fiche-tete">
                        <span class="eq-avatar">{{ $u->initiales }}</span>
                        <div style="flex:1;min-width:0">
                            <h3>{{ $u->name }} {{ $u->last_name }}</h3>
                            <span class="eq-muted">{{ $u->email_adresse }}</span>
                        </div>
                        <span class="eq-badge eq-b-{{ $sel['statut'] }}"><span class="eq-point"></span>{{ ['actif' => 'Actif', 'suspendu' => 'Suspendu', 'desactive' => 'Désactivé'][$sel['statut']] }}</span>
                    </div>

                    @if($sel['statut'] === 'suspendu')
                        <div class="ac-note"><i class="fa-solid fa-circle-pause"></i> Suspendu {{ $u->blocked_at ? 'le ' . $u->blocked_at->format('d/m/Y à H:i') : '' }}{{ $sel['bloqueur'] ? ' par ' . $sel['bloqueur']->name . ' ' . $sel['bloqueur']->last_name : '' }}{{ $u->block_reason ? ' — motif : ' . $u->block_reason : '' }}</div>
                    @endif

                    <div class="ac-infos">
                        <div class="ac-info"><small>Rôle</small><span>{{ $sel['type'] }}</span></div>
                        <div class="ac-info"><small>Accès</small><span>{{ $sel['droits']['total'] ? 'Total' : count($sel['droits']['cles']) . ' / ' . $nbHabilitations }}</span></div>
                        <div class="ac-info"><small>Dernière activité</small><span>{{ $u->is_online ? 'En ligne' : ($sel['derniere'] ? \Carbon\Carbon::parse($sel['derniere'])->locale('fr')->diffForHumans() : '—') }}</span></div>
                        <div class="ac-info"><small>Compte</small><span>{{ $sel['rattache'] ? 'Rattaché ici' : 'Autre entreprise' }}</span></div>
                    </div>

                    <h4 class="ac-titre">Ce qu'il peut ouvrir</h4>
                    @if($sel['droits']['total'])
                        <p class="eq-muted" style="margin:0 0 18px">Accès total : toutes les pages de la comptabilité.</p>
                    @elseif(empty($sel['par_section']))
                        <p class="eq-muted" style="margin:0 0 18px">Aucune habilitation : seules les pages ouvertes à tous lui sont accessibles.</p>
                    @else
                        <div class="ac-acces">
                            @foreach($sel['par_section'] as $section => [$n, $sur])
                                <div><span>{{ $section }}</span><b>{{ $n }} / {{ $sur }}</b></div>
                            @endforeach
                        </div>
                    @endif

                    <h4 class="ac-titre">Gestes</h4>
                    @if($sel['protege'])
                        <div class="ac-protege"><i class="fa-solid fa-lock"></i> {{ $sel['motif_protection'] }} : aucun geste possible ici.</div>
                    @else
                    <div class="ac-gestes">
                        @if($sel['rattache'])
                            @if($sel['statut'] === 'suspendu')
                                <div class="ac-geste"><strong>Lever la suspension</strong><p>Le compte retrouve immédiatement ses accès.</p>
                                    <form method="POST" action="{{ route('admin.access.action', [$u->id, 'retablir']) }}">@csrf<button class="eq-btn eq-btn-vert"><i class="fa-solid fa-play"></i> Rétablir</button></form></div>
                            @else
                                <div class="ac-geste"><strong>Suspendre</strong><p>Coupure immédiate, par exemple pendant une absence ou une enquête.</p>
                                    <form method="POST" action="{{ route('admin.access.action', [$u->id, 'suspendre']) }}">@csrf
                                        <input type="text" name="motif" placeholder="Motif (obligatoire)" required maxlength="255">
                                        <button class="eq-btn eq-btn-orange"><i class="fa-solid fa-pause"></i> Suspendre</button></form></div>
                            @endif
                            @if($u->is_active)
                                <div class="ac-geste"><strong>Désactiver le compte</strong><p>La personne ne peut plus se connecter. Ses données restent.</p>
                                    <form method="POST" action="{{ route('admin.access.action', [$u->id, 'desactiver']) }}" onsubmit="return confirm('Désactiver ce compte ?')">@csrf<button class="eq-btn eq-btn-clair"><i class="fa-solid fa-user-slash"></i> Désactiver</button></form></div>
                            @else
                                <div class="ac-geste"><strong>Activer le compte</strong><p>La personne peut de nouveau se connecter.</p>
                                    <form method="POST" action="{{ route('admin.access.action', [$u->id, 'activer']) }}">@csrf<button class="eq-btn eq-btn-vert"><i class="fa-solid fa-user-check"></i> Activer</button></form></div>
                            @endif
                        @endif
                        <div class="ac-geste"><strong>Révoquer l'accès</strong><p>Retire la personne de {{ $entreprise->company_name }}.{{ $sel['rattache'] ? '' : ' Son compte reste actif dans son autre entreprise.' }}</p>
                            <form method="POST" action="{{ route('admin.access.action', [$u->id, 'revoquer']) }}" onsubmit="return confirm('Retirer définitivement l\'accès de {{ addslashes($u->name . ' ' . $u->last_name) }} à cette comptabilité ?')">@csrf<button class="eq-btn eq-btn-rouge"><i class="fa-solid fa-user-xmark"></i> Révoquer</button></form></div>
                        @if(auth()->user()->hasPermission('admin.habilitations.index'))
                            <div class="ac-geste"><strong>Modifier les habilitations</strong><p>Choisir précisément les pages ouvertes.</p>
                                <form><a class="eq-btn eq-btn-clair" href="{{ route('user_management', ['onglet' => 'habilitations', 'utilisateur' => $u->id]) }}"><i class="fa-solid fa-shield-halved"></i> Habilitations</a></form></div>
                        @endif
                    </div>
                    @endif
                </div>
            </div>
            @endif
        </div>
        </div>
        </div>
        @include('components.footer')
    </div>
</div>
</div>
<script>
(function () {
    const f = document.getElementById('acFiltre');
    if (f) f.addEventListener('input', () => {
        const q = f.value.trim().toLowerCase();
        document.querySelectorAll('.ac-personne').forEach(a => a.hidden = q && !a.dataset.texte.includes(q));
    });
})();
</script>
</body>
</html>
