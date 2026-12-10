@php
    $s = $etat['synthese'];
    $t = $etat['totaux'];
    $m = fn ($v) => $v == 0 ? '' : number_format((float) $v, 0, ',', ' ');
    $mm = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $piece = fn ($e) => $e->reference_piece ?: ($e->n_saisie_user ?: $e->n_saisie);
@endphp
<!doctype html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">
@include('components.head')
@include('rapprochement.partials.style')
<style>
    .rb .rb-bandeau { display:flex; flex-wrap:wrap; gap:12px; align-items:center; padding:14px 20px; }
    .content-wrapper .rb .rb-bandeau > * { width:auto !important; }
    .rb .rb-bandeau .rb-titre { flex:1 1 320px; min-width:0; }
    .rb .rb-bandeau .rb-titre b { font-size:16px; }
    .rb .rb-actions { display:flex; flex-wrap:wrap; gap:8px; }
    .content-wrapper .rb .rb-actions > * { width:auto !important; }
    .rb .rb-kpis { display:grid; grid-template-columns:repeat(5, minmax(0,1fr)); gap:12px; margin:16px 0; }
    @media (max-width: 1250px) { .rb .rb-kpis { grid-template-columns:repeat(2, minmax(0,1fr)); } }
    .rb .rb-kpi { background:#fff; border:1px solid var(--bord); border-radius:14px; padding:12px 14px; }
    .rb .rb-kpi small { display:block; font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.04em; color:var(--gris); }
    .rb .rb-kpi b { display:block; font-size:19px; margin-top:4px; font-variant-numeric:tabular-nums; }
    .rb .rb-kpi.ok { border-color:#a7f3d0; background:#f0fdf4; } .rb .rb-kpi.ok b { color:var(--vert); }
    .rb .rb-kpi.ko { border-color:#fecaca; background:#fef2f2; } .rb .rb-kpi.ko b { color:var(--rouge); }
    .rb .rb-solde-form { display:flex; gap:6px; margin-top:6px; }
    .content-wrapper .rb .rb-solde-form > * { width:auto !important; }
    .rb .rb-solde-form input { width:120px !important; border:1px solid #d7deea; border-radius:8px; padding:3px 8px; font-size:12.5px; }
    .rb .rb-outils { display:flex; gap:10px; align-items:center; padding:12px 20px; border-bottom:1px solid var(--bord); flex-wrap:wrap; }
    .content-wrapper .rb .rb-outils > * { width:auto !important; }
    .rb .rb-outils input[type=search] { border:1px solid #d7deea; border-radius:10px; padding:7px 12px; font-size:13px; min-width:260px; }
    .rb .rb-double { display:flex; flex-direction:column; gap:3px; }
    .rb .rb-double .c { color:var(--gris); font-size:12.5px; }
    .rb .rb-double i { width:15px; color:#94a3b8; }
    .rb .rb-table td.choix { width:34px; }
    .rb .rb-table tr.selection td { background:#eff6ff; }
    .rb .rb-section .chev { transition:.15s; margin-right:6px; }
    .rb .rb-section.ferme .chev { transform:rotate(-90deg); }
    .rb .rb-barre { position:sticky; bottom:12px; margin-top:12px; background:#0f172a; color:#fff; border-radius:14px; padding:10px 16px; display:none; align-items:center; gap:14px; box-shadow:0 12px 30px -10px rgba(15,23,42,.5); z-index:5; }
    .content-wrapper .rb .rb-barre > * { width:auto !important; }
    .rb .rb-barre.visible { display:flex; }
    .rb .rb-barre .rb-btn { border-color:transparent; }
    .rb .rb-etat { display:grid; grid-template-columns:1fr 1fr; gap:16px; padding:18px 20px; }
    @media (max-width: 1000px) { .rb .rb-etat { grid-template-columns:1fr; } }
    .rb .rb-etat table { width:100%; border-collapse:collapse; }
    .rb .rb-etat td { padding:7px 4px; border-bottom:1px solid #f1f5f9; }
    .rb .rb-etat td.num { text-align:right; font-variant-numeric:tabular-nums; white-space:nowrap; }
    .rb .rb-etat tr.fort td { font-weight:800; border-top:2px solid #cbd5e1; border-bottom:0; }
    .rb .rb-etat h3 { font-size:13px !important; font-weight:800 !important; text-transform:uppercase; letter-spacing:.04em; color:var(--bleu); margin:0 0 8px !important; }
</style>
<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Rapprochement <span class="text-gradient">bancaire</span>'])
            <div class="content-wrapper">
                <div class="container-xxl flex-grow-1 container-p-y rb">

                    @if(session('success'))<div class="rb-alerte ok"><i class="fa-solid fa-circle-check"></i><div>{{ session('success') }}</div></div>@endif
                    @if(session('error'))<div class="rb-alerte err"><i class="fa-solid fa-triangle-exclamation"></i><div>{{ session('error') }}</div></div>@endif
                    @if($errors->any())<div class="rb-alerte err"><i class="fa-solid fa-triangle-exclamation"></i><div>{{ $errors->first() }}</div></div>@endif

                    <div class="rb-carte">
                        <div class="rb-bandeau">
                            <div class="rb-ico"><i class="fa-solid fa-building-columns"></i></div>
                            <div class="rb-titre">
                                <b>{{ $r->codeJournal->code_journal ?? '—' }} — {{ $r->codeJournal->intitule ?? '' }}</b>
                                <div class="rb-muted">Compte {{ $etat['compte']->numero_de_compte ?? '—' }} · du {{ $r->date_debut->format('d/m/Y') }} au {{ $r->date_fin->format('d/m/Y') }} · relevé « {{ $r->nom_fichier_releve }} » · tolérance {{ $r->tolerance_jours ?? 5 }} j</div>
                            </div>
                            @if($s['equilibre'])<span class="rb-pastille vert"><i class="fa-solid fa-check"></i> Rapprochement équilibré</span>
                            @else<span class="rb-pastille rouge"><i class="fa-solid fa-triangle-exclamation"></i> Écart non expliqué</span>@endif
                            <div class="rb-actions">
                                <form method="POST" action="{{ route('rapprochement.relancer', $r->id) }}">@csrf
                                    <button class="rb-btn" title="Relance l'appariement automatique sur les lignes non rapprochées"><i class="fa-solid fa-rotate"></i> Relancer l'automatique</button></form>
                                <a class="rb-btn" href="{{ route('rapprochement.export', [$r->id, 'excel']) }}"><i class="fa-solid fa-file-excel" style="color:#15803d"></i> Excel</a>
                                <a class="rb-btn" href="{{ route('rapprochement.export', [$r->id, 'pdf']) }}"><i class="fa-solid fa-file-pdf" style="color:#b91c1c"></i> PDF</a>
                                <a class="rb-btn primaire" href="{{ route('rapprochement.index', ['journal' => $r->code_journal_id]) }}"><i class="fa-solid fa-plus"></i> Nouveau</a>
                            </div>
                        </div>
                    </div>

                    <div class="rb-kpis">
                        <div class="rb-kpi">
                            <small>Solde banque au {{ $r->date_fin->format('d/m/Y') }}</small>
                            <b>{{ $mm($s['solde_banque']) }}</b>
                            <form class="rb-solde-form" method="POST" action="{{ route('rapprochement.solde', $r->id) }}">@csrf
                                <input name="solde_banque" value="{{ rtrim(rtrim(number_format($s['solde_banque'], 2, ',', ''), '0'), ',') }}" aria-label="Solde bancaire">
                                <button class="rb-btn petit">Modifier</button>
                            </form>
                        </div>
                        <div class="rb-kpi"><small>Solde comptable au {{ $r->date_fin->format('d/m/Y') }}</small><b>{{ $mm($s['solde_compta']) }}</b><span class="rb-aide">Débit − crédit du compte {{ $etat['compte']->numero_de_compte ?? '' }}</span></div>
                        <div class="rb-kpi"><small>Écart banque − compta</small><b>{{ $mm($s['ecart_brut']) }}</b></div>
                        <div class="rb-kpi"><small>Écart expliqué (suspens)</small><b>{{ $mm($s['ecart_explique']) }}</b></div>
                        <div class="rb-kpi {{ $s['equilibre'] ? 'ok' : 'ko' }}"><small>Écart non expliqué</small><b>{{ $mm($s['ecart_residuel']) }}</b></div>
                    </div>

                    <form method="POST" action="{{ route('rapprochement.pointer', $r->id) }}" id="rbPointage">
                        @csrf
                        <div class="rb-carte">
                            <div class="rb-outils">
                                <input type="search" id="rbRecherche" placeholder="Rechercher un libellé, une pièce, un montant…">
                                <span class="rb-pastille vert">{{ count($etat['rapproches']) }} rapprochée(s)</span>
                                <span class="rb-pastille ambre">{{ $etat['banque_seule']->count() }} à la banque seulement</span>
                                <span class="rb-pastille ambre">{{ $etat['compta_seule']->count() }} en comptabilité seulement</span>
                                <span class="rb-aide" style="margin:0 0 0 auto">Pour rapprocher à la main : cochez une ligne de chaque section non rapprochée.</span>
                            </div>
                            <div style="overflow-x:auto">
                            <table class="rb-table" id="rbTable">
                                <thead><tr><th></th><th>Date</th><th>Libellé</th><th>Réf. / Pièce</th><th class="num">Entrées</th><th class="num">Sorties</th><th class="num"></th></tr></thead>

                                {{-- 1. Rapprochées --}}
                                <tbody>
                                    <tr class="rb-section" data-section="s1"><td colspan="7"><i class="fa-solid fa-chevron-down chev"></i> Lignes rapprochées ({{ count($etat['rapproches']) }})</td></tr>
                                </tbody>
                                <tbody data-corps="s1">
                                @forelse($etat['rapproches'] as $x)
                                    @php $l = $x['ligne']; $e = $x['ecriture']; @endphp
                                    <tr class="rb-ligne-donnee">
                                        <td class="choix">@if($x['pointage']->type_pointage === 'manuel')<span class="rb-pastille bleu" title="Rapproché à la main">M</span>@else<span class="rb-pastille" title="Rapproché automatiquement">A</span>@endif</td>
                                        <td><div class="rb-double"><span><i class="fa-solid fa-building-columns"></i>{{ $l->date_operation->format('d/m/Y') }}</span><span class="c"><i class="fa-solid fa-book"></i>{{ \Carbon\Carbon::parse($e->date)->format('d/m/Y') }}</span></div></td>
                                        <td><div class="rb-double"><span>{{ $l->libelle }}</span><span class="c">{{ $e->description_operation }}</span></div></td>
                                        <td><div class="rb-double"><span>{{ $l->reference ?: '—' }}</span><span class="c">{{ $piece($e) }}</span></div></td>
                                        <td class="num">{{ $m($l->credit) }}</td>
                                        <td class="num">{{ $m($l->debit) }}@if(abs((float) $x['pointage']->ecart) >= 0.01)<div class="rb-pastille rouge" style="margin-top:3px">écart {{ $mm($x['pointage']->ecart) }}</div>@endif</td>
                                        <td class="num">
                                            <button type="submit" form="rbDepointer{{ $x['pointage']->id }}" class="rb-btn petit danger" title="Défaire ce rapprochement"><i class="fa-solid fa-link-slash"></i> Défaire</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="rb-vide">Aucune ligne rapprochée.</td></tr>
                                @endforelse
                                    <tr class="rb-total"><td></td><td colspan="3">Total rapproché</td><td class="num">{{ $mm($t['rapproches']['entrees']) }}</td><td class="num">{{ $mm($t['rapproches']['sorties']) }}</td><td></td></tr>
                                </tbody>

                                {{-- 2. Banque seulement --}}
                                <tbody>
                                    <tr class="rb-section" data-section="s2"><td colspan="7"><i class="fa-solid fa-chevron-down chev"></i> Non rapprochées — présentes à la banque, absentes en comptabilité ({{ $etat['banque_seule']->count() }})</td></tr>
                                </tbody>
                                <tbody data-corps="s2">
                                @forelse($etat['banque_seule'] as $l)
                                    <tr class="rb-ligne-donnee rb-choisissable" data-montant="{{ (float) $l->credit - (float) $l->debit }}">
                                        <td class="choix"><input type="radio" name="ligne_id" value="{{ $l->id }}" aria-label="Choisir cette ligne de relevé"></td>
                                        <td>{{ $l->date_operation->format('d/m/Y') }}</td>
                                        <td>{{ $l->libelle }}</td>
                                        <td>{{ $l->reference ?: '—' }}</td>
                                        <td class="num">{{ $m($l->credit) }}</td>
                                        <td class="num">{{ $m($l->debit) }}</td>
                                        <td></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="rb-vide">Toutes les opérations du relevé sont en comptabilité.</td></tr>
                                @endforelse
                                    <tr class="rb-total"><td></td><td colspan="3">Total à comptabiliser</td><td class="num">{{ $mm($t['banque_seule']['entrees']) }}</td><td class="num">{{ $mm($t['banque_seule']['sorties']) }}</td><td></td></tr>
                                </tbody>

                                {{-- 3. Compta seulement --}}
                                <tbody>
                                    <tr class="rb-section" data-section="s3"><td colspan="7"><i class="fa-solid fa-chevron-down chev"></i> Non rapprochées — présentes en comptabilité, absentes à la banque ({{ $etat['compta_seule']->count() }})</td></tr>
                                </tbody>
                                <tbody data-corps="s3">
                                @forelse($etat['compta_seule'] as $e)
                                    <tr class="rb-ligne-donnee rb-choisissable" data-montant="{{ (float) $e->debit - (float) $e->credit }}">
                                        <td class="choix"><input type="radio" name="ecriture_id" value="{{ $e->id }}" aria-label="Choisir cette écriture"></td>
                                        <td>{{ \Carbon\Carbon::parse($e->date)->format('d/m/Y') }}</td>
                                        <td>{{ $e->description_operation }}</td>
                                        <td>{{ $piece($e) }}</td>
                                        <td class="num">{{ $m($e->debit) }}</td>
                                        <td class="num">{{ $m($e->credit) }}</td>
                                        <td></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="rb-vide">Toutes les écritures de la période figurent sur le relevé.</td></tr>
                                @endforelse
                                    <tr class="rb-total"><td></td><td colspan="3">Total en attente à la banque</td><td class="num">{{ $mm($t['compta_seule']['entrees']) }}</td><td class="num">{{ $mm($t['compta_seule']['sorties']) }}</td><td></td></tr>
                                </tbody>
                            </table>
                            </div>
                        </div>

                        <div class="rb-barre" id="rbBarre">
                            <i class="fa-solid fa-link"></i>
                            <span id="rbBarreTexte">Choisissez une ligne de relevé et une écriture.</span>
                            <button type="submit" class="rb-btn primaire" id="rbBarreBtn" disabled>Rapprocher ces deux lignes</button>
                        </div>
                    </form>
                    @foreach($etat['rapproches'] as $x)
                        <form id="rbDepointer{{ $x['pointage']->id }}" method="POST" action="{{ route('rapprochement.depointer', [$r->id, $x['pointage']->id]) }}" hidden>@csrf @method('DELETE')</form>
                    @endforeach

                    <div class="rb-carte">
                        <div class="rb-carte-tete">
                            <div class="rb-ico"><i class="fa-solid fa-scale-balanced"></i></div>
                            <div><h2>État de rapprochement au {{ $r->date_fin->format('d/m/Y') }}</h2><small>Les suspens de chaque côté expliquent l'écart entre le relevé et la comptabilité.</small></div>
                        </div>
                        <div class="rb-etat">
                            <div>
                                <h3>Côté banque</h3>
                                <table>
                                    <tr><td>Solde du relevé</td><td class="num">{{ $mm($s['solde_banque']) }}</td></tr>
                                    <tr><td>+ Entrées comptabilisées, pas encore à la banque</td><td class="num">{{ $mm($s['compta_seule_entrees']) }}</td></tr>
                                    <tr><td>− Sorties comptabilisées, pas encore à la banque</td><td class="num">{{ $mm($s['compta_seule_sorties']) }}</td></tr>
                                    <tr class="fort"><td>Solde banque rectifié</td><td class="num">{{ $mm($s['banque_rectifie']) }}</td></tr>
                                </table>
                            </div>
                            <div>
                                <h3>Côté comptabilité</h3>
                                <table>
                                    <tr><td>Solde comptable du compte {{ $etat['compte']->numero_de_compte ?? '' }}</td><td class="num">{{ $mm($s['solde_compta']) }}</td></tr>
                                    <tr><td>+ Entrées à la banque, non comptabilisées</td><td class="num">{{ $mm($s['banque_seule_entrees']) }}</td></tr>
                                    <tr><td>− Sorties à la banque, non comptabilisées</td><td class="num">{{ $mm($s['banque_seule_sorties']) }}</td></tr>
                                    <tr class="fort"><td>Solde comptable rectifié</td><td class="num">{{ $mm($s['compta_rectifie']) }}</td></tr>
                                </table>
                            </div>
                        </div>
                        <div style="padding:0 20px 18px">
                            @if($s['equilibre'])
                                <div class="rb-alerte ok" style="margin:0"><i class="fa-solid fa-circle-check"></i><div>Les deux soldes rectifiés sont égaux : l'écart de {{ $mm($s['ecart_brut']) }} est entièrement expliqué par les suspens.</div></div>
                            @else
                                <div class="rb-alerte err" style="margin:0"><i class="fa-solid fa-triangle-exclamation"></i><div>Écart non expliqué de <b>{{ $mm($s['ecart_residuel']) }}</b> : vérifiez le solde du relevé, les écarts sur lignes rapprochées à la main ou les opérations antérieures à la période.</div></div>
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
    document.querySelectorAll('#rbTable tr.rb-section').forEach(tr => tr.addEventListener('click', () => {
        tr.classList.toggle('ferme');
        const corps = document.querySelector(`tbody[data-corps="${tr.dataset.section}"]`);
        corps.style.display = tr.classList.contains('ferme') ? 'none' : '';
    }));

    const recherche = document.getElementById('rbRecherche');
    recherche.addEventListener('input', () => {
        const q = recherche.value.trim().toLowerCase().replace(/\s/g, '');
        document.querySelectorAll('#rbTable tr.rb-ligne-donnee').forEach(tr => {
            tr.style.display = !q || tr.textContent.toLowerCase().replace(/\s/g, '').includes(q) ? '' : 'none';
        });
    });

    const barre = document.getElementById('rbBarre'), texte = document.getElementById('rbBarreTexte'), btn = document.getElementById('rbBarreBtn');
    const fmt = n => Number(n).toLocaleString('fr-FR', { maximumFractionDigits: 2 });
    function maj() {
        const l = document.querySelector('input[name="ligne_id"]:checked');
        const e = document.querySelector('input[name="ecriture_id"]:checked');
        document.querySelectorAll('.rb-choisissable').forEach(tr => tr.classList.toggle('selection', !!tr.querySelector('input:checked')));
        barre.classList.toggle('visible', !!(l || e));
        btn.disabled = !(l && e);
        if (l && e) {
            const ml = parseFloat(l.closest('tr').dataset.montant), me = parseFloat(e.closest('tr').dataset.montant);
            const ecart = ml - me;
            texte.textContent = `Banque ${fmt(ml)} ↔ comptabilité ${fmt(me)}` + (Math.abs(ecart) >= 0.01 ? ` — attention, écart de ${fmt(ecart)}` : ' — montants identiques');
        } else {
            texte.textContent = l ? 'Choisissez maintenant l\'écriture comptable correspondante.' : 'Choisissez maintenant la ligne du relevé correspondante.';
        }
    }
    document.querySelectorAll('.rb-choisissable input').forEach(i => i.addEventListener('change', maj));
    document.querySelectorAll('.rb-choisissable').forEach(tr => tr.addEventListener('click', ev => {
        if (ev.target.tagName !== 'INPUT') { const i = tr.querySelector('input'); i.checked = true; maj(); }
    }));
})();
</script>
</body>
</html>
