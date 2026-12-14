{{--
    Lignes de trésorerie (classe 5, hors 58 / 59) sans poste sur une période :
    le détail de la ligne « Non affecté » du plan de trésorerie mensuel.
    L'affectation passe par le mécanisme existant (postetresorerie.store_quick),
    le même que dans la liste des écritures.
--}}
<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free">

@include('components.head')

<style>
    body, .layout-page { background: #f5f7fb !important; }
    .content-wrapper.na-page { padding: 10px 20px 18px !important; min-height: 0 !important; display: block !important; }
    .na-page .na-top > *, .na-page .na-tools > *, .na-page .na-form > *, .na-page .na-bulk > * { width: auto !important; max-width: none !important; }
    .na-page { --bleu: #1e40af; --bord: #e5eaf2; --gris: #64748b; --encre: #0f172a; }
    .na-top { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 12px; }
    .na-intro { flex: 2 1 380px; background: #fff; border: 1px solid var(--bord); border-radius: 14px; padding: 10px 14px; font-size: 12.5px; color: var(--gris); }
    .na-intro a { color: var(--bleu); font-weight: 700; }
    .na-kpi { flex: 1 1 180px; background: #fff; border: 1px solid var(--bord); border-radius: 14px; padding: 10px 14px; }
    .na-kpi label { display: block; margin: 0; font-size: 10.5px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #94a3b8; }
    .na-kpi strong { display: block; font-size: 17px; font-weight: 800; color: var(--encre); font-variant-numeric: tabular-nums; }
    .na-kpi.warn strong { color: #b45309; }
    .na-card { background: #fff; border: 1px solid var(--bord); border-radius: 14px; box-shadow: 0 10px 30px -24px rgba(15, 23, 42, .45); }
    .na-tools { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; padding: 10px 14px; border-bottom: 1px solid #eef2f7; }
    .na-form { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin: 0; }
    .na-in { height: 36px; border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; padding: 0 10px; font-size: 13px; color: var(--encre); }
    .na-btn { height: 36px; border-radius: 10px; font-size: 12.5px; font-weight: 800; display: inline-flex; align-items: center; gap: 6px; padding: 0 12px; border: 1px solid #e2e8f0; background: #fff; color: #475569; white-space: nowrap; text-decoration: none; }
    .na-btn:hover { background: #f8fafc; color: var(--encre); }
    .na-btn.pri { background: var(--bleu); border-color: var(--bleu); color: #fff; }
    .na-btn.pri:hover { background: #1e3a8a; color: #fff; }
    .na-btn[disabled] { opacity: .55; pointer-events: none; }
    .na-spacer { flex: 1 1 0; }
    .na-bulk { display: flex; gap: 8px; align-items: center; }
    .na-scroll { overflow: auto; max-height: calc(100vh - 330px); min-height: 200px; }
    table.na-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 12.5px; }
    .na-table thead th { position: sticky; top: 0; z-index: 2; background: #f8fafc; color: #64748b; font-size: 10.5px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; padding: 9px 10px; border-bottom: 1px solid #e2e8f0; white-space: nowrap; text-align: left; }
    .na-table thead th.r { text-align: right; }
    .na-table td { padding: 7px 10px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; color: #1e293b; }
    .na-table tbody tr:hover td { background: #f6f9ff; }
    .na-table tr.fait td { background: #f0fdf4 !important; }
    .na-num { text-align: right; white-space: nowrap; font-weight: 700; font-variant-numeric: tabular-nums; }
    .na-num.d { color: #1e3a8a; } .na-num.c { color: #047857; }
    .na-compte { font-weight: 700; } .na-sub { display: block; font-size: 10.5px; color: #94a3b8; }
    .na-desc { max-width: 300px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .na-jnl { display: inline-block; padding: 2px 8px; border-radius: 6px; background: #eff6ff; color: var(--bleu); border: 1px solid #dbeafe; font-size: 11px; font-weight: 800; }
    .na-aff { display: flex; gap: 6px; align-items: center; }
    .na-aff select { height: 30px; font-size: 12px; max-width: 220px; }
    .na-ok { color: #047857; font-weight: 700; font-size: 12px; white-space: nowrap; }
    .na-vide { text-align: center; padding: 46px 16px !important; color: var(--gris); }
    .na-vide i { display: block; font-size: 38px; color: #86efac; margin-bottom: 6px; }
    .na-vide strong { display: block; color: var(--encre); font-size: 14px; }
    .na-foot { display: flex; justify-content: space-between; align-items: center; padding: 8px 14px; border-top: 1px solid var(--bord); font-size: 12px; color: var(--gris); }
    .na-foot nav .pagination { margin: 0; }
</style>

<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Trésorerie <span class="text-gradient">non affectée</span>'])

            <div class="content-wrapper na-page">
                <div class="na-top">
                    <div class="na-intro">
                        Lignes des comptes de trésorerie (classe 5, hors virements internes 58 et dépréciations 59) sans poste de trésorerie
                        du <strong>{{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }}</strong> au <strong>{{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</strong>.
                        Elles forment la ligne « Non affecté » du plan de trésorerie mensuel. Choisissez un poste pour chacune, ou pour une sélection.
                        <br><a href="{{ route('postetresorerie.index') }}"><i class="bx bx-left-arrow-alt"></i> Retour aux postes de trésorerie</a>
                    </div>
                    <div class="na-kpi {{ $totaux->n ? 'warn' : '' }}"><label>Lignes sans poste</label><strong id="naReste">{{ (int) $totaux->n }}</strong></div>
                    <div class="na-kpi"><label>Encaissements</label><strong>{{ number_format((float) $totaux->d, 0, ',', ' ') }}</strong></div>
                    <div class="na-kpi"><label>Décaissements</label><strong>{{ number_format((float) $totaux->c, 0, ',', ' ') }}</strong></div>
                </div>

                <div class="na-card">
                    <div class="na-tools">
                        <form class="na-form" method="GET" action="{{ route('postetresorerie.non_affectes') }}">
                            <input type="date" name="start_date" class="na-in" value="{{ $startDate }}" aria-label="Du">
                            <input type="date" name="end_date" class="na-in" value="{{ $endDate }}" aria-label="Au">
                            <button type="submit" class="na-btn"><i class="bx bx-filter-alt"></i> Appliquer</button>
                        </form>
                        <span class="na-spacer"></span>
                        @if ($peutAffecter && $lignes->total())
                            <div class="na-bulk">
                                <select class="na-in na-select" id="naPosteLot" aria-label="Poste pour la sélection">
                                    @include('Poste.partials.options_postes')
                                </select>
                                <button type="button" class="na-btn pri" id="naAffecterLot" disabled><i class="bx bx-check-double"></i> Affecter la sélection (<span id="naNbSel">0</span>)</button>
                            </div>
                            <form action="{{ route('postetresorerie.repair') }}" method="POST" class="m-0" title="Rattache chaque ligne au poste de son compte de trésorerie (créé au besoin)">
                                @csrf
                                <button type="submit" class="na-btn"><i class="bx bx-sync"></i> Lier automatiquement</button>
                            </form>
                        @endif
                    </div>
                    <div class="na-scroll">
                        <table class="na-table">
                            <thead>
                                <tr>
                                    @if ($peutAffecter)<th style="width:28px"><input type="checkbox" id="naTout" aria-label="Tout sélectionner"></th>@endif
                                    <th>Date</th>
                                    <th>N° saisie</th>
                                    <th>Journal</th>
                                    <th>Compte</th>
                                    <th>Libellé</th>
                                    <th class="r">Encaissement</th>
                                    <th class="r">Décaissement</th>
                                    <th>Poste de trésorerie</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($lignes as $l)
                                    <tr data-id="{{ $l->id }}">
                                        @if ($peutAffecter)<td><input type="checkbox" class="na-sel" value="{{ $l->id }}" aria-label="Sélectionner"></td>@endif
                                        <td style="white-space:nowrap">{{ \Carbon\Carbon::parse($l->date)->format('d/m/Y') }}</td>
                                        <td style="font-weight:700">{{ $l->n_saisie }}</td>
                                        <td>@if($l->codeJournal)<span class="na-jnl">{{ $l->codeJournal->code_journal }}</span>@endif</td>
                                        <td><span class="na-compte">{{ $l->planComptable->numero_de_compte ?? '' }}</span><span class="na-sub">{{ $l->planComptable->intitule ?? '' }}</span></td>
                                        <td><div class="na-desc" title="{{ $l->description_operation }}">{{ $l->description_operation }}</div>
                                            @if($l->reference_piece)<span class="na-sub">Réf. {{ $l->reference_piece }}</span>@endif</td>
                                        <td class="na-num d">{{ (float) $l->debit > 0 ? number_format((float) $l->debit, 2, ',', ' ') : '' }}</td>
                                        <td class="na-num c">{{ (float) $l->credit > 0 ? number_format((float) $l->credit, 2, ',', ' ') : '' }}</td>
                                        <td class="na-cell">
                                            @if ($peutAffecter)
                                                <div class="na-aff">
                                                    <select class="na-in na-select" aria-label="Poste">
                                                        @include('Poste.partials.options_postes')
                                                    </select>
                                                    <button type="button" class="na-btn pri na-affecter" style="height:30px"><i class="bx bx-check"></i></button>
                                                </div>
                                            @else
                                                <span class="na-sub">Non affecté</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="9" class="na-vide"><i class="bx bx-check-circle"></i><strong>Aucune ligne sans poste</strong>Toutes les lignes de trésorerie de la période ont un poste.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="na-foot">
                        <span>{{ $lignes->total() }} ligne(s)</span>
                        {{ $lignes->onEachSide(1)->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="layout-overlay layout-menu-toggle"></div>
</div>

@include('components.footer')

@if ($peutAffecter)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const URL_AFFECTER = @json(route('postetresorerie.store_quick'));
    const CATEGORIES = @json($categories->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values());
    const jeton = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const toast = (t, m) => window.FlowToast ? FlowToast[t](m) : alert(m);
    const reste = document.getElementById('naReste');

    // Même appel que la liste des écritures : nom + catégorie du poste, et la ligne à rattacher.
    function affecter(ecritureId, nom, categorieId) {
        const fd = new FormData();
        fd.append('name', nom);
        fd.append('category_id', categorieId);
        fd.append('ecriture_id', ecritureId);
        return fetch(URL_AFFECTER, { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': jeton, 'Accept': 'application/json' } })
            .then(r => r.json().catch(() => ({ success: false })))
            .then(d => { if (!d.success) throw new Error(d.error || d.message || 'Affectation refusée.'); return d; });
    }

    function marquerFait(tr, nom) {
        tr.classList.add('fait');
        const sel = tr.querySelector('.na-sel');
        if (sel) { sel.checked = false; sel.disabled = true; }
        tr.querySelector('.na-cell').innerHTML = '<span class="na-ok"><i class="bx bx-check"></i> ' + nom.replace(/[<>&]/g, '') + '</span>';
        if (reste) reste.textContent = Math.max(0, parseInt(reste.textContent || '0', 10) - 1);
        majSelection();
    }

    // Lit le poste choisi ; « Nouveau poste… » demande un nom et une catégorie.
    async function posteChoisi(select) {
        const opt = select.options[select.selectedIndex];
        if (!opt || !opt.value) { toast('warning', 'Choisissez un poste.'); return null; }
        if (opt.value !== '__nouveau') return { nom: opt.dataset.nom, categorie: opt.dataset.categorie };
        const choix = CATEGORIES.map(c => `<option value="${c.id}">${c.name.replace(/[<>&"]/g, '')}</option>`).join('');
        const res = await Swal.fire({
            title: 'Nouveau poste de trésorerie',
            html: '<input id="naNom" class="swal2-input" placeholder="Nom du poste">' +
                  '<select id="naCat" class="swal2-select" style="display:flex;margin:1em auto;width:80%">' + choix + '</select>',
            showCancelButton: true, confirmButtonText: 'Créer et affecter', cancelButtonText: 'Annuler',
            preConfirm: () => {
                const nom = document.getElementById('naNom').value.trim();
                if (!nom) { Swal.showValidationMessage('Le nom est obligatoire.'); return false; }
                return { nom, categorie: document.getElementById('naCat').value };
            },
        });
        return res.isConfirmed ? res.value : null;
    }

    document.querySelectorAll('.na-affecter').forEach(btn => btn.addEventListener('click', async () => {
        const tr = btn.closest('tr');
        const choix = await posteChoisi(tr.querySelector('.na-select'));
        if (!choix) return;
        btn.disabled = true;
        try { await affecter(tr.dataset.id, choix.nom, choix.categorie); marquerFait(tr, choix.nom); toast('success', 'Poste affecté.'); }
        catch (e) { btn.disabled = false; toast('error', e.message); }
    }));

    // Sélection multiple
    const tout = document.getElementById('naTout');
    const btnLot = document.getElementById('naAffecterLot');
    const nbSel = document.getElementById('naNbSel');
    const coches = () => Array.from(document.querySelectorAll('.na-sel:checked'));
    function majSelection() { const n = coches().length; if (nbSel) nbSel.textContent = n; if (btnLot) btnLot.disabled = n === 0; }
    document.querySelectorAll('.na-sel').forEach(c => c.addEventListener('change', majSelection));
    if (tout) tout.addEventListener('change', () => { document.querySelectorAll('.na-sel:not(:disabled)').forEach(c => c.checked = tout.checked); majSelection(); });
    if (btnLot) btnLot.addEventListener('click', async () => {
        const choix = await posteChoisi(document.getElementById('naPosteLot'));
        if (!choix) return;
        btnLot.disabled = true;
        let ok = 0, ko = 0;
        for (const c of coches()) {
            try { await affecter(c.value, choix.nom, choix.categorie); marquerFait(c.closest('tr'), choix.nom); ok++; }
            catch (e) { ko++; }
        }
        toast(ko ? 'warning' : 'success', ok + ' ligne(s) affectée(s)' + (ko ? ', ' + ko + ' en échec.' : '.'));
        majSelection();
    });
});
</script>
@endif
</body>
</html>
