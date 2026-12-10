<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact">
@include('components.head')
<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Analyse <span class="text-blue-600">IA Comptable</span>'])
            <div class="content-wrapper">
<style>
    .eia2 { display:flex; flex-direction:column; height:calc(100vh - 150px); min-height:560px; margin:0 20px 16px; background:#fff; border:1px solid #e5eaf3; border-radius:16px; box-shadow:0 6px 20px rgba(20,48,90,.05); overflow:hidden; }
    .content-wrapper .eia2 { width:auto !important; max-width:none !important; }
    .eia2-barre { display:flex; align-items:center; gap:10px; padding:10px 16px; border-bottom:1px solid #eef2f7; background:#fff; flex-wrap:wrap; }
    .eia2-onglets { display:flex; gap:4px; background:#f1f5f9; padding:4px; border-radius:12px; }
    .content-wrapper .eia2-onglets > *, .content-wrapper .eia2-barre > * { width:auto !important; }
    .eia2-onglet { border:none; background:transparent; color:#475569; font-size:13px; font-weight:600; padding:7px 14px; border-radius:9px; cursor:pointer; display:flex; align-items:center; gap:7px; }
    .eia2-onglet.actif { background:#fff; color:#1e40af; box-shadow:0 1px 3px rgba(15,23,42,.1); }
    .eia2-onglet .eia2-pastille { background:#dbeafe; color:#1e40af; border-radius:999px; font-size:11px; padding:0 7px; }
    .eia2-droite { margin-left:auto; display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
    .eia2-modele { display:inline-flex; align-items:center; gap:7px; font-size:12px; font-weight:600; color:#1e40af; background:#eff6ff; border:1px solid #dbeafe; padding:5px 11px; border-radius:999px; }
    .eia2-modele.off { color:#92400e; background:#fffbeb; border-color:#fde68a; }
    .eia2-projet { display:inline-flex; align-items:center; gap:7px; font-size:12px; font-weight:600; color:#334155; background:#f8fafc; border:1px solid #e2e8f0; padding:5px 11px; border-radius:999px; }
    .eia2-btn { display:inline-flex; align-items:center; gap:7px; border:1px solid #dbe4f3; background:#fff; color:#1e40af; font-size:13px; font-weight:600; padding:7px 12px; border-radius:10px; cursor:pointer; text-decoration:none; }
    .eia2-btn:hover { background:#eff6ff; }
    .eia2-panneau { flex:1; min-height:0; display:none; }
    .eia2-panneau.actif { display:flex; flex-direction:column; }
    .eia2-fil { flex:1; overflow-y:auto; padding:24px 28px 8px; background:#f7f9fc; }
    .eia2-accueil { max-width:820px; margin:24px auto; text-align:center; }
    .eia2-accueil .eia2-logo { width:60px; height:60px; border-radius:18px; margin:0 auto 14px; background:linear-gradient(135deg,#1e40af,#3b82f6); color:#fff; display:flex; align-items:center; justify-content:center; font-size:26px; box-shadow:0 10px 24px rgba(37,99,235,.25); }
    .eia2-accueil h2 { font-size:22px; font-weight:800; color:#0f172a; margin:0 0 6px; }
    .eia2-accueil p { color:#64748b; font-size:14px; margin:0 0 22px; }
    .eia2-sugg { display:grid; grid-template-columns:repeat(auto-fit,minmax(230px,1fr)); gap:10px; text-align:left; }
    .eia2-sugg button { border:1px solid #e2e8f0; background:#fff; border-radius:12px; padding:12px 14px; font-size:13px; color:#334155; cursor:pointer; display:flex; gap:10px; align-items:flex-start; transition:.15s; text-align:left; }
    .eia2-sugg button:hover { border-color:#93c5fd; box-shadow:0 4px 12px rgba(37,99,235,.08); }
    .eia2-sugg i { color:#2563eb; margin-top:2px; }
    .eia2-compo { padding:12px 28px 14px; background:#fff; border-top:1px solid #eef2f7; }
    .eia2-cadre { max-width:1100px; margin:0 auto; border:1px solid #dbe4f3; border-radius:16px; padding:8px 8px 8px 14px; display:flex; align-items:flex-end; gap:8px; background:#fff; box-shadow:0 2px 8px rgba(15,23,42,.04); }
    .content-wrapper .eia2-cadre > * { width:auto !important; }
    .eia2-cadre:focus-within { border-color:#93c5fd; box-shadow:0 0 0 4px rgba(37,99,235,.08); }
    .eia2-cadre textarea { flex:1 !important; border:none; outline:none; resize:none; font-size:14.5px; line-height:1.5; padding:8px 0; max-height:220px; min-height:24px; background:transparent; color:#0f172a; }
    .eia2-icone { width:38px; height:38px; border-radius:11px; border:none; background:#f1f5f9; color:#475569; display:flex; align-items:center; justify-content:center; cursor:pointer; flex:0 0 38px; }
    .eia2-icone:hover { background:#e2e8f0; }
    .eia2-envoyer { background:#2563eb; color:#fff; } .eia2-envoyer:hover { background:#1d4ed8; } .eia2-envoyer[disabled] { opacity:.5; cursor:not-allowed; }
    .eia2-pj { max-width:1100px; margin:0 auto 8px; display:flex; flex-wrap:wrap; gap:6px; }
    .eia2-pj span { display:inline-flex; align-items:center; gap:6px; font-size:12px; background:#eff6ff; color:#1e40af; border-radius:999px; padding:4px 10px; }
    .eia2-pj button { border:none; background:none; color:#64748b; cursor:pointer; padding:0; }
    .eia2-aide { max-width:1100px; margin:6px auto 0; font-size:11.5px; color:#94a3b8; display:flex; gap:14px; flex-wrap:wrap; }
    .eia2-aide kbd { background:#f1f5f9; color:#475569; border-radius:5px; padding:1px 5px; font-size:11px; border:1px solid #e2e8f0; }
    .eia2-avis { max-width:1100px; margin:0 auto 8px; font-size:12.5px; color:#475569; background:#f8fafc; border-radius:10px; padding:7px 12px; display:none; }
    .eia2-liste { flex:1; overflow-y:auto; padding:22px 28px; background:#f7f9fc; }
    .eia2-grille { display:grid; grid-template-columns:repeat(auto-fit,minmax(320px,1fr)); gap:18px; align-items:start; }
    .eia2-carte { background:#fff; border:1px solid #e5eaf3; border-radius:14px; overflow:hidden; }
    .eia2-carte h3 { font-size:14px; font-weight:800; color:#0f172a; margin:0; padding:14px 16px; border-bottom:1px solid #eef2f7; display:flex; align-items:center; gap:8px; }
    .eia2-ligne { display:flex; align-items:center; gap:12px; padding:11px 16px; border-bottom:1px solid #f1f5f9; cursor:pointer; text-decoration:none; color:inherit; }
    .eia2-ligne:hover { background:#f8fafc; }
    .eia2-ligne:last-child { border-bottom:none; }
    .eia2-ligne .t { font-size:13.5px; font-weight:600; color:#1e293b; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .eia2-ligne .s { font-size:12px; color:#64748b; }
    .eia2-ligne .ic { width:34px; height:34px; border-radius:10px; display:flex; align-items:center; justify-content:center; flex:0 0 34px; background:#eff6ff; color:#2563eb; }
    .eia2-vide { padding:28px 16px; text-align:center; color:#94a3b8; font-size:13px; }
    .eia2-projets { display:grid; grid-template-columns:repeat(auto-fill,minmax(260px,1fr)); gap:16px; }
    .eia2-projet-carte { background:#fff; border:1px solid #e5eaf3; border-radius:14px; padding:16px; display:flex; flex-direction:column; gap:8px; }
    .eia2-projet-carte .entete { display:flex; align-items:center; gap:10px; }
    .eia2-projet-carte .pastille { width:36px; height:36px; border-radius:10px; color:#fff; display:flex; align-items:center; justify-content:center; }
    .eia2-projet-carte .nom { font-weight:800; color:#0f172a; font-size:14px; }
    .eia2-projet-carte .desc { font-size:12.5px; color:#64748b; min-height:34px; }
    .eia2-projet-carte .actions { display:flex; gap:8px; margin-top:auto; }
    .eia2-form { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:18px; background:#fff; border:1px solid #e5eaf3; border-radius:14px; padding:14px; }
    .content-wrapper .eia2-form > * { width:auto !important; }
    .eia2-form input, .eia2-form textarea { border:1px solid #dbe4f3; border-radius:10px; padding:8px 12px; font-size:13px; flex:1 1 220px !important; }
    .eia2-chargement { padding:40px; text-align:center; color:#94a3b8; }
    @media (max-width: 768px) { .eia2 { margin:0 8px 8px; height:calc(100vh - 120px); } .eia2-fil, .eia2-compo, .eia2-liste { padding-left:12px; padding-right:12px; } }
</style>

<div class="eia2" id="eia2">
    <div class="eia2-barre">
        <div class="eia2-onglets" role="tablist">
            <button class="eia2-onglet" data-onglet="chat"><i class="fas fa-comments"></i>Chat IA</button>
            <button class="eia2-onglet" data-onglet="historique"><i class="fas fa-clock-rotate-left"></i>Historique</button>
            <button class="eia2-onglet" data-onglet="projets"><i class="fas fa-folder-open"></i>Projets</button>
        </div>
        <div class="eia2-droite">
            @if($projet)
                <span class="eia2-projet" title="Les consignes et fichiers de ce projet accompagnent chaque question"><i class="fas fa-folder" style="color:{{ $projet->couleur ?: '#2563eb' }}"></i>{{ $projet->titre }}
                    <a href="{{ route('excel_ia.index') }}" style="color:#94a3b8" title="Quitter le projet"><i class="fas fa-xmark"></i></a></span>
            @endif
            @if($modele)
                <span class="eia2-modele"><i class="fas fa-microchip"></i>Modèle : {{ $modele }}</span>
            @else
                <span class="eia2-modele off"><i class="fas fa-plug-circle-xmark"></i>IA non configurée pour ce dossier</span>
            @endif
            <button class="eia2-btn" id="eia2Nouvelle"><i class="fas fa-plus"></i>Nouvelle conversation</button>
        </div>
    </div>

    {{-- ─── Chat ─── --}}
    <div class="eia2-panneau" data-panneau="chat">
        <div class="eia2-fil" id="eia2Fil">
            <div class="eia2-accueil" id="eia2Accueil">
                <div class="eia2-logo"><i class="fas fa-calculator"></i></div>
                <h2>Que voulez-vous faire aujourd'hui ?</h2>
                <p>Posez une question SYSCOHADA, joignez un relevé, un tableau Excel ou une facture, ou décrivez une opération : l'IA propose l'écriture et vous la validez.</p>
                <div class="eia2-sugg">
                    <button data-sugg><i class="fas fa-file-signature"></i>Passe l'écriture d'une facture d'électricité CIE de 118 000 F TTC payée par banque</button>
                    <button data-sugg><i class="fas fa-scale-balanced"></i>Analyse la balance de l'exercice et signale les soldes anormaux</button>
                    <button data-sugg><i class="fas fa-chart-pie"></i>Commente le compte de résultat et le tableau des flux de trésorerie</button>
                    <button data-sugg><i class="fas fa-hand-holding-dollar"></i>Comment comptabiliser une avance sur salaire ?</button>
                </div>
            </div>
        </div>
        <div class="eia2-compo">
            <div class="eia2-avis" id="eia2Avis"></div>
            <div class="eia2-pj" id="eia2Pj"></div>
            <div class="eia2-cadre">
                <textarea id="eia2Saisie" rows="1" maxlength="8000" placeholder="Écrivez votre question ou décrivez l'opération à comptabiliser…"></textarea>
                <input type="file" id="eia2Fichiers" multiple accept=".xlsx,.xls,.csv,.pdf,.jpg,.jpeg,.png" hidden>
                <button class="eia2-icone" id="eia2Joindre" title="Joindre des fichiers (Excel, CSV, PDF, image)"><i class="fas fa-paperclip"></i></button>
                <button class="eia2-icone iac-micro" id="eia2Micro" title="Dicter (micro)"><i class="fas fa-microphone"></i></button>
                <button class="eia2-icone eia2-envoyer" id="eia2Envoyer" title="Envoyer (Entrée)"><i class="fas fa-paper-plane"></i></button>
            </div>
            <div class="eia2-aide">
                <span><kbd>Entrée</kbd> envoyer · <kbd>Maj</kbd>+<kbd>Entrée</kbd> nouvelle ligne</span>
                <span><i class="fas fa-microphone"></i> dictée vocale</span>
                <span>10 fichiers max · 20 Mo par fichier</span>
                <span>Aucune écriture n'est enregistrée sans votre validation</span>
            </div>
        </div>
    </div>

    {{-- ─── Historique ─── --}}
    <div class="eia2-panneau" data-panneau="historique">
        <div class="eia2-liste"><div class="eia2-grille" id="eia2Historique"><div class="eia2-chargement"><i class="fas fa-spinner fa-spin"></i></div></div></div>
    </div>

    {{-- ─── Projets ─── --}}
    <div class="eia2-panneau" data-panneau="projets">
        <div class="eia2-liste">
            <form class="eia2-form" method="POST" action="{{ route('excel_ia.projets.store') }}">
                @csrf
                <input name="titre" required maxlength="255" placeholder="Nom du nouveau projet (ex. Révision 2026, Paie mensuelle…)">
                <input name="instructions" placeholder="Consignes pour l'IA (facultatif)">
                <input type="hidden" name="couleur" value="#2563eb">
                <button class="eia2-btn" type="submit" style="background:#2563eb;color:#fff;border-color:#2563eb"><i class="fas fa-plus"></i>Créer le projet</button>
            </form>
            <div class="eia2-projets" id="eia2Projets"><div class="eia2-chargement"><i class="fas fa-spinner fa-spin"></i></div></div>
        </div>
    </div>
</div>

@php $initiales = mb_strtoupper(mb_substr(auth()->user()->name ?? 'M', 0, 1) . mb_substr(auth()->user()->last_name ?? '', 0, 1)); @endphp
@include('ia.partials.chat_commun')
<script>
(function () {
    const URL_CONVERSATION = '{{ route('ia.conversation') }}';
    const URL_DONNEES = '{{ route('excel_ia.donnees') }}';
    const PROJET_ID = {{ $projet ? (int) $projet->id : 'null' }};
    const INITIALES = @json($initiales);
    let conversationId = {{ $conversationId ? (int) $conversationId : 'null' }};
    let fichiers = [];
    let occupe = false;
    let donnees = null; // onglets Historique / Projets : chargés une seule fois

    const fil = document.getElementById('eia2Fil');
    const accueil = document.getElementById('eia2Accueil');
    const saisie = document.getElementById('eia2Saisie');
    const btnEnvoyer = document.getElementById('eia2Envoyer');
    const avis = document.getElementById('eia2Avis');
    const opts = { initiales: INITIALES, couleur: '#2563eb', icone: 'fa-calculator' };

    // ── Onglets instantanés (aucun rechargement) ──
    function ouvrir(onglet) {
        document.querySelectorAll('.eia2-onglet').forEach(b => b.classList.toggle('actif', b.dataset.onglet === onglet));
        document.querySelectorAll('.eia2-panneau').forEach(p => p.classList.toggle('actif', p.dataset.panneau === onglet));
        if (onglet !== 'chat') charger();
        if (onglet === 'chat') saisie.focus();
        const u = new URL(location.href);
        if (onglet === 'chat') u.searchParams.delete('onglet'); else u.searchParams.set('onglet', onglet);
        history.replaceState(null, '', u);
    }
    document.querySelectorAll('.eia2-onglet').forEach(b => b.addEventListener('click', () => ouvrir(b.dataset.onglet)));

    async function charger(forcer = false) {
        if (donnees && !forcer) return;
        try {
            donnees = await (await fetch(URL_DONNEES, { headers: { 'Accept': 'application/json' } })).json();
        } catch (e) { donnees = { conversations: [], analyses: [], projets: [] }; }
        rendreHistorique(); rendreProjets();
    }

    function rendreHistorique() {
        const esc = IaChat.esc;
        const conv = donnees.conversations.length ? donnees.conversations.map(c => `
            <div class="eia2-ligne" data-conv="${c.id}"><div class="ic"><i class="fas fa-comments"></i></div>
                <div style="min-width:0;flex:1"><div class="t">${esc(c.titre)}</div><div class="s">${c.messages} messages · ${esc(c.relative || '')}</div></div>
                <i class="fas fa-chevron-right" style="color:#cbd5e1"></i></div>`).join('') : '<div class="eia2-vide">Aucune conversation pour le moment.</div>';
        const ana = donnees.analyses.length ? donnees.analyses.map(a => `
            <a class="eia2-ligne" href="${a.url}"><div class="ic" style="background:#ecfdf5;color:#059669"><i class="fas fa-file-excel"></i></div>
                <div style="min-width:0;flex:1"><div class="t">${esc((a.fichiers || []).join(', ') || 'Analyse')}</div><div class="s">${a.nb} lignes · ${esc(a.date)} · ${esc(a.auteur)}</div></div>
                ${a.injecte ? '<span class="iac-badge validee">Enregistrée</span>' : ''}</a>`).join('') : '<div class="eia2-vide">Aucune analyse de fichiers archivée.</div>';
        document.getElementById('eia2Historique').innerHTML = `
            <div class="eia2-carte"><h3><i class="fas fa-comments" style="color:#2563eb"></i>Conversations</h3>${conv}</div>
            <div class="eia2-carte"><h3><i class="fas fa-box-archive" style="color:#059669"></i>Anciennes analyses de fichiers</h3>${ana}</div>`;
        document.querySelectorAll('[data-conv]').forEach(el => el.addEventListener('click', () => { chargerConversation(+el.dataset.conv); ouvrir('chat'); }));
    }

    function rendreProjets() {
        const esc = IaChat.esc;
        document.getElementById('eia2Projets').innerHTML = donnees.projets.length ? donnees.projets.map(p => `
            <div class="eia2-projet-carte">
                <div class="entete"><div class="pastille" style="background:${esc(p.couleur)}"><i class="fas fa-folder"></i></div>
                    <div><div class="nom">${esc(p.titre)}</div><div class="s" style="font-size:12px;color:#64748b">${p.fichiers} fichier(s) · ${esc(p.date)}</div></div></div>
                <div class="desc">${esc(p.instructions || 'Aucune consigne particulière.')}</div>
                <div class="actions"><a class="eia2-btn" href="${p.chat}"><i class="fas fa-comments"></i>Discuter</a><a class="eia2-btn" href="${p.url}"><i class="fas fa-gear"></i>Gérer</a></div>
            </div>`).join('') : '<div class="eia2-vide" style="grid-column:1/-1">Aucun projet. Créez-en un pour regrouper consignes et fichiers de référence.</div>';
    }

    // ── Conversation ──
    function vider() {
        fil.querySelectorAll('.iac-msg').forEach(e => e.remove());
        accueil.style.display = '';
    }
    function afficher(el) { accueil.style.display = 'none'; fil.appendChild(el); fil.scrollTop = fil.scrollHeight; }

    async function chargerConversation(id) {
        conversationId = id;
        vider();
        const u = new URL(URL_CONVERSATION); u.searchParams.set('espace', 'excel_ia'); u.searchParams.set('conversation_id', id);
        const data = await (await fetch(u, { headers: { 'Accept': 'application/json' } })).json();
        (data.messages || []).forEach(m => afficher(IaChat.message(m, opts)));
        const url = new URL(location.href); url.searchParams.set('conversation', id); history.replaceState(null, '', url);
    }

    document.getElementById('eia2Nouvelle').addEventListener('click', () => {
        conversationId = null; vider(); saisie.focus();
        const url = new URL(location.href); url.searchParams.delete('conversation'); history.replaceState(null, '', url);
        ouvrir('chat');
    });

    function montrerAvis(texte) { avis.textContent = texte; avis.style.display = 'block'; setTimeout(() => avis.style.display = 'none', 6000); }

    // ── Pièces jointes ──
    const inputFichiers = document.getElementById('eia2Fichiers');
    document.getElementById('eia2Joindre').addEventListener('click', () => inputFichiers.click());
    inputFichiers.addEventListener('change', () => {
        for (const f of inputFichiers.files) {
            if (fichiers.length >= 10) { montrerAvis('10 fichiers au maximum par message.'); break; }
            if (f.size > 20 * 1024 * 1024) { montrerAvis(`« ${f.name} » dépasse 20 Mo.`); continue; }
            if (!fichiers.find(x => x.name === f.name && x.size === f.size)) fichiers.push(f);
        }
        inputFichiers.value = '';
        rendrePj();
    });
    function rendrePj() {
        const zone = document.getElementById('eia2Pj');
        zone.innerHTML = fichiers.map((f, i) => `<span><i class="fas fa-file"></i>${IaChat.esc(f.name)}<button data-retirer="${i}" title="Retirer"><i class="fas fa-xmark"></i></button></span>`).join('');
        zone.querySelectorAll('[data-retirer]').forEach(b => b.addEventListener('click', () => { fichiers.splice(+b.dataset.retirer, 1); rendrePj(); }));
    }

    // ── Envoi ──
    async function envoyer(texteForce) {
        const texte = (texteForce ?? saisie.value).trim();
        if ((!texte && !fichiers.length) || occupe) return;
        dictee.arreter();
        occupe = true; btnEnvoyer.disabled = true;
        afficher(IaChat.message({ role: 'user', contenu: texte, fichiers: fichiers.map(f => f.name) }, opts));
        const fd = new FormData();
        fd.append('espace', 'excel_ia');
        fd.append('message', texte);
        if (conversationId) fd.append('conversation_id', conversationId);
        if (PROJET_ID) fd.append('projet_id', PROJET_ID);
        fichiers.forEach(f => fd.append('fichiers[]', f));
        saisie.value = ''; ajuster(); fichiers = []; rendrePj();
        const attente = IaChat.enAttente(opts); afficher(attente);

        const data = await IaChat.envoyer(fd);
        attente.remove();
        if (data.success) {
            if (!conversationId) {
                conversationId = data.conversation_id;
                const url = new URL(location.href); url.searchParams.set('conversation', conversationId); history.replaceState(null, '', url);
                donnees = null; // l'historique devra se recharger
            }
            afficher(IaChat.message(data.message, opts));
        } else {
            afficher(IaChat.erreur(data.error || 'La demande a échoué.', data.error_type));
        }
        occupe = false; btnEnvoyer.disabled = false; saisie.focus();
    }

    const ajuster = IaChat.brancherSaisie(saisie, () => envoyer());
    const dictee = IaChat.brancherDictee(document.getElementById('eia2Micro'), saisie, ajuster, montrerAvis);
    btnEnvoyer.addEventListener('click', () => envoyer());
    document.querySelectorAll('[data-sugg]').forEach(b => b.addEventListener('click', () => envoyer(b.innerText.trim())));

    // ── Démarrage ──
    ouvrir(@json($onglet));
    if (conversationId) chargerConversation(conversationId);
    @if($generer && $projet)
        envoyer("Génère les écritures comptables à partir des fichiers et consignes du projet « {{ addslashes($projet->titre) }} ».");
    @endif
})();
</script>
            </div>
        </div>
    </div>
    <div class="layout-overlay layout-menu-toggle"></div>
</div>
@include('components.footer')
</body>
</html>
