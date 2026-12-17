<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact">
@include('components.head')
<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Assistant <span class="text-blue-600">IA Premium</span>'])
            <div class="content-wrapper">
<style>
    .aip { display:grid; grid-template-columns:300px minmax(0,1fr); gap:18px; margin:0 20px 16px; height:calc(100vh - 150px); min-height:600px; }
    .content-wrapper .aip { width:auto !important; max-width:none !important; }
    .content-wrapper .aip > * { width:auto !important; max-width:none !important; min-width:0; }
    .aip-experts { background:#fff; border:1px solid #e5eaf3; border-radius:16px; box-shadow:0 6px 20px rgba(20,48,90,.05); padding:16px 12px; overflow-y:auto; }
    .aip-experts h2 { font-size:13px; font-weight:800; text-transform:uppercase; letter-spacing:.06em; color:#64748b; margin:2px 8px 12px; }
    .aip-expert { display:flex; align-items:center; gap:12px; width:100%; border:2px solid transparent; background:#fff; border-radius:14px; padding:10px; cursor:pointer; text-align:left; transition:.15s; margin-bottom:6px; }
    .aip-expert:hover { background:var(--fond); }
    .aip-expert.actif { background:var(--fond); border-color:var(--couleur); box-shadow:0 6px 16px -8px var(--couleur); }
    .aip-expert .ic { width:48px; height:48px; flex:0 0 48px; border-radius:14px; background:var(--couleur); color:#fff; display:flex; align-items:center; justify-content:center; font-size:20px; box-shadow:0 6px 14px -6px var(--couleur); }
    .aip-expert .nom { font-weight:800; font-size:14px; color:#0f172a; }
    .aip-expert .desc { font-size:12px; color:#64748b; }
    .aip-expert .compte { margin-left:auto; font-size:11px; font-weight:700; color:var(--couleur); background:#fff; border:1px solid var(--couleur); border-radius:999px; padding:1px 8px; }
    .aip-modele { margin:14px 8px 0; font-size:12px; color:#1e40af; background:#eff6ff; border:1px solid #dbeafe; border-radius:10px; padding:8px 10px; display:flex; gap:8px; align-items:center; }
    .aip-modele.off { color:#92400e; background:#fffbeb; border-color:#fde68a; }
    .aip-chat { display:flex; flex-direction:column; background:#fff; border:1px solid #e5eaf3; border-radius:16px; box-shadow:0 6px 20px rgba(20,48,90,.05); overflow:hidden; }
    .aip-tete { display:flex; align-items:center; gap:14px; padding:16px 20px; color:#fff; background:linear-gradient(120deg, var(--couleur), color-mix(in srgb, var(--couleur) 70%, #0f172a)); }
    .content-wrapper .aip-tete > * { width:auto !important; }
    .content-wrapper .aip-tete > .ic { width:52px !important; flex:0 0 52px; }
    .aip-tete .ic { width:52px; height:52px; border-radius:16px; background:rgba(255,255,255,.18); display:flex; align-items:center; justify-content:center; font-size:22px; border:1px solid rgba(255,255,255,.3); }
    .aip-tete .nom { font-size:18px; font-weight:800; }
    .aip-tete .desc { font-size:13px; opacity:.9; }
    .aip-tete .actions { margin-left:auto; display:flex; gap:8px; }
    .aip-tete button { border:1px solid rgba(255,255,255,.35); background:rgba(255,255,255,.12); color:#fff; border-radius:10px; padding:7px 12px; font-size:12.5px; font-weight:600; cursor:pointer; }
    .aip-tete button:hover { background:rgba(255,255,255,.22); }
    .aip-fil { flex:1; overflow-y:auto; padding:22px 24px 8px; background:linear-gradient(180deg, var(--fond) 0, #f7f9fc 160px); }
    .aip-accueil { max-width:760px; margin:20px auto; text-align:center; }
    .aip-accueil .ic { width:72px; height:72px; margin:0 auto 12px; border-radius:22px; background:var(--couleur); color:#fff; display:flex; align-items:center; justify-content:center; font-size:30px; box-shadow:0 14px 28px -12px var(--couleur); }
    .aip-accueil h3 { font-size:20px !important; font-weight:800; color:#0f172a; margin:0 0 4px; }
    .aip-accueil p { color:#64748b; font-size:14px; margin:0 0 18px; }
    .aip-sugg { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:10px; }
    .aip-sugg button { border:1px solid #e2e8f0; background:#fff; border-radius:12px; padding:12px 14px; font-size:13px; color:#334155; cursor:pointer; text-align:left; display:flex; gap:9px; }
    .aip-sugg button:hover { border-color:var(--couleur); }
    .aip-sugg i { color:var(--couleur); margin-top:2px; }
    .aip-compo { padding:12px 20px 14px; border-top:1px solid #eef2f7; background:#fff; }
    .aip-cadre { display:flex; align-items:flex-end; gap:8px; border:1px solid #dbe4f3; border-radius:16px; padding:8px 8px 8px 14px; }
    .content-wrapper .aip-cadre > * { width:auto !important; }
    .aip-cadre:focus-within { border-color:var(--couleur); box-shadow:0 0 0 4px color-mix(in srgb, var(--couleur) 12%, transparent); }
    .aip-cadre textarea { flex:1 !important; border:none; outline:none; resize:none; font-size:14.5px; line-height:1.5; padding:8px 0; max-height:220px; background:transparent; }
    .aip-bt { width:38px; height:38px; flex:0 0 38px; border-radius:11px; border:none; background:#f1f5f9; color:#475569; display:flex; align-items:center; justify-content:center; cursor:pointer; }
    .aip-bt:hover { background:#e2e8f0; }
    .aip-bt.envoyer { background:var(--couleur); color:#fff; } .aip-bt.envoyer[disabled] { opacity:.5; }
    .aip-pj { display:flex; flex-wrap:wrap; gap:6px; margin-bottom:6px; }
    .aip-pj span { font-size:12px; background:var(--fond); color:#334155; border-radius:999px; padding:3px 10px; display:inline-flex; gap:6px; align-items:center; }
    .aip-pj button { border:none; background:none; cursor:pointer; color:#64748b; padding:0; }
    .aip-aide { font-size:11.5px; color:#94a3b8; margin-top:6px; display:flex; flex-wrap:wrap; gap:14px; }
    .aip-avis { font-size:12.5px; color:#475569; background:#f8fafc; border-radius:10px; padding:7px 12px; margin-bottom:8px; display:none; }
    @media (max-width: 992px) { .aip { grid-template-columns:1fr; height:auto; } .aip-experts { display:flex; overflow-x:auto; gap:8px; padding:10px; } .aip-experts h2, .aip-modele, .aip-expert .desc { display:none; } .aip-expert { min-width:200px; margin:0; } .aip-chat { height:75vh; } }
</style>

@php $initiales = mb_strtoupper(mb_substr(auth()->user()->name ?? 'M', 0, 1) . mb_substr(auth()->user()->last_name ?? '', 0, 1)); @endphp

<div class="aip" id="aip">
    <aside class="aip-experts">
        <h2>Nos experts IA</h2>
        @foreach($experts as $cle => $e)
            <button class="aip-expert" data-agent="{{ $cle }}" style="--couleur:{{ $e['couleur'] }};--fond:{{ $e['fond'] }}">
                <span class="ic"><i class="fas {{ $e['icone'] }}"></i></span>
                <span style="min-width:0"><span class="nom d-block">{{ $e['nom'] }}</span><span class="desc d-block">{{ $e['desc'] }}</span></span>
                <span class="compte" data-compte="{{ $cle }}" @if(empty($compteurs[$cle])) style="display:none" @endif>{{ $compteurs[$cle] ?? 0 }}</span>
            </button>
        @endforeach
        @if($modele)
            <div class="aip-modele"><i class="fas fa-microchip"></i><span>Modèle : <strong>{{ $modele }}</strong></span></div>
        @else
            <div class="aip-modele off"><i class="fas fa-plug-circle-xmark"></i><span>Aucune IA n'est configurée pour ce dossier.</span></div>
        @endif
    </aside>

    <section class="aip-chat" id="aipChat">
        <div class="aip-tete">
            <div class="ic"><i class="fas" id="aipIcone"></i></div>
            <div><div class="nom" id="aipNom"></div><div class="desc" id="aipDesc"></div></div>
            <div class="actions"><button id="aipVider" title="Effacer la conversation de cet expert"><i class="fas fa-broom me-1"></i>Effacer</button></div>
        </div>
        <div class="aip-fil" id="aipFil"></div>
        <div class="aip-compo">
            <div class="aip-avis" id="aipAvis"></div>
            <div class="aip-pj" id="aipPj"></div>
            <div class="aip-cadre">
                <textarea id="aipSaisie" rows="1" maxlength="8000"></textarea>
                <input type="file" id="aipFichiers" multiple accept=".xlsx,.xls,.csv,.pdf,.jpg,.jpeg,.png" hidden>
                <button class="aip-bt" id="aipJoindre" title="Joindre une facture ou un fichier"><i class="fas fa-paperclip"></i></button>
                <button class="aip-bt iac-micro" id="aipMicro" title="Dicter"><i class="fas fa-microphone"></i></button>
                <button class="aip-bt envoyer" id="aipEnvoyer" title="Envoyer (Entrée)"><i class="fas fa-paper-plane"></i></button>
            </div>
            <div class="aip-aide"><span>Entrée : envoyer · Maj+Entrée : nouvelle ligne</span><span>Chaque expert garde sa propre conversation</span><span>Les écritures proposées ne sont enregistrées qu'après votre validation</span></div>
        </div>
    </section>
</div>

@include('ia.partials.chat_commun')
<script>
(function () {
    const EXPERTS = @json($experts);
    const URL_CONVERSATION = '{{ route('ia.conversation') }}';
    const URL_VIDER = '{{ url('/ia/conversations') }}';
    const INITIALES = @json($initiales);
    const cache = {};      // conversations déjà chargées, par expert
    const ids = {};        // identifiant de conversation, par expert
    let agent = null, occupe = false, fichiers = [];

    const aip = document.getElementById('aip');
    const fil = document.getElementById('aipFil');
    const saisie = document.getElementById('aipSaisie');
    const btnEnvoyer = document.getElementById('aipEnvoyer');
    const avis = document.getElementById('aipAvis');

    const opts = () => ({ initiales: INITIALES, couleur: EXPERTS[agent].couleur, icone: EXPERTS[agent].icone });

    function accueil() {
        const e = EXPERTS[agent];
        const d = document.createElement('div');
        d.className = 'aip-accueil';
        d.innerHTML = `<div class="ic"><i class="fas ${e.icone}"></i></div><h3>${IaChat.esc(e.nom)}</h3><p>${IaChat.esc(e.desc)} — posez votre question ou décrivez une opération.</p>
            <div class="aip-sugg">${e.suggestions.map(s => `<button><i class="fas fa-arrow-right"></i>${IaChat.esc(s)}</button>`).join('')}</div>`;
        d.querySelectorAll('button').forEach(b => b.addEventListener('click', () => envoyer(b.innerText.trim())));
        return d;
    }

    function rendre() {
        fil.innerHTML = '';
        const messages = cache[agent] || [];
        if (!messages.length) fil.appendChild(accueil());
        messages.forEach(m => fil.appendChild(IaChat.message(m, opts())));
        fil.scrollTop = fil.scrollHeight;
    }

    async function choisir(cle) {
        if (!EXPERTS[cle]) cle = 'superviseur';
        agent = cle;
        const e = EXPERTS[cle];
        aip.style.setProperty('--couleur', e.couleur);
        aip.style.setProperty('--fond', e.fond);
        document.querySelectorAll('.aip-expert').forEach(b => b.classList.toggle('actif', b.dataset.agent === cle));
        document.getElementById('aipIcone').className = 'fas ' + e.icone;
        document.getElementById('aipNom').textContent = e.nom;
        document.getElementById('aipDesc').textContent = e.desc;
        saisie.placeholder = `Votre question pour ${e.nom}…`;
        const u = new URL(location.href); u.searchParams.set('expert', cle); history.replaceState(null, '', u);

        if (!(cle in cache)) {
            fil.innerHTML = '';
            fil.appendChild(IaChat.enAttente(opts()));
            const url = new URL(URL_CONVERSATION); url.searchParams.set('espace', 'assistant'); url.searchParams.set('agent', cle);
            try {
                const data = await (await fetch(url, { headers: { 'Accept': 'application/json' } })).json();
                cache[cle] = data.messages || [];
                ids[cle] = data.conversation?.id || null;
            } catch (e) { cache[cle] = []; }
        }
        if (agent === cle) rendre();
        saisie.focus();
    }

    function compteur(cle) {
        const el = document.querySelector(`[data-compte="${cle}"]`);
        const n = (cache[cle] || []).filter(m => m.role !== 'erreur').length;
        el.textContent = n; el.style.display = n ? '' : 'none';
    }

    function montrerAvis(t) { avis.textContent = t; avis.style.display = 'block'; setTimeout(() => avis.style.display = 'none', 6000); }

    async function envoyer(texteForce) {
        const texte = (texteForce ?? saisie.value).trim();
        if ((!texte && !fichiers.length) || occupe) return;
        const cle = agent;
        dictee.arreter();
        occupe = true; btnEnvoyer.disabled = true;
        const msgUser = { role: 'user', contenu: texte, fichiers: fichiers.map(f => f.name) };
        cache[cle] = (cache[cle] || []).concat([msgUser]);
        rendre();
        const attente = IaChat.enAttente(opts()); fil.appendChild(attente); fil.scrollTop = fil.scrollHeight;

        const fd = new FormData();
        fd.append('espace', 'assistant'); fd.append('agent', cle); fd.append('message', texte);
        fichiers.forEach(f => fd.append('fichiers[]', f));
        saisie.value = ''; ajuster(); fichiers = []; rendrePj();

        const data = await IaChat.envoyer(fd);
        cache[cle].push(data.success ? data.message : { role: 'erreur', contenu: data.error || 'La demande a échoué.', type: data.error_type });
        if (data.success) ids[cle] = data.conversation_id;
        compteur(cle);
        occupe = false; btnEnvoyer.disabled = false;
        if (agent === cle) rendre(); else attente.remove();
        saisie.focus();
    }

    document.getElementById('aipVider').addEventListener('click', async () => {
        const cle = agent;
        if (!ids[cle] || !confirm(`Effacer toute la conversation avec ${EXPERTS[cle].nom} ?`)) return;
        await fetch(`${URL_VIDER}/${ids[cle]}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' } });
        cache[cle] = []; ids[cle] = null; compteur(cle); rendre();
    });

    const inputFichiers = document.getElementById('aipFichiers');
    document.getElementById('aipJoindre').addEventListener('click', () => inputFichiers.click());
    inputFichiers.addEventListener('change', () => {
        for (const f of inputFichiers.files) {
            if (fichiers.length >= 10) { montrerAvis('10 fichiers au maximum par message.'); break; }
            if (f.size > 20 * 1024 * 1024) { montrerAvis(`« ${f.name} » dépasse 20 Mo.`); continue; }
            fichiers.push(f);
        }
        inputFichiers.value = ''; rendrePj();
    });
    function rendrePj() {
        const z = document.getElementById('aipPj');
        z.innerHTML = fichiers.map((f, i) => `<span><i class="fas fa-file"></i>${IaChat.esc(f.name)}<button data-i="${i}"><i class="fas fa-xmark"></i></button></span>`).join('');
        z.querySelectorAll('[data-i]').forEach(b => b.addEventListener('click', () => { fichiers.splice(+b.dataset.i, 1); rendrePj(); }));
    }

    const ajuster = IaChat.brancherSaisie(saisie, () => envoyer());
    const dictee = IaChat.brancherDictee(document.getElementById('aipMicro'), saisie, ajuster, montrerAvis);
    btnEnvoyer.addEventListener('click', () => envoyer());
    document.querySelectorAll('.aip-expert').forEach(b => b.addEventListener('click', () => choisir(b.dataset.agent)));

    choisir(new URL(location.href).searchParams.get('expert') || 'superviseur');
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
