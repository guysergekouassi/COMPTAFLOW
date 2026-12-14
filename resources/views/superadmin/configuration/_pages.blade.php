{{-- Section « Visibilité des pages » de Configuration (logique : SuperAdminPageControlController). --}}
@php
    $nomsEntreprises = $companies->pluck('company_name', 'id');
    $masqueesPartout = $rules->whereNull('company_id')->where('is_visible', false)->count();
    $reglesEntreprise = $rules->whereNotNull('company_id')->count();
    $etat = function ($routeName) use ($reglesParRoute) {
        $r = $reglesParRoute->get($routeName, collect());
        $globale = $r->firstWhere('company_id', null);
        $masqueesPour = $r->whereNotNull('company_id')->where('is_visible', false)->count();
        $visiblesPour = $r->whereNotNull('company_id')->where('is_visible', true)->count();
        if ($globale && !$globale->is_visible) {
            return ['rouge', 'Masquée partout' . ($visiblesPour ? ' sauf ' . $visiblesPour . ' entreprise(s)' : '')];
        }
        if ($masqueesPour) {
            return ['orange', 'Masquée pour ' . $masqueesPour . ' entreprise(s)'];
        }
        return ['vert', 'Visible partout'];
    };
@endphp

<style>
.vp-intro { display:flex; gap:14px; align-items:center; flex-wrap:wrap; }
.content-wrapper .vp-intro > * { width:auto !important; }
.vp-intro p { flex:1 1 360px; margin:0; font-size:13px; color:#475569; }
.vp-recherche { border:1px solid #dbe3ee; border-radius:10px; padding:8px 12px; font-size:13px; min-width:300px; background:#fff; }
.vp-sections { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; align-items:start; }
@media (max-width:1150px){ .vp-sections { grid-template-columns:minmax(0,1fr); } }
.content-wrapper .vp-sections > * { width:auto !important; }
.vp-page { display:grid; grid-template-columns:minmax(0,1fr) auto auto; gap:10px; align-items:center; padding:9px 20px; border-top:1px solid #f1f5f9; }
.vp-page:hover { background:#fafcff; }
.vp-page b { font-size:13px; color:#0f172a; font-weight:700; display:block; }
.vp-page small { font-size:11px; color:#94a3b8; font-family:ui-monospace, SFMono-Regular, Menlo, monospace; }
.vp-carte-tete { display:flex; justify-content:space-between; align-items:center; padding:14px 20px 10px; }
.content-wrapper .vp-carte-tete > * { width:auto !important; }
.vp-carte-tete h3 { font-size:14.5px !important; font-weight:800 !important; margin:0 !important; color:#0f172a; }
.vp-modal-choix { display:flex; gap:6px; flex-wrap:wrap; }
.content-wrapper .vp-modal-choix > * { width:auto !important; }
.vp-modal-choix label { margin:0 !important; display:flex !important; align-items:center; gap:6px; border:1px solid #dbe3ee; border-radius:10px; padding:7px 11px; font-size:12.5px !important; font-weight:600 !important; color:#334155; cursor:pointer; }
.vp-modal-choix label:has(input:checked) { border-color:#2563eb; background:#eff6ff; color:#1e40af; }
.vp-entreprises { border:1px solid #dbe3ee; border-radius:10px; max-height:200px; overflow:auto; padding:4px 0; margin-top:6px; }
.vp-entreprises label { display:flex !important; gap:8px; align-items:center; margin:0 !important; padding:5px 11px; font-weight:500 !important; font-size:12.5px !important; cursor:pointer; }
.vp-entreprises label:hover { background:#f8fafc; }
.vp-actuelles { background:#f8fafc; border-radius:10px; padding:8px 12px; font-size:12.5px; margin-top:4px; }
.vp-actuelles div { padding:2px 0; }
</style>

<div class="sa-kpis">
    <div class="sa-kpi sa-c-bleu"><div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-table-list"></i></span><span class="sa-kpi-lib">Pages du menu des entreprises</span></div>
        <div class="sa-kpi-val">{{ collect($sections)->sum(fn ($p) => count($p)) }}</div><div class="sa-kpi-bas">Rangées comme dans le menu</div></div>
    <div class="sa-kpi sa-c-rouge"><div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-eye-slash"></i></span><span class="sa-kpi-lib">Masquées partout</span></div>
        <div class="sa-kpi-val">{{ $masqueesPartout }}</div><div class="sa-kpi-bas">Règle générale</div></div>
    <div class="sa-kpi sa-c-orange"><div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-building-user"></i></span><span class="sa-kpi-lib">Règles par entreprise</span></div>
        <div class="sa-kpi-val">{{ $reglesEntreprise }}</div><div class="sa-kpi-bas">Elles priment sur la règle générale</div></div>
    <div class="sa-kpi sa-c-vert"><div class="sa-kpi-haut"><span class="sa-kpi-ico"><i class="fa-solid fa-building"></i></span><span class="sa-kpi-lib">Entreprises</span></div>
        <div class="sa-kpi-val">{{ $companies->count() }}</div><div class="sa-kpi-bas">Concernées par ces règles</div></div>
</div>

<div class="vp-intro">
    <p><i class="fa-solid fa-circle-info text-primary me-1"></i>Une page masquée disparaît du menu et son adresse ne répond plus (page introuvable). Une règle posée pour une entreprise remplace la règle générale pour cette entreprise.</p>
    <input type="search" class="vp-recherche" id="vpRecherche" placeholder="Rechercher une page…">
</div>

@if($rules->count())
<div class="sa-carte flush">
    <div class="sa-carte-tete"><div><h3>Règles en vigueur</h3><p>Supprimer une règle rend à la page son comportement par défaut.</p></div></div>
    <div class="sa-table-zone">
    <table class="sa-table">
        <thead><tr><th>Page</th><th>Portée</th><th>État</th><th>Motif</th><th>Modifiée</th><th></th></tr></thead>
        <tbody>
        @foreach($rules as $r)
            <tr>
                <td><span class="sa-nom">{{ $libellesPages[$r->route_name] ?? $r->route_name }}<small>{{ $r->route_name }}</small></span></td>
                <td>{{ $r->company_id ? ($nomsEntreprises[$r->company_id] ?? 'Entreprise supprimée') : 'Toute l\'application' }}</td>
                <td>@if($r->is_visible)<span class="sa-badge vert">Visible</span>@else<span class="sa-badge rouge">Masquée</span>@endif</td>
                <td>{{ $r->reason ?: '—' }}</td>
                <td>{{ $r->updated_at?->format('d/m/Y') }}</td>
                <td class="d">
                    <form method="POST" action="{{ route('superadmin.pages.rules.delete', $r) }}" data-sa-confirmer="Supprimer cette règle ?" data-sa-detail="La page « {{ $libellesPages[$r->route_name] ?? $r->route_name }} » suivra de nouveau la règle par défaut{{ $r->company_id ? ' pour cette entreprise' : '' }}." data-sa-bouton="Supprimer">
                        @csrf @method('DELETE')
                        <button class="sa-btn gris petit" type="submit" title="Supprimer cette règle"><i class="fa-solid fa-trash"></i></button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
@endif

<div class="vp-sections">
    @foreach($sections as $section => $pages)
        <div class="sa-carte flush" data-vp-section>
            <div class="vp-carte-tete"><h3>{{ $section }}</h3><span class="sa-badge">{{ count($pages) }} page(s)</span></div>
            @foreach($pages as $routeName => $page)
                @php
                    [$teinte, $texte] = $etat($routeName);
                    $actuelles = $reglesParRoute->get($routeName, collect())->map(fn ($r) => ($r->company_id ? ($nomsEntreprises[$r->company_id] ?? '?') : 'Toute l\'application') . ' : ' . ($r->is_visible ? 'visible' : 'masquée'))->values();
                @endphp
                <div class="vp-page" data-vp-page data-recherche="{{ mb_strtolower($section . ' ' . $page['label'] . ' ' . $page['uri']) }}">
                    <div><b>{{ $page['label'] }}</b><small>{{ $page['uri'] }}</small></div>
                    <span class="sa-badge {{ $teinte }}">{{ $texte }}</span>
                    <button type="button" class="sa-btn vide petit" data-sa-ouvrir="vpFenetre"
                            data-route="{{ $routeName }}" data-libelle="{{ $page['label'] }}" data-actuelles='@json($actuelles)'>
                        <i class="fa-solid fa-sliders"></i>Régler
                    </button>
                </div>
            @endforeach
        </div>
    @endforeach
</div>

{{-- Fenêtre de réglage d'une page --}}
<div class="sa-modal-fond" id="vpFenetre" role="dialog" aria-modal="true" aria-labelledby="vpTitre">
    <form class="sa-modal" method="POST" action="{{ route('superadmin.pages.rules.store') }}" id="vpForm">
        @csrf
        <input type="hidden" name="route_name" id="vpRoute">
        <div class="sa-modal-tete"><span class="ico"><i class="fa-solid fa-sliders"></i></span><h4 id="vpTitre">Régler la page</h4></div>
        <div class="sa-modal-corps">
            <div id="vpActuelles" class="vp-actuelles" style="display:none"></div>

            <label>Cette page doit être</label>
            <div class="vp-modal-choix">
                <label><input type="radio" name="is_visible" value="0" checked> <i class="fa-solid fa-eye-slash"></i>Masquée</label>
                <label><input type="radio" name="is_visible" value="1"> <i class="fa-solid fa-eye"></i>Visible</label>
            </div>

            <label>Pour</label>
            <div class="vp-modal-choix">
                <label><input type="radio" name="scope" value="global" checked> Toute l'application</label>
                <label><input type="radio" name="scope" value="company"> Certaines entreprises</label>
            </div>
            <div id="vpZoneEntreprises" style="display:none">
                <div class="vp-entreprises">
                    @foreach($companies as $co)
                        <label><input type="checkbox" name="company_ids[]" value="{{ $co->id }}"> {{ $co->company_name }}</label>
                    @endforeach
                </div>
            </div>

            <label for="vpMotif">Motif <span style="font-weight:500;color:#94a3b8">(facultatif, pour mémoire)</span></label>
            <input type="text" name="reason" id="vpMotif" maxlength="1000" placeholder="Ex. Fonction en cours de refonte">
        </div>
        <div class="sa-modal-pied">
            <button type="button" class="sa-btn gris" data-sa-fermer>Annuler</button>
            <button type="submit" class="sa-btn"><i class="fa-solid fa-floppy-disk"></i>Enregistrer la règle</button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const fen = document.getElementById('vpFenetre');
    fen.addEventListener('sa:ouvert', function (e) {
        const b = e.detail;
        document.getElementById('vpRoute').value = b.dataset.route;
        document.getElementById('vpTitre').textContent = 'Régler « ' + b.dataset.libelle + ' »';
        const act = JSON.parse(b.dataset.actuelles || '[]');
        const zone = document.getElementById('vpActuelles');
        zone.style.display = act.length ? '' : 'none';
        zone.innerHTML = act.length ? '<b>Règles actuelles</b>' : '';
        act.forEach(t => { const d = document.createElement('div'); d.textContent = '• ' + t; zone.appendChild(d); });
        document.querySelectorAll('#vpForm input[name="company_ids[]"]').forEach(c => c.checked = false);
        document.getElementById('vpMotif').value = '';
    });
    const zoneEnt = document.getElementById('vpZoneEntreprises');
    document.querySelectorAll('#vpForm input[name="scope"]').forEach(r => r.addEventListener('change', () => {
        zoneEnt.style.display = document.querySelector('#vpForm input[name="scope"]:checked').value === 'company' ? '' : 'none';
    }));
    document.getElementById('vpForm').addEventListener('submit', function (e) {
        if (document.querySelector('#vpForm input[name="scope"]:checked').value === 'company'
            && !this.querySelector('input[name="company_ids[]"]:checked')) {
            e.preventDefault();
            zoneEnt.querySelector('.vp-entreprises').style.borderColor = '#dc2626';
        }
    });
    document.getElementById('vpRecherche').addEventListener('input', function () {
        const t = this.value.trim().toLocaleLowerCase('fr');
        document.querySelectorAll('[data-vp-section]').forEach(s => {
            let n = 0;
            s.querySelectorAll('[data-vp-page]').forEach(p => { const ok = !t || p.dataset.recherche.includes(t); p.style.display = ok ? '' : 'none'; if (ok) n++; });
            s.style.display = n ? '' : 'none';
        });
    });
});
</script>
