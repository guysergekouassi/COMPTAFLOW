<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact">
@include('components.head')

<style>
    body, .layout-page { background: #f5f7fb !important; }
    .content-wrapper.dp-page { padding: 10px 20px 20px !important; display: block !important; }
    .dp-page .dp-top > *, .dp-page .dp-filtres > *, .dp-page .dp-tete > * { width: auto !important; max-width: none !important; }
    .dp-page { --bleu: #1e40af; --bord: #e5eaf2; --gris: #64748b; --encre: #0f172a; }
    .dp-top { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 10px; }
    .dp-top p { margin: 0; flex: 1 1 300px; font-size: 12.5px; color: var(--gris); }
    .dp-compte { font-size: 12.5px; font-weight: 800; color: var(--encre); }
    .dp-lien { height: 32px; display: inline-flex; align-items: center; gap: 6px; padding: 0 12px; border-radius: 9px; border: 1px solid #e2e8f0; background: #fff; color: #475569; font-size: 12.5px; font-weight: 700; text-decoration: none; }
    .dp-lien:hover { color: var(--bleu); border-color: #bfdbfe; }
    .dp-filtres { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; background: #fff; border: 1px solid var(--bord); border-radius: 14px; padding: 8px 10px; margin-bottom: 12px; }
    .dp-field { position: relative; }
    .dp-field > i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
    .dp-in { height: 36px; border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; padding: 0 10px 0 31px; font-size: 13px; outline: none; }
    .dp-in:focus { border-color: #93c5fd; background: #fff; box-shadow: 0 0 0 3px rgba(37, 99, 235, .1); }
    .dp-search { flex: 1 1 240px; } .dp-search .dp-in { width: 100%; }
    .dp-reset { width: 36px; height: 36px; border-radius: 10px; border: 1px solid #e2e8f0; background: #fff; color: #475569; font-size: 17px; display: inline-grid; place-items: center; }
    .dp-sync { display: none; color: #2563eb; } .dp-page.is-loading .dp-sync { display: inline-flex; }
    .dp-page.is-loading #dpGroupes { opacity: .5; pointer-events: none; }

    .dp-groupe { background: #fff; border: 1px solid var(--bord); border-left: 3px solid #f59e0b; border-radius: 12px; margin-bottom: 10px; overflow: hidden; }
    .dp-tete { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; padding: 9px 14px; font-size: 12.5px; color: var(--gris); border-bottom: 1px solid #f1f5f9; }
    .dp-nb { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; border-radius: 999px; padding: 2px 10px; font-weight: 800; font-size: 11.5px; }
    .dp-montant { margin-left: auto; font-weight: 800; color: var(--encre); font-variant-numeric: tabular-nums; }
    .dp-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
    .dp-table th { font-size: 10.5px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; color: #94a3b8; padding: 6px 14px; text-align: left; }
    .dp-table td { padding: 7px 14px; border-top: 1px solid #f1f5f9; }
    .dp-table .r { text-align: right; white-space: nowrap; }
    .dp-mono { font-variant-numeric: tabular-nums; white-space: nowrap; }
    .dp-lib { max-width: 320px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .dp-orig { margin-left: 6px; font-size: 10px; font-weight: 800; color: #047857; background: #ecfdf5; border-radius: 999px; padding: 1px 7px; }
    .dp-act { width: 28px; height: 28px; border: 0; border-radius: 8px; background: transparent; color: #64748b; display: inline-grid; place-items: center; font-size: 17px; text-decoration: none; }
    .dp-act:hover { background: #eff6ff; color: var(--bleu); } .dp-act.del:hover { background: #fef2f2; color: #dc2626; }
    .dp-vide { text-align: center; padding: 48px 16px; background: #fff; border: 1px dashed #cbd5e1; border-radius: 14px; color: var(--gris); font-size: 13px; }
    .dp-vide i { font-size: 40px; color: #86efac; display: block; } .dp-vide strong { display: block; color: var(--encre); font-size: 14.5px; }
</style>

<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Détection de <span class="text-gradient">doublons</span>'])
            <div class="content-wrapper dp-page" id="dpPage" data-url="{{ route('adjustment.duplicates') }}">
                <div class="dp-top">
                    <p>Pièces de même date, même journal et même montant total{{ $exercice ? ' — ' . $exercice->intitule : '' }}. Supprimez la pièce en trop : toutes ses lignes partent ensemble (suppression tracée).</p>
                    <span class="dp-compte" id="dpTotal">{{ $groupes->count() }} groupe(s) suspect(s)</span>
                    <a href="{{ route('adjustment.bulk_edit') }}" class="dp-lien"><i class="bx bx-list-check"></i> Modification par lot</a>
                </div>
                <div class="dp-filtres">
                    <div class="dp-field dp-search"><i class="bx bx-search"></i>
                        <input type="search" class="dp-in" data-f="recherche" value="{{ request('recherche') }}" placeholder="Libellé, référence, n° de saisie ou de compte…" autocomplete="off">
                    </div>
                    <div class="dp-field"><i class="bx bx-book-open"></i>
                        <select class="dp-in no-search" data-f="journal_id" style="width:170px">
                            <option value="">Tous les journaux</option>
                            @foreach($journals as $j)<option value="{{ $j->id }}" @selected((string) request('journal_id') === (string) $j->id)>{{ $j->code_journal }}@if($j->intitule) — {{ $j->intitule }}@endif</option>@endforeach
                        </select>
                    </div>
                    <div class="dp-field"><i class="bx bx-calendar-alt"></i>
                        <select class="dp-in no-search" data-f="mois" style="width:140px">
                            <option value="">Tous les mois</option>
                            @for($i = 1; $i <= 12; $i++)<option value="{{ $i }}" @selected((string) request('mois') === (string) $i)>{{ ucfirst(\Carbon\Carbon::create(2000, $i, 1)->translatedFormat('F')) }}</option>@endfor
                        </select>
                    </div>
                    <div class="dp-field"><i class="bx bx-coin-stack"></i>
                        <input type="number" min="0" step="1" class="dp-in" data-f="montant_min" style="width:170px" value="{{ request('montant_min') }}" placeholder="Montant minimum">
                    </div>
                    <button type="button" class="dp-reset" id="dpReset" title="Réinitialiser les filtres"><i class="bx bx-reset"></i></button>
                    <span class="dp-sync"><i class="bx bx-loader-alt bx-spin"></i></span>
                </div>
                <div id="dpGroupes">@include('adjustment._doublons_groupes')</div>
            </div>
            @include('components.footer')
        </div>
    </div>
</div>

<script>
(function () {
    const page = document.getElementById('dpPage');
    const zone = document.getElementById('dpGroupes');
    const etat = new URLSearchParams(window.location.search);
    let enCours = null, minuterie = null;

    function charger() {
        const p = new URLSearchParams();
        etat.forEach((v, k) => { if (v) p.set(k, v); });
        const cible = page.dataset.url + (p.toString() ? '?' + p : '');
        if (enCours) enCours.abort();
        enCours = new AbortController();
        page.classList.add('is-loading');
        fetch(cible, { headers: { 'X-Liste-Partielle': '1', 'Accept': 'application/json' }, signal: enCours.signal })
            .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(d => {
                zone.innerHTML = d.groupes;
                document.getElementById('dpTotal').textContent = d.total + ' groupe(s) suspect(s)';
                history.replaceState(null, '', cible);
                page.classList.remove('is-loading');
            })
            .catch(e => { if (e.name !== 'AbortError') { page.classList.remove('is-loading'); window.location.href = cible; } });
    }
    page.querySelectorAll('input[data-f]').forEach(el => el.addEventListener('input', () => {
        etat.set(el.dataset.f, el.value.trim()); clearTimeout(minuterie); minuterie = setTimeout(charger, 400);
    }));
    page.querySelectorAll('select[data-f]').forEach(el => el.addEventListener('change', () => { etat.set(el.dataset.f, el.value); charger(); }));
    document.getElementById('dpReset').addEventListener('click', () => {
        [...etat.keys()].forEach(k => etat.delete(k));
        page.querySelectorAll('[data-f]').forEach(el => el.value = '');
        charger();
    });

    // Suppression d'une pièce entière (route tracée, cloisonnée par société).
    zone.addEventListener('click', e => {
        const b = e.target.closest('[data-supprimer]');
        if (!b) return;
        const n = b.dataset.supprimer;
        if (!confirm('Supprimer la pièce n° ' + n + ' et toutes ses lignes ?')) return;
        b.disabled = true;
        fetch(`{{ url('ecritures/saisie') }}/${encodeURIComponent(n)}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' }
        })
            .then(r => r.json())
            .then(d => {
                if (!d.success) throw new Error(d.message || 'Suppression impossible.');
                window.FlowToast ? FlowToast.success(d.message) : null;
                charger();
            })
            .catch(err => { b.disabled = false; alert(err.message); });
    });
})();
</script>
</body>
</html>
