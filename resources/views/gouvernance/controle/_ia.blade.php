{{--
    Indicateurs IA d'une entreprise (coût, performance, précision, quota).
    Reçoit $ia = \App\Services\IA\AuditIa::indicateurs($companyId, $debut, $fin).
--}}
@php
    $giaNb = fn ($v, $d = 0) => number_format((float) $v, $d, ',', ' ');
    $giaPct = fn ($v) => $v === null ? '—' : number_format((float) $v, 1, ',', ' ').' %';
    $giaDuree = fn ($ms) => $ms === null ? '—' : ($ms < 1000 ? $ms.' ms' : number_format($ms / 1000, 1, ',', ' ').' s');
    $giaMax = max(1, collect($ia['par_mois'] ?? [])->max('appels') ?? 1);
    $giaQuota = $ia['quota'] ?? null;
    $giaUnite = fn ($type) => match ($type) { 'montant' => 'FCFA', 'tokens' => 'jetons', default => 'scans' };
@endphp
<style>
.gia { --gia-bleu:#1e40af; --gia-bleu2:#2563eb; --gia-bord:#e5eaf2; --gia-gris:#64748b; --gia-encre:#0f172a; color:var(--gia-encre); }
.gia-tete { display:flex; flex-wrap:wrap; gap:10px; align-items:center; justify-content:space-between; margin-bottom:12px; }
.gia .gia-tete > *, .gia .gia-kpis > *, .gia .gia-bas > * { width:auto !important; max-width:none !important; }
.gia-tete h5 { margin:0; font-size:16px; font-weight:800; }
.gia-tete small { color:var(--gia-gris); font-size:12px; }
.gia-modele { display:inline-flex; align-items:center; gap:6px; font-size:12px; font-weight:700; border-radius:20px; padding:4px 12px; background:#e8effc; color:var(--gia-bleu); }
.gia-modele.off { background:#eef1f5; color:#475569; }
.gia-kpis { display:grid !important; grid-template-columns:repeat(auto-fill, minmax(165px, 1fr)); gap:10px; margin-bottom:14px; }
.gia-kpi { background:#fff; border:1px solid var(--gia-bord); border-radius:12px; padding:12px 14px; }
.gia-kpi span { display:block; font-size:11.5px; color:var(--gia-gris); font-weight:600; }
.gia-kpi strong { display:block; font-size:20px; font-weight:800; color:#173f86; margin-top:2px; }
.gia-kpi em { font-style:normal; font-size:11.5px; color:var(--gia-gris); }
.gia-carte { background:#fff; border:1px solid var(--gia-bord); border-radius:14px; padding:14px 16px; margin-bottom:14px; }
.gia-carte h6 { font-size:13.5px; font-weight:800; margin:0 0 10px; }
.gia-quota-barre { height:10px; border-radius:6px; background:#e2e8f0; overflow:hidden; margin:8px 0 4px; }
.gia-quota-barre span { display:block; height:100%; border-radius:6px; background:var(--gia-bleu2); }
.gia-quota-barre span.plein { background:#dc2626; }
.gia-graph { display:flex; align-items:flex-end; gap:6px; height:150px; padding:6px 0 0; border-bottom:1px solid #cbd5e1; }
.gia .gia-graph > * { width:auto !important; }
.gia-col { flex:1 1 0; display:flex; flex-direction:column; justify-content:flex-end; align-items:center; height:100%; position:relative; min-width:18px; }
.gia-barre { width:70%; max-width:34px; background:var(--gia-bleu2); border-radius:4px 4px 0 0; min-height:0; }
.gia-col:hover .gia-barre { background:var(--gia-bleu); }
.gia-col .gia-val { font-size:10.5px; color:#334155; margin-bottom:3px; }
.gia-col .gia-info { display:none; position:absolute; bottom:calc(100% + 4px); left:50%; transform:translateX(-50%); background:#0f172a; color:#fff; font-size:11px; border-radius:8px; padding:6px 9px; white-space:nowrap; z-index:3; }
.gia-col:hover .gia-info { display:block; }
.gia-mois { display:flex; gap:6px; margin-top:4px; }
.gia .gia-mois > * { width:auto !important; }
.gia-mois span { flex:1 1 0; text-align:center; font-size:10.5px; color:var(--gia-gris); min-width:18px; }
.gia-bas { display:grid !important; grid-template-columns:minmax(0,1.3fr) minmax(0,1fr); gap:14px; }
@media (max-width:1000px){ .gia-bas { grid-template-columns:minmax(0,1fr); } }
.gia-table { width:100%; font-size:12.5px; border-collapse:collapse; }
.gia-table th { font-size:10.5px; text-transform:uppercase; letter-spacing:.04em; color:var(--gia-gris); font-weight:800; padding:6px 8px; border-bottom:1px solid var(--gia-bord); text-align:right; white-space:nowrap; }
.gia-table th:first-child, .gia-table td:first-child { text-align:left; }
.gia-table td { padding:7px 8px; border-bottom:1px solid #f1f5f9; text-align:right; white-space:nowrap; }
.gia-vide { text-align:center; color:var(--gia-gris); font-size:12.5px; padding:16px; }
.gia-note { font-size:11px; color:var(--gia-gris); margin-top:6px; }
</style>

<div class="gia">
    <div class="gia-tete">
        <div>
            <h5><i class="fa-solid fa-microchip me-1 text-primary"></i>Intelligence artificielle</h5>
            <small>Du {{ $ia['periode']['debut']->format('d/m/Y') }} au {{ $ia['periode']['fin']->format('d/m/Y') }}</small>
        </div>
        @if($ia['actif'])
            <span class="gia-modele"><i class="fa-solid fa-circle-check"></i>Modèle : {{ $ia['libelle'] }}</span>
        @else
            <span class="gia-modele off"><i class="fa-solid fa-lock"></i>IA non activée pour cette entreprise</span>
        @endif
    </div>

    <div class="gia-kpis">
        <div class="gia-kpi"><span>Nombre de scans</span><strong>{{ $giaNb($ia['nombre_scans']) }}</strong><em>{{ $giaNb($ia['nombre_chats']) }} échange(s) de chat</em></div>
        <div class="gia-kpi"><span>Coût total</span><strong>{{ $giaNb($ia['cout_total']) }} F</strong><em>FCFA, tous usages</em></div>
        <div class="gia-kpi"><span>Coût par scan</span><strong>{{ $giaNb($ia['cout_par_scan'], 2) }} F</strong><em>moyenne FCFA</em></div>
        <div class="gia-kpi"><span>Temps moyen par scan</span><strong>{{ $giaDuree($ia['temps_moyen_scan_ms']) }}</strong><em>du dépôt à la proposition</em></div>
        <div class="gia-kpi"><span>Taux de réussite</span><strong>{{ $giaPct($ia['taux_reussite']) }}</strong><em>{{ $giaNb($ia['nombre_appels']) }} appel(s)</em></div>
        <div class="gia-kpi"><span>Taux d'échec</span><strong>{{ $giaPct($ia['taux_echec']) }}</strong><em>document illisible, service indisponible…</em></div>
        <div class="gia-kpi"><span>Taux de précision</span><strong>{{ $giaPct($ia['taux_precision']) }}</strong><em>{{ $giaNb($ia['lignes_proposees'] - $ia['lignes_corrigees']) }} / {{ $giaNb($ia['lignes_proposees']) }} lignes validées sans correction</em></div>
        <div class="gia-kpi"><span>Quota du mois</span>
            @if($giaQuota)
                <strong>{{ $giaNb($giaQuota['restant']) }}</strong><em>restant(s) sur {{ $giaNb($giaQuota['limite']) }} {{ $giaUnite($giaQuota['type']) }}</em>
            @else
                <strong>—</strong><em>aucun plafond défini</em>
            @endif
        </div>
    </div>

    @if($giaQuota)
        <div class="gia-carte">
            <h6>Quota mensuel ({{ $giaQuota['libelle'] }})</h6>
            <div class="d-flex justify-content-between small"><span>Consommé : <b>{{ $giaNb($giaQuota['consomme']) }}</b> {{ $giaUnite($giaQuota['type']) }}</span><span>Restant : <b>{{ $giaNb($giaQuota['restant']) }}</b></span></div>
            <div class="gia-quota-barre" role="img" aria-label="{{ $giaQuota['pourcentage'] }} % du quota consommé"><span class="{{ $giaQuota['atteint'] ? 'plein' : '' }}" style="width:{{ $giaQuota['pourcentage'] }}%"></span></div>
            <div class="gia-note">{{ $giaNb($giaQuota['pourcentage'], 1) }} % consommé.@if($giaQuota['atteint']) <b class="text-danger">Quota atteint : l'IA est suspendue jusqu'au mois prochain.</b>@endif</div>
        </div>
    @endif

    <div class="gia-carte">
        <h6>Évolution mensuelle — nombre d'appels à l'IA</h6>
        @if(($ia['nombre_appels'] ?? 0) === 0)
            <div class="gia-vide">Aucune utilisation de l'IA sur la période.</div>
        @else
            <div class="gia-graph">
                @foreach($ia['par_mois'] as $m)
                    <div class="gia-col">
                        <div class="gia-info">{{ $m['libelle'] }} · {{ $m['appels'] }} appel(s) · {{ $giaNb($m['cout']) }} FCFA · réussite {{ $giaPct($m['taux_reussite']) }}</div>
                        @if($m['appels'])<div class="gia-val">{{ $m['appels'] }}</div>@endif
                        <div class="gia-barre" style="height:{{ round($m['appels'] * 100 / $giaMax) }}%"></div>
                    </div>
                @endforeach
            </div>
            <div class="gia-mois">@foreach($ia['par_mois'] as $m)<span>{{ $m['libelle'] }}</span>@endforeach</div>
            <table class="gia-table mt-3">
                <thead><tr><th>Mois</th><th>Appels</th><th>Scans</th><th>Coût (FCFA)</th><th>Réussite</th><th>Précision</th></tr></thead>
                <tbody>
                @foreach(collect($ia['par_mois'])->filter(fn ($m) => $m['appels'] > 0) as $m)
                    <tr><td>{{ $m['libelle'] }}</td><td>{{ $m['appels'] }}</td><td>{{ $m['scans'] }}</td><td>{{ $giaNb($m['cout']) }}</td><td>{{ $giaPct($m['taux_reussite']) }}</td><td>{{ $giaPct($m['taux_precision']) }}</td></tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="gia-bas">
        <div class="gia-carte">
            <h6>Par utilisateur</h6>
            @if(empty($ia['par_utilisateur']))
                <div class="gia-vide">Aucune donnée.</div>
            @else
                <table class="gia-table">
                    <thead><tr><th>Utilisateur</th><th>Appels</th><th>Scans</th><th>Coût (FCFA)</th><th>Réussite</th><th>Précision</th></tr></thead>
                    <tbody>
                    @foreach($ia['par_utilisateur'] as $u)
                        <tr><td>{{ $u['nom'] }}</td><td>{{ $u['appels'] }}</td><td>{{ $u['scans'] }}</td><td>{{ $giaNb($u['cout']) }}</td><td>{{ $giaPct($u['taux_reussite']) }}</td><td>{{ $giaPct($u['taux_precision']) }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </div>
        <div class="gia-carte">
            <h6>Par usage</h6>
            <table class="gia-table">
                <thead><tr><th>Usage</th><th>Appels</th><th>Coût (FCFA)</th><th>Temps moyen</th><th>Réussite</th></tr></thead>
                <tbody>
                @foreach($ia['par_usage'] as $u)
                    <tr><td>{{ $u['libelle'] }}</td><td>{{ $u['appels'] }}</td><td>{{ $giaNb($u['cout']) }}</td><td>{{ $giaDuree($u['temps_moyen_ms']) }}</td><td>{{ $giaPct($u['taux_reussite']) }}</td></tr>
                @endforeach
                </tbody>
            </table>
            <div class="gia-note">Coût calculé à partir des prix par modèle saisis par le Super Admin. Précision : part des lignes proposées validées sans modification.</div>
        </div>
    </div>
</div>
