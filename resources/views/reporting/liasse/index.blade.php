<!doctype html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">

@include('components.head')
@include('reporting.liasse.styles')

@php
    $smt = $regime === 'smt';
    $bz = $d['bilan']['actif']['BZ']['net'];
    $dz = $d['bilan']['passif']['DZ']['net'];
    $resultat = $smt ? $d['smt']['resultat']['KZC'] : $d['cr']['XI']['montant'];
    $totalBilan = $smt ? $d['smt']['actif']['GZ'][2] : $bz;
    $equilibre = $smt ? true : round($bz - $dz) == 0;
    $inclus = collect($d['pages'])->where('inclus', true);
@endphp

<style>
    body, .layout-page { background: #e9edf3 !important; }
    .content-wrapper { padding: 0 !important; }
    .lq-barre { position: sticky; top: 0; z-index: 30; background: #fff; border-bottom: 1px solid #dfe5ee; padding: 10px 22px; display: flex; flex-wrap: wrap; align-items: center; gap: 12px; box-shadow: 0 4px 14px -10px rgba(15,23,42,.4); }
    .lq-barre h1 { font-size: 17px !important; font-weight: 800 !important; margin: 0 !important; color: #0f172a; }
    .lq-barre .sous { font-size: 12px; color: #64748b; }
    .content-wrapper .lq-barre > *, .content-wrapper .lq-barre > * > * { width: auto !important; max-width: none !important; flex: 0 0 auto; margin-top: 0 !important; margin-bottom: 0 !important; }
    .content-wrapper .lq-barre > .lq-titre { flex: 1 1 260px; min-width: 0; }
    .lq-regimes { display: inline-flex; background: #f1f5f9; border-radius: 10px; padding: 3px; }
    .lq-regimes a { padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; color: #475569; text-decoration: none; }
    .lq-regimes a.on { background: #fff; color: #00602b; box-shadow: 0 1px 3px rgba(15,23,42,.12); }
    .lq-chip { font-size: 12px; font-weight: 700; padding: 5px 10px; border-radius: 8px; background: #f8fafc; border: 1px solid #e2e8f0; white-space: nowrap; }
    .lq-chip.ok { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
    .lq-chip.ko { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
    .lq-droite { margin-left: auto; display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
    .lq-seg { display: inline-flex; background: #f1f5f9; border-radius: 10px; padding: 3px; }
    .lq-seg button { border: 0; background: transparent; padding: 6px 11px; border-radius: 8px; font-size: 12px; font-weight: 700; color: #475569; }
    .lq-seg button.on { background: #fff; color: #0f172a; box-shadow: 0 1px 3px rgba(15,23,42,.12); }
    .lq-btn { border: 0; border-radius: 10px; padding: 8px 14px; font-size: 12.5px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; }
    .lq-btn.vert { background: #00602b; color: #fff; }
    .lq-btn.clair { background: #f1f5f9; color: #0f172a; }

    .lq-corps { display: grid; grid-template-columns: 270px minmax(0, 1fr); gap: 0; }
    @media (max-width: 1100px) { .lq-corps { grid-template-columns: minmax(0, 1fr); } .lq-sommaire { display: none; } }
    .lq-sommaire { position: sticky; top: 62px; align-self: start; max-height: calc(100vh - 62px); overflow-y: auto; padding: 16px 10px 16px 18px; }
    .lq-sommaire h3 { font-size: 11px !important; letter-spacing: .1em; text-transform: uppercase; color: #64748b; font-weight: 800 !important; margin: 0 0 8px 6px !important; }
    .lq-sommaire a { display: grid; grid-template-columns: 30px minmax(0,1fr); gap: 6px; align-items: center; padding: 6px 8px; border-radius: 8px; color: #0f172a; text-decoration: none; font-size: 12.5px; }
    .lq-sommaire a:hover, .lq-sommaire a.actif { background: #fff; box-shadow: 0 1px 3px rgba(15,23,42,.08); }
    .lq-sommaire a .n { font-weight: 800; color: #00602b; font-size: 11px; text-align: center; }
    .lq-sommaire a.saute { color: #94a3b8; }
    .lq-sommaire a.saute .n { color: #cbd5e1; }
    .lq-sommaire .info { font-size: 11.5px; color: #475569; background: #fff; border-radius: 10px; padding: 10px 12px; margin-top: 12px; line-height: 1.5; }

    .lq-feuilles { padding: 22px 22px 60px; display: flex; flex-direction: column; align-items: center; gap: 26px; min-width: 0; }
    .lq-bloc { width: 210mm; max-width: 100%; }
    .lq-bloc-tete { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; font-size: 12.5px; color: #334155; font-weight: 700; }
    .lq-bloc-tete .num { background: #00602b; color: #fff; border-radius: 6px; padding: 2px 8px; font-size: 11px; }
    .lq-bloc-tete .num.saute { background: #94a3b8; }
    .lq-bloc-tete a { margin-left: auto; font-size: 12px; color: #00602b; text-decoration: none; }
    [id^=feuille-] { scroll-margin-top: 80px; }
    .lq-bloc .lf-feuille { box-shadow: 0 10px 30px -12px rgba(15,23,42,.35); }
    .lq-defile { overflow-x: auto; }
    .lq-bloc.saute .lf-feuille { opacity: .45; }
    .lq-depot { background: #fff; border: 2px dashed #94a3b8; border-radius: 14px; padding: 34px 28px; text-align: center; color: #334155; }
    .lq-depot.survol { border-color: #00602b; background: #f0fdf4; }
    .lq-depot i.grand { font-size: 40px; color: #00602b; }
    .lq-depot h4 { font-size: 16px !important; font-weight: 800 !important; margin: 10px 0 4px !important; }
    .lq-depot p { font-size: 12.5px; color: #64748b; margin: 0 0 14px; }
    .lq-depot.plein { border-style: solid; border-color: #a7f3d0; background: #f0fdf4; text-align: left; display: flex; gap: 16px; align-items: center; }
    .lq-depot.plein .fic { font-weight: 800; color: #0f172a; }
    .lq-depot.plein .actions { margin-left: auto; display: flex; gap: 8px; flex-wrap: wrap; }
    .lq-saisies { width: 210mm; max-width: 100%; background: #fff; border-radius: 14px; padding: 18px 20px; box-shadow: 0 1px 3px rgba(15,23,42,.08); scroll-margin-top: 80px; }
    .lq-saisies h2 { font-size: 16px !important; font-weight: 800 !important; margin: 0 0 2px !important; color: #0f172a; }
    .lq-saisies-tete p { font-size: 12px; color: #64748b; margin: 0 0 10px; }
    .lq-saisies details { border-top: 1px solid #eef2f7; padding: 8px 0; }
    .lq-saisies summary { font-weight: 800; font-size: 13px; color: #00602b; cursor: pointer; padding: 4px 0; }
    .lq-saisies label { font-size: 11.5px; font-weight: 700; color: #334155; margin: 6px 0 3px; display: block; }
    .lq-grille { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 4px 14px; }
    .lq-tab { width: 100%; border-collapse: collapse; font-size: 12px; margin: 4px 0 6px; }
    .lq-tab th { font-size: 11px; color: #475569; font-weight: 700; padding: 3px 4px; text-align: left; }
    .lq-tab td { padding: 2px 3px; }
    .lq-sous { font-size: 12px; font-weight: 800; color: #1e3a8a; margin-top: 8px; }
    .lq-com { margin: 8px 0; }
    .lq-com-tete { display: flex; align-items: center; gap: 8px; }
    .lq-com-tete label { margin: 0; flex: 1; }
    .lq-com-tete .lq-btn { padding: 4px 10px; font-size: 11.5px; }
    .lq-saisies-pied { display: flex; justify-content: flex-end; padding-top: 10px; border-top: 1px solid #eef2f7; }
</style>

<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Liasse <span style="color:#00602b">fiscale</span>'])

            <div class="content-wrapper">
                <div class="lq-barre">
                    <div class="lq-titre">
                        <h1>Liasse {{ $smt ? 'Système minimal de trésorerie' : 'Système normal' }}</h1>
                        <div class="sous">{{ $d['ident']['denomination'] }} · exercice clos le {{ $d['ident']['fin']->format('d/m/Y') }} · {{ $inclus->count() }} feuilles, {{ $d['nbPages'] }} pages</div>
                    </div>
                    <div class="lq-regimes">
                        <a href="{{ route('reporting.liasse.regime', 'sn') }}" class="{{ $smt ? '' : 'on' }}">SN</a>
                        <a href="{{ route('reporting.liasse.regime', 'smt') }}" class="{{ $smt ? 'on' : '' }}">SMT</a>
                    </div>
                    <span class="lq-chip">Total bilan : {{ $nf($totalBilan) ?: '0' }}</span>
                    <span class="lq-chip {{ $resultat >= 0 ? 'ok' : 'ko' }}">Résultat : {{ $nf($resultat) ?: '0' }}</span>
                    @unless($smt)
                        <span class="lq-chip {{ $equilibre ? 'ok' : 'ko' }}">{{ $equilibre ? 'Actif = Passif' : 'Écart actif/passif : ' . $nf($bz - $dz) }}</span>
                    @endunless
                    <div class="lq-droite">
                        <div class="lq-seg" id="lqMode">
                            <button type="button" data-mode="couleur" class="on">Couleur</button>
                            <button type="button" data-mode="nb">Noir &amp; blanc</button>
                        </div>
                        <button type="button" class="lq-btn clair" data-bs-toggle="modal" data-bs-target="#lqIdent"><i class="fas fa-id-card"></i> Identification</button>
                        <a class="lq-btn vert" id="lqTelecharger" href="{{ route('reporting.liasse.pdf', $regime) }}"><i class="fas fa-file-pdf"></i> Télécharger la liasse</a>
                    </div>
                </div>

                @if(session('success'))<div class="alert alert-success m-3 mb-0">{{ session('success') }}</div>@endif
                @if(session('info'))<div class="alert alert-info m-3 mb-0">{{ session('info') }}</div>@endif
                @if($errors->any())<div class="alert alert-danger m-3 mb-0">{{ $errors->first() }}</div>@endif

                <div class="lq-corps">
                    <nav class="lq-sommaire">
                        <h3>Pages de la liasse</h3>
                        @foreach($d['pages'] as $p)
                            <a href="#feuille-{{ $p['code'] }}" class="{{ $p['inclus'] ? '' : 'saute' }}" data-cible="feuille-{{ $p['code'] }}">
                                <span class="n">{{ $p['inclus'] ? ($p['numero_imprime'] ?? '•') : '—' }}</span>
                                <span>{{ $p['titre'] }}@if(!$p['inclus']) <em style="font-size:11px">(sauté)</em>@endif</span>
                            </a>
                        @endforeach
                        <div class="info">
                            Les états sont calculés depuis la balance de l'exercice, selon le SYSCOHADA révisé.
                            Les états 301 et 302 s'ajoutent quand leur PDF est déposé ; absents, ils gardent leur place
                            mais sont sautés à l'impression et dans la numérotation.
                        </div>
                    </nav>

                    <main class="lq-feuilles lf-zone" id="lqZone">
                        @include('reporting.liasse.saisies')
                        @foreach($d['pages'] as $p)
                            <section class="lq-bloc {{ $p['inclus'] ? '' : 'saute' }}" id="bloc-{{ $p['code'] }}">
                                <div class="lq-bloc-tete">
                                    <span class="num {{ $p['inclus'] ? '' : 'saute' }}">{{ $p['inclus'] ? ($p['numero_imprime'] ? '- ' . $p['numero_imprime'] . ' -' : 'hors numérotation') : 'sauté' }}</span>
                                    {{ $p['titre'] }}
                                    @if($p['inclus'] && !$p['fichier'])
                                        <a href="{{ route('reporting.liasse.pdf', $regime) }}?page={{ $p['code'] }}" data-pdf-page><i class="fas fa-download"></i> PDF de cette page</a>
                                    @endif
                                </div>

                                @if($p['fichier'])
                                    @php $a = $d['annexes'][$p['annexe']]; @endphp
                                    <div id="feuille-{{ $p['code'] }}">
                                        @if($a)
                                            <div class="lq-depot plein">
                                                <i class="fas fa-file-pdf" style="font-size:34px;color:#b91c1c"></i>
                                                <div>
                                                    <div class="fic">{{ $a['nom'] }}</div>
                                                    <div style="font-size:12px;color:#475569">{{ $a['pages'] }} page(s) · déposé le {{ $a['date'] }} · inséré derrière l'intercalaire de l'état {{ $p['annexe'] }}</div>
                                                </div>
                                                <div class="actions">
                                                    <a class="lq-btn clair" target="_blank" href="{{ route('reporting.liasse.annexe.voir', [$regime, $p['annexe']]) }}"><i class="fas fa-eye"></i> Voir</a>
                                                    <label class="lq-btn clair" style="cursor:pointer; margin:0;"><i class="fas fa-rotate"></i> Remplacer
                                                        <form method="POST" enctype="multipart/form-data" action="{{ route('reporting.liasse.annexe.deposer', [$regime, $p['annexe']]) }}" style="display:none">@csrf<input type="file" name="fichier" accept="application/pdf" onchange="this.form.submit()"></form>
                                                    </label>
                                                    <form method="POST" action="{{ route('reporting.liasse.annexe.retirer', [$regime, $p['annexe']]) }}" onsubmit="return confirm('Retirer l\'état {{ $p['annexe'] }} de la liasse ?')">@csrf @method('DELETE')
                                                        <button class="lq-btn clair" style="color:#b91c1c"><i class="fas fa-trash"></i> Retirer</button>
                                                    </form>
                                                </div>
                                            </div>
                                        @else
                                            <form class="lq-depot" method="POST" enctype="multipart/form-data" action="{{ route('reporting.liasse.annexe.deposer', [$regime, $p['annexe']]) }}" data-depot>
                                                @csrf
                                                <i class="fas fa-cloud-arrow-up grand"></i>
                                                <h4>Déposer l'état {{ $p['annexe'] }} (PDF)</h4>
                                                <p>{{ $p['annexe'] === '301' ? 'État annuel des salaires.' : 'Rémunérations versées à des non-salariés.' }} Glissez le fichier ici ou choisissez-le.
                                                   Il sera inséré derrière l'intercalaire « État {{ $p['annexe'] }} ». Sans fichier, cette place reste vide et n'est pas numérotée.</p>
                                                <label class="lq-btn vert" style="cursor:pointer"><i class="fas fa-folder-open"></i> Choisir le PDF
                                                    <input type="file" name="fichier" accept="application/pdf" style="display:none" onchange="this.form.submit()">
                                                </label>
                                            </form>
                                        @endif
                                    </div>
                                @else
                                    <div class="lq-defile">@include('reporting.liasse.feuille', ['p' => $p])</div>
                                @endif
                            </section>
                        @endforeach
                    </main>
                </div>
            </div>
            @include('components.footer')
        </div>
    </div>
</div>

<div class="modal fade" id="lqIdent" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border:0;border-radius:16px;">
            <div class="modal-header border-0">
                <div>
                    <h5 class="modal-title fw-bold mb-0">Identification de l'entité</h5>
                    <small class="text-muted">Mêmes informations que dans les paramètres de l'entreprise : une modification ici s'y retrouve, et inversement.</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                @include('parametres.partials.identification_fiscale', ['company' => $d['entreprise']])
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var zone = document.getElementById('lqZone');
    var lien = document.getElementById('lqTelecharger');
    var base = lien.getAttribute('href');
    var boutons = document.querySelectorAll('#lqMode button');
    function appliquer(mode) {
        zone.classList.toggle('lf-nb', mode === 'nb');
        boutons.forEach(function (b) { b.classList.toggle('on', b.dataset.mode === mode); });
        var q = mode === 'nb' ? '?couleur=nb' : '';
        lien.setAttribute('href', base + q);
        document.querySelectorAll('[data-pdf-page]').forEach(function (a) {
            var u = new URL(a.href); u.searchParams.set('couleur', mode); a.href = u.toString();
        });
        try { localStorage.setItem('cf_etats_impression', mode); } catch (e) {}
    }
    boutons.forEach(function (b) { b.addEventListener('click', function () { appliquer(b.dataset.mode); }); });
    var mode = 'couleur';
    try { mode = localStorage.getItem('cf_etats_impression') || 'couleur'; } catch (e) {}
    appliquer(mode);

    // Sommaire : page en cours de lecture.
    var liens = document.querySelectorAll('.lq-sommaire a');
    if ('IntersectionObserver' in window) {
        var obs = new IntersectionObserver(function (entrees) {
            entrees.forEach(function (e) {
                if (e.isIntersecting) {
                    liens.forEach(function (a) { a.classList.toggle('actif', a.dataset.cible === e.target.id.replace('bloc-', 'feuille-')); });
                }
            });
        }, { rootMargin: '-40% 0px -55% 0px' });
        document.querySelectorAll('.lq-bloc').forEach(function (b) { obs.observe(b); });
    }

    // Dépôt par glisser-déposer.
    document.querySelectorAll('[data-depot]').forEach(function (f) {
        var input = f.querySelector('input[type=file]');
        ['dragenter', 'dragover'].forEach(function (ev) { f.addEventListener(ev, function (e) { e.preventDefault(); f.classList.add('survol'); }); });
        ['dragleave', 'drop'].forEach(function (ev) { f.addEventListener(ev, function (e) { e.preventDefault(); f.classList.remove('survol'); }); });
        f.addEventListener('drop', function (e) {
            if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; f.submit(); }
        });
    });

    // Commentaires des notes : proposition (règles, ou IA si elle est active).
    document.querySelectorAll('[data-proposer]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var cible = document.getElementById(btn.dataset.cible);
            var fd = new FormData();
            fd.append('note', btn.dataset.proposer); fd.append('source', btn.dataset.source);
            fd.append('_token', '{{ csrf_token() }}');
            btn.disabled = true;
            fetch('{{ route('reporting.liasse.proposition', $regime) }}', { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } })
                .then(function (r) { if (!r.ok) throw r; return r.json(); })
                .then(function (j) { cible.value = j.texte || ''; cible.focus(); })
                .catch(function () { cible.style.outline = '2px solid #b91c1c'; })
                .finally(function () { btn.disabled = false; });
        });
    });

    // TFT : saisie des lignes FF à FQ, enregistrée à la sortie du champ.
    document.querySelectorAll('[data-tft]').forEach(function (inp) {
        inp.addEventListener('change', function () {
            var fd = new FormData();
            fd.append('ref', inp.dataset.tft); fd.append('valeur', inp.value);
            fd.append('_token', '{{ csrf_token() }}');
            fetch('{{ route('reporting.liasse.tft', $regime) }}', { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } })
                .then(function (r) { if (!r.ok) throw r; location.reload(); })
                .catch(function () { inp.style.outline = '2px solid #b91c1c'; });
        });
    });
})();
</script>
</body>
</html>
