<!doctype html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">

@include('components.head')

@php
    $smt = $regime === 'smt';
    $nbChamps = count($p['fixes']) + count($p['variables']);
    $pret = !$p['blocages'] && $p['validation']['ok'];
    $tableaux = collect($p['recap'])->filter(fn ($t) => $t['fixes'] + $t['variables'] > 0);
    $parTableau = collect($p['fixes'])->groupBy('tableau');
    $varParTableau = collect($p['variables'])->groupBy('tableau');
    $apercu = mb_substr($p['xml'], 0, 60000);
    $tronque = mb_strlen($p['xml']) > 60000;
    $ko = fn ($n) => number_format($n / 1024, 1, ',', ' ') . ' Ko';
@endphp

<style>
    body, .layout-page { background: #e9edf3 !important; }
    .content-wrapper { padding: 0 !important; justify-content: flex-start !important; min-height: 0 !important; }
    .lx-barre { background: #fff; border-bottom: 1px solid #dfe5ee; padding: 10px 22px; display: flex; flex-wrap: wrap; align-items: center; gap: 12px; box-shadow: 0 4px 14px -10px rgba(15,23,42,.4); }
    .content-wrapper .lx-barre > *, .content-wrapper .lx-page > * { width: auto !important; max-width: none !important; margin-top: 0 !important; }
    .content-wrapper .lx-droite > *, .content-wrapper .lx-droite form > * { width: auto !important; max-width: none !important; margin: 0 !important; }
    .content-wrapper .lx-barre > .lx-titre { flex: 1 1 260px; min-width: 0; }
    .lx-barre h1 { font-size: 17px !important; font-weight: 800 !important; margin: 0 !important; color: #0f172a; }
    .lx-barre .sous { font-size: 12px; color: #64748b; }
    .lx-regimes { display: inline-flex; background: #f1f5f9; border-radius: 10px; padding: 3px; }
    .lx-regimes a { padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; color: #475569; text-decoration: none; }
    .lx-regimes a.on { background: #fff; color: #00602b; box-shadow: 0 1px 3px rgba(15,23,42,.12); }
    .lx-droite { margin-left: auto; display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
    .lx-btn { border: 0; border-radius: 10px; padding: 8px 14px; font-size: 12.5px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; cursor: pointer; }
    .lx-btn.vert { background: #00602b; color: #fff; }
    .lx-btn.vert:disabled { background: #94a3b8; cursor: not-allowed; }
    .lx-btn.clair { background: #f1f5f9; color: #0f172a; }
    .lx-btn.petit { padding: 5px 10px; font-size: 12px; }

    .content-wrapper .lx-page { padding: 18px 22px 30px; display: grid; grid-template-columns: minmax(0, 1fr) 360px; gap: 18px; align-items: start; }
    @media (max-width: 1150px) { .content-wrapper .lx-page { grid-template-columns: minmax(0, 1fr); } }
    .content-wrapper .lx-page > .lx-plein { grid-column: 1 / -1; }
    .lx-carte { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px 18px; box-shadow: 0 1px 2px rgba(15,23,42,.04); }
    .lx-carte + .lx-carte { margin-top: 18px; }
    .lx-carte h2 { font-size: 14px !important; font-weight: 800 !important; color: #0f172a; margin: 0 0 12px !important; display: flex; align-items: center; gap: 8px; }
    .lx-carte h2 .lx-compte { margin-left: auto; font-size: 12px; font-weight: 700; color: #64748b; }

    .lx-etat { display: flex; align-items: center; gap: 14px; padding: 14px 18px; border-radius: 14px; border: 1px solid; }
    .lx-etat.ok { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
    .lx-etat.ko { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
    .lx-etat i.fas { font-size: 22px; }
    .lx-etat b { font-size: 14px; display: block; }
    .lx-etat span { font-size: 12.5px; }

    .lx-chiffres { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
    @media (max-width: 700px) { .lx-chiffres { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .lx-chiffre { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 12px; }
    .lx-chiffre small { display: block; font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; }
    .lx-chiffre strong { font-size: 16px; color: #0f172a; word-break: break-all; }

    .lx-dl { display: grid; grid-template-columns: 140px minmax(0, 1fr); gap: 6px 12px; font-size: 12.5px; margin: 0; }
    .lx-dl dt { color: #64748b; font-weight: 600; }
    .lx-dl dd { margin: 0; color: #0f172a; word-break: break-all; }
    .lx-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 11.5px; }

    .lx-bloc { list-style: none; margin: 0; padding: 0; }
    .lx-bloc li { display: flex; gap: 10px; align-items: flex-start; padding: 9px 0; border-top: 1px solid #f1f5f9; font-size: 12.5px; }
    .lx-bloc li:first-child { border-top: 0; }
    .lx-bloc .lx-pastille { flex: 0 0 auto; width: 22px; height: 22px; border-radius: 50%; display: grid; place-items: center; font-size: 11px; background: #fee2e2; color: #b91c1c; }
    .lx-bloc .lx-pastille.av { background: #fef3c7; color: #92400e; }
    .lx-bloc .lx-txt { flex: 1 1 auto; min-width: 0; }
    .lx-bloc .lx-txt b { display: block; color: #0f172a; }
    .lx-bloc .lx-txt small { color: #64748b; }
    .lx-bloc a.lx-btn { flex: 0 0 auto; }

    .lx-onglets { display: inline-flex; background: #f1f5f9; border-radius: 10px; padding: 3px; margin-bottom: 12px; }
    .lx-onglets button { border: 0; background: transparent; padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; color: #475569; }
    .lx-onglets button.on { background: #fff; color: #00602b; box-shadow: 0 1px 3px rgba(15,23,42,.12); }
    .lx-filtre { border: 1px solid #e2e8f0; border-radius: 8px; padding: 6px 10px; font-size: 12.5px; width: 260px; max-width: 100%; margin: 0 0 10px 10px; }
    .lx-tab { border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 8px; overflow: hidden; }
    .lx-tab > summary { list-style: none; cursor: pointer; padding: 8px 12px; display: flex; gap: 10px; align-items: center; font-size: 12.5px; background: #f8fafc; }
    .lx-tab > summary::-webkit-details-marker { display: none; }
    .lx-tab > summary .lx-code { font-weight: 800; color: #00602b; min-width: 110px; }
    .lx-tab > summary .lx-nb { margin-left: auto; color: #64748b; font-weight: 700; white-space: nowrap; }
    .lx-tab[open] > summary { border-bottom: 1px solid #e2e8f0; }
    .lx-table { width: 100%; border-collapse: collapse; font-size: 12px; }
    .lx-table th { text-align: left; font-weight: 700; color: #64748b; padding: 6px 12px; background: #fff; border-bottom: 1px solid #e2e8f0; }
    .lx-table td { padding: 5px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
    .lx-table td.lx-v { text-align: right; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; white-space: pre-wrap; word-break: break-word; max-width: 420px; }
    .lx-table td.lx-v.texte { text-align: left; }
    .lx-xml { background: #0f172a; color: #e2e8f0; border-radius: 10px; padding: 14px 16px; max-height: 560px; overflow: auto; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 11.5px; line-height: 1.5; tab-size: 2; white-space: pre; margin: 0; }
    .lx-xml .b { color: #86efac; } .lx-xml .v { color: #fde68a; }
    .lx-histo { width: 100%; border-collapse: collapse; font-size: 12px; }
    .lx-histo th { text-align: left; color: #64748b; font-weight: 700; padding: 6px 4px; border-bottom: 1px solid #e2e8f0; }
    .lx-histo td { padding: 7px 4px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
    .lx-histo .lx-mono { color: #475569; }
    .lx-note { font-size: 12px; color: #64748b; margin: 10px 0 0; }
    .lx-avert { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; border-radius: 12px; padding: 10px 14px; font-size: 12.5px; }
</style>

<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Fichier XML <span style="color:#00602b">DGI</span>'])

            <div class="content-wrapper">
                <div class="lx-barre">
                    <div class="lx-titre">
                        <h1>Fichier XML de télédéclaration — {{ $smt ? 'Système minimal de trésorerie' : 'Système normal' }}</h1>
                        <div class="sous">{{ $d['ident']['denomination'] }} · exercice clos le {{ $d['ident']['fin']->format('d/m/Y') }} · format EDI e-impots du classeur DGI</div>
                    </div>
                    <div class="lx-regimes">
                        <a href="{{ route('reporting.liasse.xml', 'sn') }}" class="{{ $smt ? '' : 'on' }}">SN</a>
                        <a href="{{ route('reporting.liasse.xml', 'smt') }}" class="{{ $smt ? 'on' : '' }}">SMT</a>
                    </div>
                    <div class="lx-droite">
                        <a class="lx-btn clair" href="{{ route('reporting.liasse.regime', $regime) }}"><i class="fas fa-arrow-left"></i> Retour à la liasse</a>
                        <form method="POST" action="{{ route('reporting.liasse.xml.generer', $regime) }}" class="m-0" id="lxForm">
                            @csrf
                            <button type="submit" class="lx-btn vert" @disabled(!$pret) title="{{ $pret ? 'Générer le fichier et le télécharger' : 'Corrigez d\'abord les points bloquants' }}">
                                <i class="fas fa-file-code"></i> Générer et télécharger
                            </button>
                        </form>
                    </div>
                </div>

                @if(session('error'))<div class="alert alert-danger m-3 mb-0">{{ session('error') }}</div>@endif
                @if(session('info'))<div class="alert alert-info m-3 mb-0">{{ session('info') }}</div>@endif

                <div class="lx-page">
                    <div class="lx-plein">
                        @if($pret)
                            <div class="lx-etat ok"><i class="fas fa-circle-check"></i><div><b>Le fichier est prêt à être généré.</b><span>{{ number_format($nbChamps, 0, ',', ' ') }} champs, conforme au schéma EDI du classeur. Déposez-le ensuite sur e-impots.</span></div></div>
                        @else
                            <div class="lx-etat ko"><i class="fas fa-circle-xmark"></i><div><b>Génération bloquée : {{ count($p['blocages']) }} point{{ count($p['blocages']) > 1 ? 's' : '' }} à corriger dans la liasse.</b><span>Chaque lien ouvre la page de la liasse où se trouve la correction. L'aperçu ci-dessous montre ce qui serait exporté aujourd'hui.</span></div></div>
                        @endif
                        @if($smt)
                            <div class="lx-avert mt-3"><i class="fas fa-triangle-exclamation me-1"></i>
                                Le classeur de la DGI ne génère que la liasse du système normal (type <b>NO</b>). Pour le SMT, le fichier reprend la même enveloppe avec le type <b>SMT</b>
                                et les codes des lignes du modèle SMT (GA…GZ, HA…HZ, KA…KZC) : ce format est une hypothèse, à vérifier sur e-impots avant tout dépôt.
                            </div>
                        @endif
                    </div>

                    <div>
                        @if($p['blocages'])
                            <div class="lx-carte">
                                <h2><i class="fas fa-ban" style="color:#b91c1c"></i> Contrôles bloquants <span class="lx-compte">{{ count($p['blocages']) }}</span></h2>
                                <ul class="lx-bloc">
                                    @foreach($p['blocages'] as $i => $b)
                                        <li>
                                            <span class="lx-pastille"><i class="fas fa-xmark"></i></span>
                                            <div class="lx-txt"><b>{{ $b['titre'] }}</b>@if($b['correction'])<small>{{ $b['correction'] }}</small>@endif</div>
                                            @if($liens[$i])<a class="lx-btn clair petit" href="{{ $liens[$i] }}"><i class="fas fa-pen"></i> Corriger</a>@endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="lx-carte">
                            <h2><i class="fas fa-eye" style="color:#00602b"></i> Aperçu du fichier</h2>
                            <div class="d-flex flex-wrap align-items-start">
                                <div class="lx-onglets" id="lxOnglets">
                                    <button type="button" class="on" data-vue="tableaux">Par tableau</button>
                                    <button type="button" data-vue="brut">XML brut</button>
                                </div>
                                <input type="search" class="lx-filtre" id="lxFiltre" placeholder="Filtrer : code, libellé ou valeur…" aria-label="Filtrer les champs">
                            </div>

                            <div data-panneau="tableaux">
                                @foreach($tableaux as $t)
                                    <details class="lx-tab" data-tab>
                                        <summary><span class="lx-code">{{ $t['code'] }}</span><span>{{ $t['titre'] }}</span>
                                            <span class="lx-nb">{{ $t['fixes'] + $t['variables'] }} champ{{ $t['fixes'] + $t['variables'] > 1 ? 's' : '' }}{{ $t['lignes'] ? ' · ' . $t['lignes'] . ' ligne' . ($t['lignes'] > 1 ? 's' : '') : '' }}</span></summary>
                                        <table class="lx-table">
                                            @if($t['fixes'])
                                                <tr><th style="width:190px">Code</th><th>Libellé</th><th style="text-align:right">Valeur</th></tr>
                                                @foreach($parTableau[$t['code']] ?? [] as $f)
                                                    <tr data-ligne><td class="lx-mono">{{ $f['code'] }}</td><td>{{ $f['libelle'] }}</td><td class="lx-v {{ is_numeric($f['valeur']) ? '' : 'texte' }}">{{ $f['valeur'] }}</td></tr>
                                                @endforeach
                                            @endif
                                            @if($t['variables'])
                                                <tr><th style="width:190px">Colonne</th><th>Libellé · ligne</th><th style="text-align:right">Valeur</th></tr>
                                                @foreach($varParTableau[$t['code']] ?? [] as $v)
                                                    <tr data-ligne><td class="lx-mono">{{ $v['colonne'] }}</td><td>{{ $v['libelle'] }} · ligne {{ $v['ligne'] }}</td><td class="lx-v {{ is_numeric($v['valeur']) ? '' : 'texte' }}">{{ $v['valeur'] }}</td></tr>
                                                @endforeach
                                            @endif
                                        </table>
                                    </details>
                                @endforeach
                            </div>
                            <div data-panneau="brut" hidden>
                                <pre class="lx-xml">{!! preg_replace(['/(&lt;\/?[A-Za-z]+(?: [^&]*?)?\/?&gt;)/', '/(&gt;)([^&\r\n]+)(&lt;\/)/'], ['<span class="b">$1</span>', '$1<span class="v">$2</span>$3'], e($apercu)) !!}</pre>
                                @if($tronque)<p class="lx-note">Aperçu limité aux 60 000 premiers caractères ; le fichier téléchargé est complet ({{ $ko(strlen($p['xml'])) }}).</p>@endif
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="lx-carte">
                            <h2><i class="fas fa-file-lines" style="color:#00602b"></i> Ce qui sera exporté</h2>
                            <div class="lx-chiffres mb-3" style="grid-template-columns: repeat(2, minmax(0, 1fr))">
                                <div class="lx-chiffre"><small>Champs fixes</small><strong>{{ number_format(count($p['fixes']), 0, ',', ' ') }}</strong></div>
                                <div class="lx-chiffre"><small>Champs variables</small><strong>{{ number_format(count($p['variables']), 0, ',', ' ') }}</strong></div>
                                <div class="lx-chiffre"><small>Tableaux remplis</small><strong>{{ $tableaux->count() }}</strong></div>
                                <div class="lx-chiffre"><small>Taille</small><strong>{{ $ko(strlen($p['xml'])) }}</strong></div>
                            </div>
                            <dl class="lx-dl">
                                <dt>Type</dt><dd><b>{{ $p['type'] }}</b> ({{ $smt ? 'système minimal de trésorerie' : 'système normal' }})</dd>
                                <dt>NCC</dt><dd>{!! $p['ncc'] !== '' ? e($p['ncc']) : '<span style="color:#b91c1c;font-weight:700">non renseigné</span>' !!}</dd>
                                <dt>Exercice</dt><dd>{{ $p['exercice'] }}</dd>
                                <dt>Nom du fichier</dt><dd class="lx-mono">{{ $p['nom_fichier'] }}</dd>
                                <dt>Schéma EDI</dt><dd>{!! $p['validation']['ok'] ? '<span style="color:#065f46;font-weight:700">bien formé et conforme</span>' : '<span style="color:#b91c1c;font-weight:700">non conforme</span>' !!}</dd>
                                <dt>Encodage</dt><dd>UTF-8</dd>
                            </dl>
                            <p class="lx-note">Valeurs reprises de la liasse affichée : montants arrondis au franc, pourcentages en fraction (25 % = 0.25), dates au format jj/mm/aaaa. Une case de saisie vide n'est pas exportée.</p>
                        </div>

                        @if($p['alertes'])
                            <div class="lx-carte">
                                <h2><i class="fas fa-triangle-exclamation" style="color:#b45309"></i> À vérifier <span class="lx-compte">{{ count($p['alertes']) }}</span></h2>
                                <ul class="lx-bloc">
                                    @foreach($p['alertes'] as $a)
                                        <li><span class="lx-pastille av"><i class="fas fa-exclamation"></i></span><div class="lx-txt">{{ $a['titre'] }}</div></li>
                                    @endforeach
                                </ul>
                                <p class="lx-note">Ces points n'empêchent pas la génération.</p>
                            </div>
                        @endif

                        <div class="lx-carte">
                            <h2><i class="fas fa-clock-rotate-left" style="color:#00602b"></i> Fichiers générés <span class="lx-compte">exercice {{ $p['exercice'] }}</span></h2>
                            @if($historique)
                                <table class="lx-histo">
                                    <tr><th>Date</th><th>Auteur</th><th>Empreinte</th><th></th></tr>
                                    @foreach($historique as $h)
                                        <tr>
                                            <td>{{ \Carbon\Carbon::parse($h->created_at)->format('d/m/Y H:i') }}<br><small class="text-muted">{{ $h->type_liasse }} · {{ $h->nb_champs }} champs</small></td>
                                            <td>{{ $h->auteur ?: '—' }}</td>
                                            <td class="lx-mono" title="SHA-256 : {{ $h->empreinte }}">{{ substr($h->empreinte, 0, 12) }}…</td>
                                            <td><a class="lx-btn clair petit" href="{{ route('reporting.liasse.xml.telecharger', $h->id) }}" title="{{ $h->nom_fichier }}" aria-label="Télécharger {{ $h->nom_fichier }}"><i class="fas fa-download"></i></a></td>
                                        </tr>
                                    @endforeach
                                </table>
                            @else
                                <p class="lx-note mt-0">Aucun fichier généré pour cet exercice.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            @include('components.footer')
        </div>
    </div>
</div>

<script>
(function () {
    var onglets = document.querySelectorAll('#lxOnglets button');
    onglets.forEach(function (b) {
        b.addEventListener('click', function () {
            onglets.forEach(function (o) { o.classList.toggle('on', o === b); });
            document.querySelectorAll('[data-panneau]').forEach(function (p) { p.hidden = p.dataset.panneau !== b.dataset.vue; });
            document.getElementById('lxFiltre').hidden = b.dataset.vue !== 'tableaux';
        });
    });
    var filtre = document.getElementById('lxFiltre');
    filtre.addEventListener('input', function () {
        var q = filtre.value.trim().toLowerCase();
        document.querySelectorAll('[data-tab]').forEach(function (t) {
            var vus = 0;
            t.querySelectorAll('[data-ligne]').forEach(function (l) {
                var ok = !q || l.textContent.toLowerCase().indexOf(q) >= 0 || t.querySelector('summary').textContent.toLowerCase().indexOf(q) >= 0;
                l.hidden = !ok; if (ok) vus++;
            });
            t.hidden = !vus;
            t.open = !!q && vus > 0;
        });
    });
    // Le téléchargement ne quitte pas la page : l'historique est rafraîchi juste après.
    var form = document.getElementById('lxForm');
    form.addEventListener('submit', function () { setTimeout(function () { location.reload(); }, 1500); });
})();
</script>
</body>
</html>
