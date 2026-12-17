@php
    $t = $registre['totaux'];
    $mm = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $annee = $registre['annee'];
    $ecartsControle = collect($registre['controle'])->filter(fn ($c) => abs($c['ecart']) >= 1)->count();
@endphp
<!doctype html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">
@include('components.head')
<style>
    body, .layout-page { background:#f5f7fb !important; }
    .content-wrapper { padding:1rem 1.5rem 1.5rem !important; }
    .im { --bleu:#1e40af; --bleu2:#2563eb; --bord:#e5eaf2; --gris:#64748b; --texte:#0f172a; color:var(--texte); font-size:13.5px; }
    .im .im-carte { background:#fff; border:1px solid var(--bord); border-radius:16px; box-shadow:0 10px 30px -22px rgba(15,23,42,.35); }
    .im .im-carte + .im-carte { margin-top:16px; }
    .im .im-tete { display:flex; align-items:center; gap:12px; padding:14px 20px; border-bottom:1px solid var(--bord); flex-wrap:wrap; }
    .content-wrapper .im .im-tete > * { width:auto !important; }
    .im .im-tete h2 { font-size:16px !important; font-weight:800 !important; margin:0 !important; }
    .im .im-tete small { color:var(--gris); font-size:12.5px; display:block; }
    .im .im-ico { width:38px; height:38px; flex:0 0 38px; border-radius:11px; display:grid; place-items:center; background:#e8effc; color:var(--bleu); font-size:16px; }
    .im .im-barre { display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin-bottom:16px; }
    .content-wrapper .im .im-barre > * { width:auto !important; }
    .im .im-pastille { display:inline-flex; align-items:center; gap:6px; padding:4px 10px; border-radius:999px; font-size:11.5px; font-weight:700; background:#eef2f7; color:#334155; white-space:nowrap; }
    .im .im-pastille.bleu { background:#e8effc; color:var(--bleu); } .im .im-pastille.vert { background:#dcfce7; color:#15803d; }
    .im .im-pastille.ambre { background:#fef3c7; color:#b45309; } .im .im-pastille.rouge { background:#fee2e2; color:#b91c1c; }
    .im .im-btn { display:inline-flex; align-items:center; gap:7px; border:1px solid var(--bord); background:#fff; color:#1e293b; font-weight:700; font-size:13px; padding:8px 14px; border-radius:10px; text-decoration:none; cursor:pointer; white-space:nowrap; }
    .im .im-btn:hover { background:#f1f5f9; color:var(--bleu); }
    .im .im-btn.primaire { background:var(--bleu2); border-color:var(--bleu2); color:#fff; } .im .im-btn.primaire:hover { background:var(--bleu); }
    .im .im-btn.petit { padding:3px 8px; font-size:12px; border-radius:8px; }
    .im .im-barre select { border:1px solid #d7deea; border-radius:10px; padding:7px 10px; font-size:13px; background:#fff; }
    .im .im-kpis { display:grid; grid-template-columns:repeat(4, minmax(0,1fr)); gap:12px; margin-bottom:16px; }
    @media (max-width: 1100px) { .im .im-kpis { grid-template-columns:repeat(2, minmax(0,1fr)); } }
    .im .im-kpi { background:#fff; border:1px solid var(--bord); border-radius:14px; padding:14px 16px; }
    .im .im-kpi small { display:block; font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.04em; color:var(--gris); }
    .im .im-kpi b { display:block; font-size:20px; margin-top:4px; font-variant-numeric:tabular-nums; }
    .im .im-kpi span { font-size:12px; color:var(--gris); }
    .im table.im-table { width:100%; border-collapse:separate; border-spacing:0; }
    .im .im-table th { background:#f8fafc; color:#475569; font-size:10.5px; text-transform:uppercase; letter-spacing:.04em; font-weight:800; padding:9px 10px; border-bottom:1px solid var(--bord); text-align:left; white-space:nowrap; position:sticky; top:0; z-index:1; }
    .im .im-table td { padding:8px 10px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
    .im .num { text-align:right !important; font-variant-numeric:tabular-nums; white-space:nowrap; }
    .im tr.im-groupe td { background:#f1f5fb; color:var(--bleu); font-weight:800; font-size:12.5px; border-top:1px solid var(--bord); }
    .im tr.im-sous-total td { background:#fafbfd; font-weight:700; font-size:12.5px; }
    .im tr.im-total td { background:#1e40af; color:#fff; font-weight:800; }
    .im tr.im-fiche { cursor:pointer; } .im tr.im-fiche:hover td { background:#f8fbff; }
    .im tr.im-plan td { background:#fbfcfe; padding:0 10px 12px 46px; }
    .im .im-plan-table { width:auto; min-width:640px; border-collapse:collapse; font-size:12.5px; margin-top:4px; }
    .im .im-plan-table th, .im .im-plan-table td { padding:5px 12px; border-bottom:1px solid #eef2f7; }
    .im .im-plan-table th { font-size:10.5px; color:#64748b; text-transform:uppercase; }
    .im .im-plan-table tr.courant td { background:#eff6ff; font-weight:700; }
    .im .chev { transition:.15s; color:#94a3b8; width:14px; } .im tr.ouvert .chev { transform:rotate(90deg); color:var(--bleu2); }
    .im .im-muted { color:var(--gris); }
    .im .im-vide { padding:36px 20px; text-align:center; color:var(--gris); }
    .im .im-grille { display:grid; grid-template-columns:minmax(0,1.25fr) minmax(0,1fr); gap:16px; margin-top:16px; }
    @media (max-width: 1200px) { .im .im-grille { grid-template-columns:minmax(0,1fr); } }
    .im .im-alerte { border-radius:12px; padding:10px 14px; font-size:13px; margin-bottom:14px; display:flex; gap:10px; }
    .content-wrapper .im .im-alerte > * { width:auto !important; }
    .im .im-alerte.ok { background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; }
    .im .im-alerte.err { background:#fef2f2; color:#991b1b; border:1px solid #fecaca; }
    .im .im-note { padding:12px 20px; color:var(--gris); font-size:12px; border-top:1px solid var(--bord); }
</style>
<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Immobilisations <span class="text-gradient">& amortissements</span>'])
            <div class="content-wrapper">
                <div class="container-xxl flex-grow-1 container-p-y im">

                    @if(session('success'))<div class="im-alerte ok"><i class="fa-solid fa-circle-check"></i><div>{{ session('success') }}</div></div>@endif
                    @if(session('error'))<div class="im-alerte err"><i class="fa-solid fa-triangle-exclamation"></i><div>{{ session('error') }}</div></div>@endif

                    <div class="im-barre">
                        @if($exercice)
                            <span class="im-pastille bleu"><i class="fa-regular fa-calendar"></i> Exercice {{ \Carbon\Carbon::parse($exercice->date_debut)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($exercice->date_fin)->format('d/m/Y') }}</span>
                        @endif
                        <form method="GET" class="d-flex gap-2" style="margin:0">
                            <select name="categorie" onchange="this.form.submit()" aria-label="Catégorie">
                                <option value="">Toutes catégories</option>
                                @foreach(['corporelle' => 'Corporelles', 'incorporelle' => 'Incorporelles', 'financiere' => 'Financières'] as $v => $l)
                                    <option value="{{ $v }}" @selected(($filtres['categorie'] ?? '') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                            <select name="statut" onchange="this.form.submit()" aria-label="Statut">
                                <option value="">Tous statuts</option>
                                <option value="en_cours" @selected(($filtres['statut'] ?? '') === 'en_cours')>En service</option>
                                <option value="cede" @selected(($filtres['statut'] ?? '') === 'cede')>Cédées</option>
                            </select>
                        </form>
                        <div style="flex:1"></div>
                        <a href="{{ route('immobilisations.create') }}" class="im-btn primaire"><i class="fa-solid fa-plus"></i> Nouvelle immobilisation</a>
                        <form action="{{ route('immobilisations.generer_dotations') }}" method="POST" style="margin:0"
                              onsubmit="return confirm('Comptabiliser les dotations {{ $annee }} (débit 681x / crédit 28x) pour toutes les fiches en service ?')">
                            @csrf
                            <button class="im-btn"><i class="fa-solid fa-calculator"></i> Comptabiliser les dotations {{ $annee }}</button>
                        </form>
                    </div>

                    <div class="im-kpis">
                        <div class="im-kpi"><small>Valeur brute</small><b>{{ $mm($t['valeur']) }}</b><span>{{ $registre['nb'] }} fiche{{ $registre['nb'] > 1 ? 's' : '' }} — comptes 2x</span></div>
                        <div class="im-kpi"><small>Dotation de l'exercice {{ $annee }}</small><b>{{ $mm($t['dotation']) }}</b><span>dont comptabilisée : {{ $mm($t['dotation_comptabilisee']) }}</span></div>
                        <div class="im-kpi"><small>Amortissements cumulés au {{ $exercice ? \Carbon\Carbon::parse($exercice->date_fin)->format('d/m/Y') : '' }}</small><b>{{ $mm($t['cumul_fin']) }}</b><span>comptes 28x</span></div>
                        <div class="im-kpi"><small>Valeur nette comptable</small><b>{{ $mm($t['vnc']) }}</b><span>valeur brute − amortissements</span></div>
                    </div>

                    <div class="im-carte">
                        <div class="im-tete">
                            <div class="im-ico"><i class="fa-solid fa-city"></i></div>
                            <div style="flex:1"><h2>Registre des immobilisations</h2><small>Par compte de classe 2 — cliquez sur une ligne pour voir son plan d'amortissement.</small></div>
                        </div>
                        @if($registre['groupes']->isEmpty())
                            <div class="im-vide">
                                <i class="fa-solid fa-city" style="font-size:28px;color:#94a3b8"></i>
                                <p class="mt-3 mb-1 fw-bold" style="color:#334155">Aucune immobilisation enregistrée</p>
                                <p class="mb-0">Créez une fiche, ou partez d'une écriture de classe 2 listée ci-dessous.</p>
                            </div>
                        @else
                        <div style="overflow-x:auto">
                        <table class="im-table">
                            <thead><tr>
                                <th></th><th>Code</th><th>Désignation</th><th>Mise en service</th><th class="num">Valeur d'origine</th>
                                <th class="num">Durée / taux</th><th class="num">Annuité</th><th class="num">Cumul début</th>
                                <th class="num">Dotation {{ $annee }}</th><th class="num">Cumul fin</th><th class="num">VNC</th><th></th>
                            </tr></thead>
                            <tbody>
                            @foreach($registre['groupes'] as $g)
                                <tr class="im-groupe"><td colspan="12">{{ $g['compte'] }} — {{ $g['intitule'] }} <span class="im-muted fw-normal">· {{ $g['rubrique'] }}</span></td></tr>
                                @foreach($g['lignes'] as $l)
                                    @php $i = $l['immo']; @endphp
                                    <tr class="im-fiche" data-plan="plan{{ $i->id }}">
                                        <td><i class="fa-solid fa-chevron-right chev"></i></td>
                                        <td class="fw-bold">{{ $i->code }}</td>
                                        <td>{{ $i->libelle }}
                                            @if($i->statut === 'cede')<span class="im-pastille rouge">Cédée</span>@endif
                                            @if($l['plan_incomplet'])<span class="im-pastille ambre" title="Le plan n'amortit pas toute la base : recalculez-le">Plan à recalculer</span>@endif
                                        </td>
                                        <td>{{ $i->date_mise_en_service->format('d/m/Y') }}</td>
                                        <td class="num">{{ $mm($l['valeur']) }}</td>
                                        <td class="num">{{ $i->duree_amortissement }} ans · {{ rtrim(rtrim(number_format($l['taux'], 2, ',', ''), '0'), ',') }} %<div class="im-muted" style="font-size:11px">{{ $i->methode_amortissement === 'degressif' ? 'dégressif' : 'linéaire' }}</div></td>
                                        <td class="num">{{ $mm($l['annuite']) }}</td>
                                        <td class="num">{{ $mm($l['cumul_debut']) }}</td>
                                        <td class="num fw-bold">{{ $mm($l['dotation']) }}
                                            @if($l['dotation'] > 0)<div style="font-size:11px" class="{{ $l['dotation_statut'] === 'comptabilise' ? 'text-success' : 'im-muted' }}">{{ $l['dotation_statut'] === 'comptabilise' ? 'comptabilisée' : 'prévisionnelle' }}</div>@endif
                                        </td>
                                        <td class="num">{{ $mm($l['cumul_fin']) }}</td>
                                        <td class="num fw-bold">{{ $mm($l['vnc']) }}</td>
                                        <td class="num"><a href="{{ route('immobilisations.show', $i->id) }}" class="im-btn petit" title="Ouvrir la fiche"><i class="fa-solid fa-arrow-up-right-from-square"></i></a></td>
                                    </tr>
                                    <tr class="im-plan" id="plan{{ $i->id }}" hidden>
                                        <td colspan="12">
                                            <div class="d-flex align-items-center gap-2 mt-2" style="flex-wrap:wrap">
                                                <b style="font-size:12.5px">Plan d'amortissement</b>
                                                <span class="im-muted" style="font-size:12px">base {{ $mm($l['valeur'] - (float) $i->valeur_residuelle) }} · débit {{ $i->compteDotation->numero_de_compte ?? '681x' }} / crédit {{ $i->compteAmortissement->numero_de_compte ?? '28x' }}</span>
                                                <form method="POST" action="{{ route('immobilisations.recalculer_plan', $i->id) }}" style="margin:0 0 0 auto">@csrf
                                                    <button class="im-btn petit"><i class="fa-solid fa-rotate"></i> Recalculer le plan</button></form>
                                                <a class="im-btn petit" href="{{ route('immobilisations.export_tableau', ['id' => $i->id, 'format' => 'pdf']) }}"><i class="fa-solid fa-file-pdf"></i> PDF</a>
                                            </div>
                                            @if($l['plan']->isEmpty())
                                                <div class="im-muted mt-2">Aucun plan calculé : utilisez « Recalculer le plan ».</div>
                                            @else
                                            <table class="im-plan-table">
                                                <thead><tr><th>Année</th><th class="num">Dotation</th><th class="num">Cumul</th><th class="num">VNC fin</th><th>Statut</th></tr></thead>
                                                <tbody>
                                                @foreach($l['plan'] as $p)
                                                    <tr class="{{ $p->annee == $annee ? 'courant' : '' }}">
                                                        <td>{{ $p->annee }}</td>
                                                        <td class="num">{{ $mm($p->dotation_annuelle) }}</td>
                                                        <td class="num">{{ $mm($p->cumul_amortissement) }}</td>
                                                        <td class="num">{{ $mm($p->valeur_nette_comptable) }}</td>
                                                        <td>@if($p->statut === 'comptabilise')<span class="im-pastille vert">Comptabilisée</span>@else<span class="im-pastille">Prévisionnelle</span>@endif</td>
                                                    </tr>
                                                @endforeach
                                                </tbody>
                                            </table>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                <tr class="im-sous-total">
                                    <td></td><td colspan="3">Total {{ $g['compte'] }}</td>
                                    <td class="num">{{ $mm($g['totaux']['valeur']) }}</td><td></td><td></td>
                                    <td class="num">{{ $mm($g['totaux']['cumul_debut']) }}</td><td class="num">{{ $mm($g['totaux']['dotation']) }}</td>
                                    <td class="num">{{ $mm($g['totaux']['cumul_fin']) }}</td><td class="num">{{ $mm($g['totaux']['vnc']) }}</td><td></td>
                                </tr>
                            @endforeach
                                <tr class="im-total">
                                    <td></td><td colspan="3">Total général</td>
                                    <td class="num">{{ $mm($t['valeur']) }}</td><td></td><td></td>
                                    <td class="num">{{ $mm($t['cumul_debut']) }}</td><td class="num">{{ $mm($t['dotation']) }}</td>
                                    <td class="num">{{ $mm($t['cumul_fin']) }}</td><td class="num">{{ $mm($t['vnc']) }}</td><td></td>
                                </tr>
                            </tbody>
                        </table>
                        </div>
                        @endif
                        <div class="im-note">
                            SYSCOHADA : la dotation de l'exercice est passée au débit du compte 681x (6812 incorporelles, 6813 corporelles) et au crédit du compte 28x correspondant.
                            Linéaire avec prorata temporis la première année ; le reliquat est amorti l'année qui suit la durée.
                        </div>
                    </div>

                    <div class="im-grille">
                        <div class="im-carte">
                            <div class="im-tete">
                                <div class="im-ico"><i class="fa-solid fa-scale-balanced"></i></div>
                                <div style="flex:1"><h2>Contrôle comptabilité ↔ registre</h2><small>Soldes au {{ $exercice ? \Carbon\Carbon::parse($exercice->date_fin)->format('d/m/Y') : '' }} des comptes 2x et 28x face aux fiches (28x : dotations comptabilisées)</small></div>
                                @if($ecartsControle)<span class="im-pastille ambre">{{ $ecartsControle }} écart(s)</span>@else<span class="im-pastille vert">Concordant</span>@endif
                            </div>
                            @if(empty($registre['controle']))
                                <div class="im-vide">Aucun compte de classe 2 mouvementé sur l'exercice.</div>
                            @else
                            <div style="overflow-x:auto">
                            <table class="im-table">
                                <thead><tr><th>Compte</th><th>Intitulé</th><th class="num">Solde comptable</th><th class="num">Registre</th><th class="num">Écart</th></tr></thead>
                                <tbody>
                                @foreach($registre['controle'] as $c)
                                    <tr>
                                        <td class="fw-bold">{{ $c['numero'] }}</td>
                                        <td>{{ $c['intitule'] }} <span class="im-muted" style="font-size:11px">· {{ $c['type'] }}</span></td>
                                        <td class="num">{{ $mm($c['solde']) }}</td>
                                        <td class="num">{{ $mm($c['registre']) }}</td>
                                        <td class="num">@if(abs($c['ecart']) >= 1)<span class="im-pastille ambre">{{ $mm($c['ecart']) }}</span>@else<span class="text-success"><i class="fa-solid fa-check"></i></span>@endif</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                            </div>
                            @endif
                        </div>

                        <div class="im-carte">
                            <div class="im-tete">
                                <div class="im-ico"><i class="fa-solid fa-inbox"></i></div>
                                <div style="flex:1"><h2>Écritures à immobiliser</h2><small>Débits de classe 2 de l'exercice sans fiche</small></div>
                                <span class="im-pastille {{ $registre['a_immobiliser']->count() ? 'ambre' : 'vert' }}">{{ $registre['a_immobiliser']->count() }}</span>
                            </div>
                            @if($registre['a_immobiliser']->isEmpty())
                                <div class="im-vide">Toutes les acquisitions de l'exercice ont leur fiche.</div>
                            @else
                            <div style="overflow-x:auto;max-height:420px">
                            <table class="im-table">
                                <thead><tr><th>Date</th><th>Libellé</th><th>Compte</th><th class="num">Montant</th><th></th></tr></thead>
                                <tbody>
                                @foreach($registre['a_immobiliser'] as $e)
                                    <tr>
                                        <td>{{ \Carbon\Carbon::parse($e->date)->format('d/m/Y') }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit($e->description_operation, 40) }}</td>
                                        <td>{{ $e->planComptable->numero_de_compte ?? '' }}</td>
                                        <td class="num fw-bold">{{ $mm($e->debit) }}</td>
                                        <td class="num"><a class="im-btn petit primaire" href="{{ route('immobilisations.create', ['ecriture_id' => $e->id]) }}"><i class="fa-solid fa-plus"></i> Créer la fiche</a></td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                            </div>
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
document.querySelectorAll('.im tr.im-fiche').forEach(tr => tr.addEventListener('click', ev => {
    if (ev.target.closest('a,button,form')) return;
    const plan = document.getElementById(tr.dataset.plan);
    plan.hidden = !plan.hidden;
    tr.classList.toggle('ouvert', !plan.hidden);
}));
</script>
</body>
</html>
