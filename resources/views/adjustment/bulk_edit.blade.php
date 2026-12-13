<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact">
@include('components.head')

<style>
    body, .layout-page { background: #f5f7fb !important; }
    .content-wrapper.be-page { padding: 10px 20px 14px !important; min-height: 0 !important; display: block !important; }
    .be-page .be-top > *, .be-page .be-filtres > *, .be-page .be-foot > *, .be-page .be-bar > * { width: auto !important; max-width: none !important; }
    .be-page { --bleu: #1e40af; --bleu2: #2563eb; --bord: #e5eaf2; --gris: #64748b; --encre: #0f172a; }

    .be-top { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 10px; }
    .be-top p { margin: 0; flex: 1 1 300px; font-size: 12.5px; color: var(--gris); }
    .be-lien { height: 32px; display: inline-flex; align-items: center; gap: 6px; padding: 0 12px; border-radius: 9px; border: 1px solid #e2e8f0; background: #fff; color: #475569; font-size: 12.5px; font-weight: 700; text-decoration: none; }
    .be-lien:hover { color: var(--bleu); border-color: #bfdbfe; }

    .be-filtres { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; background: #fff; border: 1px solid var(--bord); border-radius: 14px; padding: 8px 10px; margin-bottom: 10px; }
    .be-field { position: relative; }
    .be-field > i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
    .be-in { height: 36px; border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; padding: 0 10px 0 31px; font-size: 13px; color: var(--encre); outline: none; }
    .be-in:focus { border-color: #93c5fd; background: #fff; box-shadow: 0 0 0 3px rgba(37, 99, 235, .1); }
    .be-in.date { padding-left: 10px; width: 140px; }
    .be-search { flex: 1 1 220px; } .be-search .be-in { width: 100%; }
    .be-lbl { font-size: 11px; font-weight: 800; color: #94a3b8; text-transform: uppercase; letter-spacing: .05em; }
    .be-reset { width: 36px; height: 36px; border-radius: 10px; border: 1px solid #e2e8f0; background: #fff; color: #475569; font-size: 17px; display: inline-grid; place-items: center; }
    .be-sync { display: none; color: var(--bleu2); }
    .be-page.is-loading .be-sync { display: inline-flex; }

    .be-grid { background: #fff; border: 1px solid var(--bord); border-radius: 14px; box-shadow: 0 10px 30px -22px rgba(15, 23, 42, .4); position: relative; }
    .be-scroll { overflow: auto; max-height: calc(100vh - 300px); min-height: 300px; border-radius: 14px 14px 0 0; transition: opacity .15s; }
    .be-page.is-loading .be-scroll { opacity: .5; pointer-events: none; }
    #beTable { width: 100%; min-width: 1150px; border-collapse: separate; border-spacing: 0; font-size: 12.5px; }
    #beTable thead th { position: sticky; top: 0; z-index: 2; background: #f8fafc; color: #64748b; font-size: 10.5px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; padding: 9px 10px; border-bottom: 1px solid #e2e8f0; white-space: nowrap; text-align: left; }
    #beTable td { padding: 7px 10px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; color: #1e293b; }
    #beTable tbody tr { cursor: pointer; }
    #beTable tbody tr:hover td { background: #f8fbff; }
    #beTable tbody tr.sel td { background: #eff6ff; }
    .be-chk { width: 40px; text-align: center; }
    .be-nowrap { white-space: nowrap; }
    .be-mono { font-variant-numeric: tabular-nums; }
    .be-sub { display: block; font-size: 10.5px; color: #94a3b8; max-width: 180px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .be-lib { max-width: 280px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .be-jnl { display: inline-block; padding: 2px 8px; border-radius: 6px; background: #eff6ff; color: var(--bleu); border: 1px solid #dbeafe; font-size: 11px; font-weight: 800; }
    .be-num { text-align: right; white-space: nowrap; font-weight: 700; color: #1e3a8a; font-variant-numeric: tabular-nums; }
    .be-num.credit { color: #047857; }
    .be-muted { color: #cbd5e1; }
    .be-vide { text-align: center; padding: 46px 16px !important; color: var(--gris); }
    .be-vide i { display: block; font-size: 36px; color: #bfdbfe; }

    /* Pied : pagination, remplacé par la barre d'action dès qu'une ligne est cochée */
    .be-foot, .be-bar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; padding: 8px 12px; border-top: 1px solid var(--bord); font-size: 12.5px; color: var(--gris); border-radius: 0 0 14px 14px; }
    .be-foot { justify-content: space-between; background: #fbfcfe; }
    .be-foot strong { color: var(--encre); }
    .be-pager { display: flex; align-items: center; gap: 3px; }
    .be-pager a { min-width: 28px; height: 28px; padding: 0 6px; border-radius: 8px; display: inline-grid; place-items: center; color: #475569; font-weight: 700; text-decoration: none; }
    .be-pager a:hover { background: #eff6ff; color: var(--bleu); }
    .be-pager a.on { background: var(--bleu); color: #fff; }
    .be-pager a.off { pointer-events: none; color: #cbd5e1; }
    .be-perpage { height: 28px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 12px; padding: 0 6px; background: #fff; }

    .be-bar { display: none; background: #0f1f4d; color: #e2e8f0; }
    .be-grid.a-selection .be-bar { display: flex; }
    .be-grid.a-selection .be-foot { display: none; }
    .be-nb { background: #2563eb; color: #fff; border-radius: 999px; padding: 4px 12px; font-weight: 800; white-space: nowrap; }
    .be-champs { display: inline-flex; background: rgba(255,255,255,.08); border-radius: 10px; padding: 3px; gap: 2px; }
    .be-champs button { border: 0; background: transparent; color: #cbd5e1; padding: 6px 11px; border-radius: 8px; font-size: 12.5px; font-weight: 700; white-space: nowrap; }
    .be-champs button.on { background: #fff; color: var(--bleu); }
    .be-valeur { position: relative; flex: 1 1 260px; min-width: 220px; }
    .be-valeur input { width: 100%; height: 36px; border-radius: 10px; border: 1px solid transparent; padding: 0 12px; font-size: 13px; outline: none; color: var(--encre); background: #fff; }
    .be-valeur input:disabled { background: rgba(255,255,255,.15); color: #94a3b8; }
    .be-valeur input::placeholder { color: #94a3b8; }
    .be-choisi { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); font-size: 11px; font-weight: 800; color: #047857; background: #ecfdf5; border-radius: 999px; padding: 2px 8px; display: none; }
    /* Les propositions s'ouvrent VERS LE HAUT, au-dessus de la barre, jamais cachées. */
    .be-resultats { position: absolute; left: 0; right: 0; bottom: calc(100% + 6px); z-index: 1085; background: #fff; border: 1px solid var(--bord); border-radius: 12px;
                    box-shadow: 0 -14px 34px -10px rgba(15, 23, 42, .35); max-height: 300px; overflow-y: auto; display: none; padding: 4px; }
    .be-resultats.ouvert { display: block; }
    .be-resultats button { display: block; width: 100%; text-align: left; border: 0; background: transparent; padding: 7px 10px; border-radius: 8px; font-size: 13px; color: var(--encre); }
    .be-resultats button:hover, .be-resultats button.actif { background: #eff6ff; color: var(--bleu); }
    .be-resultats .vide { padding: 10px; color: var(--gris); font-size: 12.5px; }
    .be-appliquer { height: 36px; border: 0; border-radius: 10px; background: #22c55e; color: #fff; font-weight: 800; padding: 0 16px; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
    .be-appliquer:disabled { background: #475569; color: #94a3b8; }
    .be-annuler { height: 36px; width: 36px; border: 0; border-radius: 10px; background: rgba(255,255,255,.1); color: #fff; font-size: 18px; display: inline-grid; place-items: center; }
</style>

<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Modification <span class="text-gradient">par lot</span>'])
            <div class="content-wrapper be-page" id="bePage" data-url="{{ route('adjustment.bulk_edit') }}">

                <div class="be-top">
                    <p>Filtrez, cochez les lignes (Maj + clic pour une plage), puis changez le compte, le tiers, le libellé ou la référence en une seule opération.</p>
                    <a href="{{ route('adjustment.reimputation') }}" class="be-lien"><i class="bx bx-transfer"></i> Réimputation</a>
                    <a href="{{ route('adjustment.duplicates') }}" class="be-lien"><i class="bx bx-copy"></i> Doublons</a>
                </div>

                <div class="be-filtres">
                    <div class="be-field be-search">
                        <i class="bx bx-search"></i>
                        <input type="search" class="be-in" data-f="search" value="{{ request('search') }}" placeholder="Libellé, référence ou n° de saisie…" autocomplete="off">
                    </div>
                    <div class="be-field">
                        <i class="bx bx-hash"></i>
                        <input type="search" class="be-in" style="width:150px" data-f="compte" value="{{ request('compte') }}" placeholder="Compte / tiers (ex. 401)" autocomplete="off">
                    </div>
                    <div class="be-field">
                        <i class="bx bx-book-open"></i>
                        <select class="be-in no-search" style="width:170px" data-f="journal_id">
                            <option value="">Tous les journaux</option>
                            @foreach($journals as $j)
                                <option value="{{ $j->id }}" @selected((string) request('journal_id') === (string) $j->id)>{{ $j->code_journal }}@if($j->intitule) — {{ $j->intitule }}@endif</option>
                            @endforeach
                        </select>
                    </div>
                    <span class="be-lbl">Du</span>
                    <input type="date" class="be-in date" data-f="date_start" value="{{ request('date_start') }}">
                    <span class="be-lbl">au</span>
                    <input type="date" class="be-in date" data-f="date_end" value="{{ request('date_end') }}">
                    <button type="button" class="be-reset" id="beReset" title="Réinitialiser les filtres"><i class="bx bx-reset"></i></button>
                    <span class="be-sync"><i class="bx bx-loader-alt bx-spin"></i></span>
                </div>

                <div class="be-grid" id="beGrid">
                    <div class="be-scroll" id="beScroll">
                        <table id="beTable">
                            <thead>
                                <tr>
                                    <th class="be-chk"><input type="checkbox" class="form-check-input" id="beTout" title="Tout cocher sur cette page"></th>
                                    <th>Date</th><th>Journal</th><th>N° saisie</th><th>Libellé</th><th>Référence</th>
                                    <th>Compte général</th><th>Tiers</th><th style="text-align:right">Débit</th><th style="text-align:right">Crédit</th>
                                </tr>
                            </thead>
                            <tbody id="beLignes">@include('adjustment._bulk_lignes')</tbody>
                        </table>
                    </div>
                    <div class="be-foot">
                        <span id="bePied" style="display:flex;align-items:center;gap:12px;flex:1;justify-content:space-between">@include('adjustment._bulk_pied')</span>
                        <label class="m-0 d-flex align-items-center gap-2">Lignes par page
                            <select class="be-perpage no-search" data-f="par_page">
                                @foreach([50, 100, 250] as $n)<option value="{{ $n }}" @selected($parPage === $n)>{{ $n }}</option>@endforeach
                            </select>
                        </label>
                    </div>
                    <div class="be-bar" id="beBar">
                        <span class="be-nb"><span id="beNb">0</span> sélectionnée(s)</span>
                        <div class="be-champs" role="group" aria-label="Champ à modifier">
                            <button type="button" data-champ="plan_comptable_id">Compte général</button>
                            <button type="button" data-champ="plan_tiers_id">Tiers</button>
                            <button type="button" data-champ="description_operation">Libellé</button>
                            <button type="button" data-champ="reference_piece">Référence</button>
                        </div>
                        <div class="be-valeur">
                            <input type="text" id="beValeurRecherche" placeholder="Choisissez d'abord le champ à modifier" disabled autocomplete="off">
                            <span class="be-choisi" id="beValeurChoisie"></span>
                            <div class="be-resultats" id="beResultats" role="listbox"></div>
                        </div>
                        <button type="button" class="be-appliquer" id="beAppliquer" disabled><i class="bx bx-check"></i> Appliquer</button>
                        <button type="button" class="be-annuler" id="beAnnuler" title="Tout décocher"><i class="bx bx-x"></i></button>
                    </div>
                </div>
            </div>
            @include('components.footer')
        </div>
    </div>
</div>

<script>
(function () {
    const page = document.getElementById('bePage');
    const grid = document.getElementById('beGrid');
    const corps = document.getElementById('beLignes');
    const pied = document.getElementById('bePied');
    const scroll = document.getElementById('beScroll');
    const tout = document.getElementById('beTout');
    const etat = new URLSearchParams(window.location.search);
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    let enCours = null, minuterie = null, dernierCoche = null;

    // ── Hauteur : la grille remplit l'écran (la mise en page zoome <html>) ──
    function ajusterHauteur() {
        const zoom = parseFloat(getComputedStyle(document.documentElement).zoom) || 1;
        const haut = scroll.getBoundingClientRect().top + window.scrollY;
        const dispo = (window.innerHeight - haut) / zoom - 52 - 14;
        scroll.style.maxHeight = Math.max(300, dispo) + 'px';
    }
    ajusterHauteur();
    window.addEventListener('resize', ajusterHauteur);
    window.addEventListener('load', () => { ajusterHauteur(); setTimeout(ajusterHauteur, 250); });

    // ── Filtres automatiques ──
    function url() {
        const p = new URLSearchParams();
        etat.forEach((v, k) => { if (v) p.set(k, v); });
        const q = p.toString();
        return page.dataset.url + (q ? '?' + q : '');
    }
    function charger() {
        if (enCours) enCours.abort();
        enCours = new AbortController();
        page.classList.add('is-loading');
        const cible = url();
        fetch(cible, { headers: { 'X-Liste-Partielle': '1', 'Accept': 'application/json' }, signal: enCours.signal })
            .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(d => {
                corps.innerHTML = d.lignes;
                pied.innerHTML = d.pied;
                scroll.scrollTop = 0;
                tout.checked = false;
                majSelection();
                history.replaceState(null, '', cible);
                page.classList.remove('is-loading');
            })
            .catch(e => { if (e.name !== 'AbortError') { page.classList.remove('is-loading'); window.location.href = cible; } });
    }
    function poser(cle, valeur, delai) {
        etat.set(cle, valeur); etat.delete('page');
        clearTimeout(minuterie); minuterie = setTimeout(charger, delai);
    }
    page.querySelectorAll('input[data-f]').forEach(el => {
        const ev = el.type === 'date' ? 'change' : 'input';
        el.addEventListener(ev, () => poser(el.dataset.f, el.value.trim(), el.type === 'date' ? 0 : 350));
    });
    page.querySelectorAll('select[data-f]').forEach(el => el.addEventListener('change', () => poser(el.dataset.f, el.value, 0)));
    document.getElementById('beReset').addEventListener('click', () => {
        [...etat.keys()].forEach(k => { if (k !== 'par_page') etat.delete(k); });
        page.querySelectorAll('.be-filtres [data-f]').forEach(el => el.value = '');
        charger();
    });
    pied.addEventListener('click', e => {
        const a = e.target.closest('a[data-page]');
        if (!a) return;
        e.preventDefault();
        if (a.classList.contains('off') || a.classList.contains('on')) return;
        etat.set('page', a.dataset.page);
        charger();
    });

    // ── Sélection (clic sur la ligne, Maj + clic pour une plage) ──
    const cases = () => [...corps.querySelectorAll('.be-row')];
    function majSelection() {
        const n = cases().filter(c => c.checked).length;
        cases().forEach(c => c.closest('tr').classList.toggle('sel', c.checked));
        document.getElementById('beNb').textContent = n;
        grid.classList.toggle('a-selection', n > 0);
        majAppliquer();
    }
    corps.addEventListener('click', e => {
        const tr = e.target.closest('tr[data-id]');
        if (!tr) return;
        const c = tr.querySelector('.be-row');
        if (e.target !== c) c.checked = !c.checked;
        if (e.shiftKey && dernierCoche) {
            const liste = cases();
            const [a, b] = [liste.indexOf(dernierCoche), liste.indexOf(c)].sort((x, y) => x - y);
            liste.slice(a, b + 1).forEach(x => x.checked = c.checked);
        }
        dernierCoche = c;
        majSelection();
    });
    tout.addEventListener('change', () => { cases().forEach(c => c.checked = tout.checked); majSelection(); });
    document.getElementById('beAnnuler').addEventListener('click', () => { cases().forEach(c => c.checked = false); tout.checked = false; majSelection(); });

    // ── Choix du champ et de la valeur ──
    const champs = document.querySelectorAll('.be-champs button');
    const saisie = document.getElementById('beValeurRecherche');
    const resultats = document.getElementById('beResultats');
    const choisi = document.getElementById('beValeurChoisie');
    const appliquer = document.getElementById('beAppliquer');
    let champ = null, valeurId = undefined, actif = -1, rechercheEnCours = null, minRecherche = null;
    const estListe = () => champ === 'plan_comptable_id' || champ === 'plan_tiers_id';

    function majAppliquer() {
        const n = cases().filter(c => c.checked).length;
        const ok = champ && (estListe() ? valeurId !== undefined : (champ === 'reference_piece' || saisie.value.trim() !== ''));
        appliquer.disabled = !(n && ok);
    }
    champs.forEach(b => b.addEventListener('click', () => {
        champs.forEach(x => x.classList.toggle('on', x === b));
        champ = b.dataset.champ; valeurId = undefined; choisi.style.display = 'none';
        saisie.disabled = false; saisie.value = '';
        saisie.placeholder = { plan_comptable_id: 'Tapez un n° ou un intitulé de compte…', plan_tiers_id: 'Tapez un n° ou un nom de tiers…', description_operation: 'Nouveau libellé', reference_piece: 'Nouvelle référence (vide pour l\'effacer)' }[champ];
        saisie.focus();
        if (estListe()) chercher('');
        else fermer();
        majAppliquer();
    }));
    function fermer() { resultats.classList.remove('ouvert'); actif = -1; }
    function rendre(items) {
        const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        let html = champ === 'plan_tiers_id' ? '<button type="button" data-id="" data-texte="Aucun tiers"><i class="bx bx-x-circle"></i> Retirer le tiers</button>' : '';
        html += items.length ? items.map(i => `<button type="button" role="option" data-id="${i.id}" data-texte="${esc(i.text)}">${esc(i.text)}</button>`).join('')
                             : '<div class="vide">Aucun résultat</div>';
        resultats.innerHTML = html;
        resultats.classList.add('ouvert');
        actif = -1;
    }
    function chercher(q) {
        if (rechercheEnCours) rechercheEnCours.abort();
        rechercheEnCours = new AbortController();
        const type = champ === 'plan_comptable_id' ? 'account' : 'tier';
        fetch(`{{ route('adjustment.search_references') }}?type=${type}&q=${encodeURIComponent(q)}`, { headers: { 'Accept': 'application/json' }, signal: rechercheEnCours.signal })
            .then(r => r.json()).then(rendre).catch(() => {});
    }
    function choisir(btn) {
        valeurId = btn.dataset.id;
        saisie.value = btn.dataset.texte;
        choisi.textContent = 'Choisi'; choisi.style.display = 'inline-block';
        fermer(); majAppliquer();
    }
    saisie.addEventListener('input', () => {
        if (estListe()) {
            valeurId = undefined; choisi.style.display = 'none';
            clearTimeout(minRecherche); minRecherche = setTimeout(() => chercher(saisie.value.trim()), 200);
        }
        majAppliquer();
    });
    saisie.addEventListener('focus', () => { if (estListe() && valeurId === undefined) chercher(saisie.value.trim()); });
    saisie.addEventListener('keydown', e => {
        const options = [...resultats.querySelectorAll('button')];
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            if (!options.length) return;
            actif = (actif + (e.key === 'ArrowDown' ? 1 : -1) + options.length) % options.length;
            options.forEach((o, i) => o.classList.toggle('actif', i === actif));
            options[actif].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (estListe() && resultats.classList.contains('ouvert')) { const o = options[actif] || options.find(o => o.dataset.id !== ''); if (o) choisir(o); }
            else if (!appliquer.disabled) appliquer.click();
        } else if (e.key === 'Escape') { fermer(); }
    });
    resultats.addEventListener('mousedown', e => { const b = e.target.closest('button[data-id]'); if (b) { e.preventDefault(); choisir(b); } });
    document.addEventListener('click', e => { if (!e.target.closest('.be-valeur')) fermer(); });

    // ── Appliquer ──
    appliquer.addEventListener('click', () => {
        const ids = cases().filter(c => c.checked).map(c => c.value);
        const libelles = { plan_comptable_id: 'le compte général', plan_tiers_id: 'le tiers', description_operation: 'le libellé', reference_piece: 'la référence' };
        const valeur = estListe() ? valeurId : saisie.value.trim();
        if (!confirm(`Modifier ${libelles[champ]} de ${ids.length} ligne(s) ?`)) return;
        appliquer.disabled = true;
        fetch('{{ route('adjustment.bulk_update') }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ ids, field: champ, value: valeur === '' && champ === 'plan_tiers_id' ? null : valeur })
        })
            .then(r => r.json().then(d => ({ ok: r.ok, d })))
            .then(({ ok, d }) => {
                const msg = d.message || (d.errors ? Object.values(d.errors).flat().join(' ') : 'Erreur.');
                if (ok && d.success) { window.FlowToast ? FlowToast.success(msg) : alert(msg); charger(); }
                else { alert(msg); majAppliquer(); }
            })
            .catch(() => { alert('Erreur réseau.'); majAppliquer(); });
    });
})();
</script>
</body>
</html>
