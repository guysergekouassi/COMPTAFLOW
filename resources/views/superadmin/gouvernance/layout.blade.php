<!doctype html>
<html lang="fr" class="layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">
{{--
    Gabarit commun des pages « Gouvernance » du super admin.

    Un seul titre : celui de l'en-tête (page_title). La page ne le répète pas,
    elle commence par sa barre d'actions. Composants partagés (préfixe gv-) :
    cartes KPI, onglets, tableaux, grande fenêtre de modification
    (GV.ouvrir), carte de confirmation centrée (GV.confirmer, GV.supprimer)
    — jamais le confirm() du navigateur.
--}}
@include('components.head')

<style>
    body, .layout-page { background:#f5f7fb !important; }
    .gv { --bleu:#1e40af; --bleu2:#2563eb; --bord:#e5eaf2; --gris:#64748b; --encre:#0f172a; color:var(--encre); }
    .gv * { box-sizing:border-box; }
    /* Neutralise la règle globale de l'en-tête qui étire les enfants du contenu. */
    .content-wrapper .gv > *, .content-wrapper .gv > * > *, .content-wrapper .gv > * > * > * { width:auto !important; }
    .gv-bar { display:flex !important; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; margin-bottom:18px; }
    .gv-bar p { margin:0; color:var(--gris); font-size:13.5px; max-width:720px; }
    .gv-actions { display:flex; gap:8px; flex-wrap:wrap; }

    .gv-btn { display:inline-flex; align-items:center; gap:7px; border:1px solid transparent; border-radius:10px; padding:8px 14px; font-size:13px; font-weight:700; cursor:pointer; text-decoration:none !important; line-height:1.2; white-space:nowrap; transition:.15s; background:#fff; }
    .gv-btn-primaire { background:var(--bleu); color:#fff !important; box-shadow:0 6px 14px -8px rgba(30,64,175,.6); }
    .gv-btn-primaire:hover { background:#1e3a8a; }
    .gv-btn-clair { background:#fff; color:#334155 !important; border-color:var(--bord); }
    .gv-btn-clair:hover { background:#f1f5f9; }
    .gv-btn-danger { background:#dc2626; color:#fff !important; }
    .gv-btn-danger:hover { background:#b91c1c; }
    .gv-btn-danger:disabled { background:#fca5a5; cursor:not-allowed; }
    .gv-btn-sm { padding:5px 10px; font-size:12px; border-radius:8px; }
    .gv-ico { width:32px; height:32px; border-radius:9px; display:inline-grid; place-items:center; border:1px solid var(--bord); background:#fff; color:#475569; cursor:pointer; font-size:13px; transition:.15s; }
    .gv-ico:hover { background:#eff6ff; color:var(--bleu); border-color:#bfdbfe; }
    .gv-ico.rouge:hover { background:#fef2f2; color:#dc2626; border-color:#fecaca; }
    .gv-ico.vert:hover { background:#f0fdf4; color:#16a34a; border-color:#bbf7d0; }
    .gv-ico.orange:hover { background:#fff7ed; color:#ea580c; border-color:#fed7aa; }

    .gv-kpis { display:grid !important; grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); gap:14px; margin-bottom:18px; }
    .gv-kpi { background:#fff; border:1px solid var(--bord); border-radius:14px; padding:14px 16px; display:flex; align-items:center; gap:12px; box-shadow:0 8px 24px -20px rgba(15,23,42,.4); }
    .gv-kpi i { width:40px; height:40px; border-radius:11px; display:grid; place-items:center; background:#eff6ff; color:var(--bleu2); font-size:16px; flex:none; }
    .gv-kpi b { display:block; font-size:22px; font-weight:800; line-height:1.1; }
    .gv-kpi small { color:var(--gris); font-size:12px; font-weight:600; }
    .gv-kpi.vert i { background:#f0fdf4; color:#16a34a; } .gv-kpi.orange i { background:#fff7ed; color:#ea580c; } .gv-kpi.violet i { background:#f5f3ff; color:#7c3aed; } .gv-kpi.rouge i { background:#fef2f2; color:#dc2626; }

    .gv-card { background:#fff; border:1px solid var(--bord); border-radius:16px; box-shadow:0 10px 30px -24px rgba(15,23,42,.45); overflow:hidden; margin-bottom:18px; }
    .gv-card-tete { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:14px 18px; border-bottom:1px solid var(--bord); flex-wrap:wrap; }
    .gv-card-tete h3 { font-size:15px !important; font-weight:800 !important; margin:0 !important; }
    .gv-card-tete small { color:var(--gris); font-size:12.5px; }
    .gv-card-corps { padding:18px; }

    .gv-onglets { display:inline-flex !important; gap:4px; background:#e9eef6; border-radius:12px; padding:4px; margin-bottom:16px; flex-wrap:wrap; }
    .content-wrapper .gv .gv-onglets { width:auto !important; }
    .gv-onglets a, .gv-onglets button { border:0; background:transparent; padding:8px 16px; border-radius:9px; font-size:13px; font-weight:700; color:#475569; text-decoration:none; display:inline-flex; align-items:center; gap:7px; cursor:pointer; }
    .gv-onglets .on { background:#fff; color:var(--bleu); box-shadow:0 1px 4px rgba(15,23,42,.12); }
    .gv-onglets .compte { background:#dbeafe; color:var(--bleu); border-radius:20px; padding:1px 8px; font-size:11px; }

    .gv-filtres { display:flex !important; gap:10px; flex-wrap:wrap; align-items:center; }
    .content-wrapper .gv .gv-filtres > * { width:auto !important; }
    .gv-input, .gv-select, .gv-textarea { width:100%; border:1.5px solid #dbe3ee; background:#fff; border-radius:10px; padding:8px 12px; font-size:13.5px; color:var(--encre); outline:none; transition:.15s; }
    .gv-input:focus, .gv-select:focus, .gv-textarea:focus { border-color:var(--bleu2); box-shadow:0 0 0 3px rgba(37,99,235,.12); }
    .gv-filtres .gv-input, .gv-filtres .gv-select { width:auto !important; min-width:180px; }
    .gv-filtres .gv-recherche { min-width:260px; }
    .gv-label { display:block; font-size:11.5px; font-weight:800; color:#475569; text-transform:uppercase; letter-spacing:.04em; margin-bottom:5px; }
    .gv-aide { display:block; font-size:12px; color:var(--gris); margin-top:4px; }
    .gv-erreur { display:block; font-size:12px; color:#dc2626; margin-top:4px; font-weight:600; }
    .gv-grille { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px 18px; }
    .gv-grille-3 { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:14px 18px; }
    .gv-plein { grid-column:1 / -1; }
    @media (max-width:900px) { .gv-grille, .gv-grille-3 { grid-template-columns:minmax(0,1fr); } }
    .gv-section-titre { font-size:13px; font-weight:800; color:var(--bleu); text-transform:uppercase; letter-spacing:.05em; margin:4px 0 12px; display:flex; align-items:center; gap:8px; }
    .gv-section-titre::after { content:""; flex:1; height:1px; background:var(--bord); }

    .gv-table-zone { overflow-x:auto; }
    .gv-table { width:100%; border-collapse:separate; border-spacing:0; font-size:13px; }
    .gv-table th { background:#f8fafc; color:#64748b; font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.05em; padding:10px 14px; text-align:left; border-bottom:1px solid var(--bord); white-space:nowrap; }
    .gv-table td { padding:11px 14px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
    .gv-table tr:last-child td { border-bottom:0; }
    .gv-table tbody tr:hover td { background:#fafcff; }
    .gv-table .droite { text-align:right; }
    .gv-table .centre { text-align:center; }
    .gv-cellule-actions { display:flex; gap:6px; justify-content:flex-end; }
    .gv-nom { font-weight:700; color:var(--encre); }
    .gv-sous { font-size:12px; color:var(--gris); }
    .gv-avatar { width:34px; height:34px; border-radius:50%; display:inline-grid; place-items:center; font-weight:800; font-size:12px; color:#fff; background:linear-gradient(135deg,#3b82f6,#1e3a8a); flex:none; }
    .gv-personne { display:flex; align-items:center; gap:10px; }
    .gv-vide { text-align:center; padding:40px 20px; color:var(--gris); }
    .gv-vide i { font-size:28px; color:#cbd5e1; display:block; margin-bottom:8px; }

    .gv-badge { display:inline-flex; align-items:center; gap:5px; padding:3px 9px; border-radius:20px; font-size:11.5px; font-weight:700; white-space:nowrap; }
    .gv-badge::before { content:""; width:6px; height:6px; border-radius:50%; background:currentColor; }
    .gv-badge.sans-point::before { display:none; }
    .gv-b-vert { background:#dcfce7; color:#15803d; } .gv-b-gris { background:#f1f5f9; color:#475569; } .gv-b-orange { background:#ffedd5; color:#c2410c; }
    .gv-b-rouge { background:#fee2e2; color:#b91c1c; } .gv-b-bleu { background:#dbeafe; color:#1d4ed8; } .gv-b-violet { background:#ede9fe; color:#6d28d9; }

    .gv-alerte { border-radius:12px; padding:11px 14px; font-size:13px; margin-bottom:14px; display:flex; gap:10px; align-items:flex-start; }
    .gv-alerte.ok { background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; }
    .gv-alerte.ko { background:#fef2f2; border:1px solid #fecaca; color:#991b1b; }
    .gv-alerte.info { background:#eff6ff; border:1px solid #bfdbfe; color:#1e3a8a; }

    /* Grande fenêtre de modification */
    .gv-modal { position:fixed; inset:0; z-index:2000; display:none; align-items:center; justify-content:center; background:rgba(15,23,42,.55); padding:2vh 2vw; backdrop-filter:blur(2px); }
    .gv-modal.ouvert { display:flex; }
    .gv-modal-boite { background:#fff; border-radius:18px; width:min(1180px,96vw); max-height:94vh; display:flex; flex-direction:column; box-shadow:0 30px 60px -20px rgba(15,23,42,.5); overflow:hidden; }
    .gv-modal-boite.moyen { width:min(760px,96vw); }
    .content-wrapper .gv .gv-modal-boite { width:min(1180px,96vw) !important; }
    .content-wrapper .gv .gv-modal-boite.moyen { width:min(760px,96vw) !important; }
    .content-wrapper .gv .gv-confirm-carte { width:min(620px,96vw) !important; }
    .gv-modal-tete { display:flex; align-items:center; justify-content:space-between; padding:16px 22px; border-bottom:1px solid var(--bord); background:linear-gradient(90deg,#eff6ff,#fff); }
    .gv-modal-tete h4 { margin:0 !important; font-size:17px !important; font-weight:800 !important; color:var(--encre); }
    .gv-modal-tete small { color:var(--gris); font-size:12.5px; display:block; }
    .gv-modal-corps { padding:20px 22px; overflow-y:auto; flex:1; }
    .gv-modal-pied { display:flex; justify-content:flex-end; gap:10px; padding:14px 22px; border-top:1px solid var(--bord); background:#f8fafc; }
    .gv-fermer { border:0; background:#f1f5f9; width:34px; height:34px; border-radius:10px; font-size:16px; color:#475569; cursor:pointer; }

    /* Carte de confirmation centrée */
    .gv-confirm { position:fixed; inset:0; z-index:2100; display:none; align-items:center; justify-content:center; background:rgba(15,23,42,.6); padding:16px; }
    .gv-confirm.ouvert { display:flex; }
    .gv-confirm-carte { background:#fff; border-radius:18px; width:min(620px,96vw); max-height:92vh; overflow-y:auto; box-shadow:0 30px 60px -20px rgba(15,23,42,.55); }
    .gv-confirm-tete { padding:20px 22px 8px; display:flex; gap:14px; align-items:flex-start; }
    .gv-confirm-tete .pastille { width:44px; height:44px; border-radius:12px; display:grid; place-items:center; font-size:18px; background:#fef2f2; color:#dc2626; flex:none; }
    .gv-confirm-tete .pastille.bleu { background:#eff6ff; color:var(--bleu2); } .gv-confirm-tete .pastille.orange { background:#fff7ed; color:#ea580c; }
    .gv-confirm-tete h4 { margin:0 0 4px !important; font-size:17px !important; font-weight:800 !important; }
    .gv-confirm-tete p { margin:0; color:var(--gris); font-size:13px; }
    .gv-confirm-corps { padding:8px 22px 4px; }
    .gv-chaine { list-style:none; padding:0; margin:0 0 10px; counter-reset:etape; }
    .gv-chaine > li { position:relative; padding:9px 12px 9px 42px; border-radius:10px; margin-bottom:6px; font-size:13px; background:#f8fafc; border:1px solid #eef2f7; counter-increment:etape; }
    .gv-chaine > li::before { content:counter(etape); position:absolute; left:10px; top:8px; width:22px; height:22px; border-radius:50%; background:#e2e8f0; color:#334155; font-weight:800; font-size:11.5px; display:grid; place-items:center; }
    .gv-chaine > li.danger { background:#fef2f2; border-color:#fecaca; } .gv-chaine > li.danger::before { background:#dc2626; color:#fff; }
    .gv-chaine > li.attention { background:#fff7ed; border-color:#fed7aa; } .gv-chaine > li.attention::before { background:#ea580c; color:#fff; }
    .gv-arbre { list-style:none; margin:6px 0 0; padding:0 0 0 14px; border-left:2px solid #fecaca; }
    .gv-arbre li { font-size:12.5px; padding:3px 0 3px 8px; color:#334155; }
    .gv-arbre li b { color:#b91c1c; }
    .gv-arbre li.detache b { color:#c2410c; }
    .gv-arbre .gv-arbre { border-left-color:#fde68a; margin-top:2px; }
    .gv-confirm-note { font-size:12.5px; background:#eff6ff; border:1px solid #bfdbfe; color:#1e3a8a; border-radius:10px; padding:9px 12px; margin-bottom:10px; }
    .gv-confirm-pied { display:flex; justify-content:flex-end; gap:10px; padding:14px 22px 18px; }
    .gv-charge { text-align:center; padding:30px; color:var(--gris); }
</style>
@stack('gv-styles')

<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')

        <div class="layout-page">
            @include('components.header', ['page_title' => $titre ?? ''])

            <div class="content-wrapper">
                <div class="container-xxl flex-grow-1 container-p-y gv">
                    @if(session('success'))
                        <div class="gv-alerte ok"><i class="fa-solid fa-circle-check mt-1"></i><div>{!! nl2br(e(session('success'))) !!}</div></div>
                    @endif
                    @if(session('error'))
                        <div class="gv-alerte ko"><i class="fa-solid fa-triangle-exclamation mt-1"></i><div>{{ session('error') }}</div></div>
                    @endif

                    @yield('contenu')
                </div>

                @include('components.footer')
            </div>
        </div>
    </div>
    <div class="layout-overlay layout-menu-toggle"></div>
</div>

{{-- Carte de confirmation unique, remplie par GV.confirmer / GV.supprimer --}}
<div class="gv-confirm" id="gvConfirm" role="dialog" aria-modal="true">
    <div class="gv-confirm-carte">
        <div class="gv-confirm-tete">
            <div class="pastille" id="gvConfirmPastille"><i class="fa-solid fa-trash-can"></i></div>
            <div><h4 id="gvConfirmTitre"></h4><p id="gvConfirmTexte"></p></div>
        </div>
        <form method="POST" id="gvConfirmForm" autocomplete="off">
            @csrf
            <input type="hidden" name="_method" id="gvConfirmMethode" value="POST">
            <div class="gv-confirm-corps" id="gvConfirmCorps"></div>
            <div class="gv-confirm-pied">
                <button type="button" class="gv-btn gv-btn-clair" data-gv-fermer-confirm>Annuler</button>
                <button type="submit" class="gv-btn gv-btn-danger" id="gvConfirmBouton">Confirmer</button>
            </div>
        </form>
    </div>
</div>

<script>
window.GV = (function () {
    const echapper = (t) => String(t ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const jeton = document.querySelector('meta[name="csrf-token"]')?.content;

    function ouvrir(id) { const m = document.getElementById(id); if (m) { m.classList.add('ouvert'); document.body.style.overflow = 'hidden'; } }
    function fermer(id) { const m = document.getElementById(id); if (m) { m.classList.remove('ouvert'); } if (!document.querySelector('.gv-modal.ouvert, .gv-confirm.ouvert')) document.body.style.overflow = ''; }

    document.addEventListener('click', (e) => {
        const o = e.target.closest('[data-gv-ouvrir]'); if (o) { e.preventDefault(); ouvrir(o.dataset.gvOuvrir); }
        const f = e.target.closest('[data-gv-fermer]'); if (f) { e.preventDefault(); fermer(f.closest('.gv-modal').id); }
        if (e.target.closest('[data-gv-fermer-confirm]')) { e.preventDefault(); fermer('gvConfirm'); }
        if (e.target.classList.contains('gv-modal')) fermer(e.target.id);
        if (e.target.id === 'gvConfirm') fermer('gvConfirm');
    });
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (document.getElementById('gvConfirm').classList.contains('ouvert')) return fermer('gvConfirm');
        const m = [...document.querySelectorAll('.gv-modal.ouvert')].pop(); if (m) fermer(m.id);
    });

    /** Soumet un formulaire de fenêtre en arrière-plan : erreurs affichées sous chaque champ. */
    async function envoyer(form) {
        form.querySelectorAll('.gv-erreur[data-auto]').forEach(n => n.remove());
        const bouton = form.querySelector('[type=submit]'); if (bouton) bouton.disabled = true;
        try {
            const r = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': jeton } });
            const d = await r.json().catch(() => ({}));
            if (r.ok) { window.location.href = d.redirection || window.location.href.split('#')[0]; return; }
            const erreurs = d.errors || { _: [d.message || 'Une erreur est survenue.'] };
            let premier = null;
            for (const [champ, messages] of Object.entries(erreurs)) {
                const nom = champ.replace(/\.(\w+)/g, '[$1]');
                let cible = form.querySelector(`[name="${nom}"]`) || form.querySelector(`[name="${nom}[]"]`) || form.querySelector(`[data-erreur-pour="${champ.split('.')[0]}"]`);
                const n = document.createElement('span'); n.className = 'gv-erreur'; n.dataset.auto = 1; n.textContent = messages[0];
                if (cible) { (cible.closest('.gv-champ') || cible.parentNode).appendChild(n); premier = premier || cible; }
                else { const zone = form.querySelector('.gv-erreurs-globales') || form; zone.prepend(n); }
            }
            premier?.scrollIntoView({ block: 'center', behavior: 'smooth' });
        } catch (err) {
            alert('Connexion impossible. Réessayez.');
        } finally { if (bouton) bouton.disabled = false; }
    }
    document.addEventListener('submit', (e) => {
        if (e.target.matches('form[data-gv-ajax]')) { e.preventDefault(); envoyer(e.target); }
    });

    function rendreArbre(noeuds) {
        if (!noeuds || !noeuds.length) return '';
        return '<ul class="gv-arbre">' + noeuds.map(n => `<li class="${n.mode}">${n.mode === 'detache' ? 'puis détache' : 'puis supprime'} <b>${Number(n.nombre).toLocaleString('fr-FR')}</b> ${echapper(n.libelle)}${rendreArbre(n.enfants)}</li>`).join('') + '</ul>';
    }

    /**
     * Carte de confirmation générique.
     * o = { titre, texte, etapes:[{texte,niveau}], arbre, note, action, methode, bouton, couleur ('rouge'|'bleu'|'orange'), icone, champs (HTML), saisie }
     */
    function confirmer(o) {
        const carte = document.getElementById('gvConfirm');
        document.getElementById('gvConfirmTitre').textContent = o.titre || 'Confirmer';
        document.getElementById('gvConfirmTexte').textContent = o.texte || '';
        const p = document.getElementById('gvConfirmPastille');
        p.className = 'pastille ' + (o.couleur === 'bleu' ? 'bleu' : o.couleur === 'orange' ? 'orange' : '');
        p.innerHTML = `<i class="fa-solid ${o.icone || 'fa-trash-can'}"></i>`;
        let html = '';
        if (o.etapes && o.etapes.length) {
            html += '<ol class="gv-chaine">' + o.etapes.map((e, i) => `<li class="${e.niveau || ''}">${echapper(e.texte)}${(i === o.etapes.length - 1 && o.arbre) ? rendreArbre(o.arbre) : ''}</li>`).join('') + '</ol>';
        }
        if (o.note) html += `<div class="gv-confirm-note"><i class="fa-solid fa-circle-info me-1"></i>${echapper(o.note)}</div>`;
        if (o.champs) html += o.champs;
        if (o.saisie) html += `<label class="gv-label mt-2">Pour confirmer, saisissez « ${echapper(o.saisie)} »</label><input class="gv-input" name="confirmation" autocomplete="off" data-attendu="${echapper(o.saisie)}" spellcheck="false">`;
        document.getElementById('gvConfirmCorps').innerHTML = html;
        const form = document.getElementById('gvConfirmForm');
        form.action = o.action; document.getElementById('gvConfirmMethode').value = o.methode || 'POST';
        const b = document.getElementById('gvConfirmBouton');
        b.textContent = o.bouton || 'Confirmer';
        b.className = 'gv-btn ' + (o.couleur === 'bleu' ? 'gv-btn-primaire' : 'gv-btn-danger');
        const champ = form.querySelector('[data-attendu]');
        b.disabled = !!champ;
        if (champ) champ.addEventListener('input', () => { b.disabled = champ.value.trim() !== champ.dataset.attendu; });
        carte.classList.add('ouvert'); document.body.style.overflow = 'hidden';
        setTimeout(() => { (form.querySelector('textarea, input:not([type=hidden])') || b).focus({ preventScroll: true }); carte.querySelector('.gv-confirm-carte').scrollTop = 0; }, 50);
    }

    /** Lit l'aperçu de la cascade, puis ouvre la carte de suppression. */
    async function supprimer(urlApercu, action, bouton) {
        const carte = document.getElementById('gvConfirm');
        document.getElementById('gvConfirmTitre').textContent = 'Lecture des conséquences…';
        document.getElementById('gvConfirmTexte').textContent = '';
        document.getElementById('gvConfirmCorps').innerHTML = '<div class="gv-charge"><i class="fa-solid fa-spinner fa-spin"></i> Calcul de ce que la suppression emporterait…</div>';
        document.getElementById('gvConfirmBouton').disabled = true;
        carte.classList.add('ouvert');
        try {
            const r = await fetch(urlApercu, { headers: { 'Accept': 'application/json' } });
            const d = await r.json();
            if (!r.ok) throw new Error(d.message || 'Aperçu indisponible');
            const c = d.cascade || d;
            confirmer({
                titre: c.titre, action, methode: 'DELETE', bouton: bouton || 'Supprimer',
                texte: c.reversible ? 'Voici, dans l\'ordre, ce que cette suppression entraîne.' : 'Action définitive. Voici, dans l\'ordre, ce que cette suppression entraîne.',
                etapes: c.etapes, arbre: c.arbre, note: c.note, saisie: c.saisie,
            });
        } catch (err) {
            document.getElementById('gvConfirmTitre').textContent = 'Aperçu indisponible';
            document.getElementById('gvConfirmCorps').innerHTML = `<div class="gv-alerte ko">${echapper(err.message)}</div>`;
        }
    }

    return { ouvrir, fermer, envoyer, confirmer, supprimer, echapper };
})();
</script>
@stack('gv-scripts')
</body>
</html>
