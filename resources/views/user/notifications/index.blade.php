<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">

@include('components.head')

<style>
    body, .layout-page { background: #f4f7fb !important; }
    .content-wrapper { padding: 1rem 1.5rem 1.5rem !important; }
    .msg { --bleu:#1e40af; --bord:#e5eaf2; --gris:#64748b; display:grid; grid-template-columns: 340px minmax(0,1fr); height: calc(100vh - 150px); min-height: 520px;
           background:#fff; border:1px solid var(--bord); border-radius:18px; overflow:hidden; box-shadow:0 10px 30px -18px rgba(15,23,42,.35); }
    @media (max-width: 900px) { .msg { grid-template-columns: minmax(0,1fr); } .msg.conv-ouverte .msg-gauche { display:none; } .msg:not(.conv-ouverte) .msg-droite { display:none; } }

    .msg-gauche { border-right:1px solid var(--bord); display:flex; flex-direction:column; min-height:0; background:#fbfcfe; }
    .msg-tete { padding:16px 16px 10px; }
    .msg-tete h2 { font-size:18px !important; font-weight:800 !important; margin:0 !important; color:#0f172a; }
    .msg-tete small { color:var(--gris); font-size:12px; }
    .msg-onglets { display:flex; gap:4px; background:#eef2f7; border-radius:10px; padding:3px; margin:10px 0; }
    .msg-onglets button { flex:1; border:0; background:transparent; padding:7px 8px; border-radius:8px; font-size:12.5px; font-weight:700; color:#475569; }
    .msg-onglets button.on { background:#fff; color:var(--bleu); box-shadow:0 1px 3px rgba(15,23,42,.12); }
    .msg-onglets .pastille { background:#ef4444; color:#fff; border-radius:10px; padding:0 6px; font-size:10.5px; margin-left:4px; }
    .msg-recherche { width:100%; border:1px solid var(--bord); border-radius:10px; padding:8px 12px; font-size:13px; background:#fff; }
    .msg-liste { overflow-y:auto; flex:1; min-height:0; }
    .msg-contact { display:grid; grid-template-columns:44px minmax(0,1fr) auto; gap:10px; align-items:center; padding:11px 16px; cursor:pointer; border-bottom:1px solid #f1f5f9; }
    .msg-contact:hover { background:#f1f5f9; }
    .msg-contact.actif { background:#e8effc; }
    .msg-avatar { width:44px; height:44px; border-radius:50%; display:grid; place-items:center; font-weight:800; font-size:14px; color:#fff; background:linear-gradient(135deg,#3b82f6,#1e3a8a); }
    .msg-nom { font-weight:700; font-size:13.5px; color:#0f172a; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .msg-apercu { font-size:12.5px; color:var(--gris); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .msg-apercu.gras { color:#0f172a; font-weight:600; }
    .msg-meta { text-align:right; display:flex; flex-direction:column; align-items:flex-end; gap:4px; }
    .msg-meta small { font-size:11px; color:#94a3b8; white-space:nowrap; }
    .msg-badge { background:#16a34a; color:#fff; font-size:11px; font-weight:800; border-radius:10px; min-width:20px; padding:1px 6px; text-align:center; }

    .msg-droite { display:flex; flex-direction:column; min-height:0; min-width:0; }
    .msg-fil-tete { display:flex; align-items:center; gap:12px; padding:12px 18px; border-bottom:1px solid var(--bord); background:#fff; }
    .msg-fil-tete .msg-avatar { width:38px; height:38px; font-size:13px; }
    .msg-fil-tete strong { display:block; font-size:14.5px; color:#0f172a; }
    .msg-fil-tete small { color:var(--gris); font-size:12px; }
    .msg-retour { display:none; border:0; background:transparent; font-size:20px; color:#475569; }
    @media (max-width: 900px) { .msg-retour { display:block; } }
    .msg-fil { flex:1; min-height:0; overflow-y:auto; padding:18px 6%; background:#eef2f7 url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40'%3E%3Ccircle cx='2' cy='2' r='1' fill='%23dbe3ee'/%3E%3C/svg%3E"); display:flex; flex-direction:column; gap:3px; }
    .msg-jour { align-self:center; background:#fff; color:#475569; font-size:11.5px; font-weight:700; padding:4px 12px; border-radius:8px; margin:10px 0 6px; box-shadow:0 1px 1px rgba(0,0,0,.06); }
    .msg-bulle { max-width:68%; padding:7px 10px 5px; border-radius:12px; font-size:13.5px; line-height:1.4; box-shadow:0 1px 1px rgba(15,23,42,.08); white-space:pre-wrap; word-wrap:break-word; position:relative; }
    .msg-bulle.recu { align-self:flex-start; background:#fff; color:#0f172a; border-top-left-radius:4px; }
    .msg-bulle.envoye { align-self:flex-end; background:#1e40af; color:#fff; border-top-right-radius:4px; }
    .msg-bulle .h { display:block; text-align:right; font-size:10.5px; opacity:.7; margin-top:2px; }
    .msg-bulle.envoi { opacity:.6; }
    .msg-saisie { display:flex; gap:10px; align-items:flex-end; padding:12px 16px; border-top:1px solid var(--bord); background:#fff; }
    .msg-saisie textarea { flex:1; resize:none; border:1px solid var(--bord); border-radius:22px; padding:10px 16px; font-size:13.5px; max-height:140px; outline:none; background:#f8fafc; }
    .msg-saisie textarea:focus { border-color:#93c5fd; background:#fff; }
    .msg-saisie button { width:44px; height:44px; border-radius:50%; border:0; background:#1e40af; color:#fff; font-size:18px; display:grid; place-items:center; flex:0 0 44px; }
    .msg-saisie button:disabled { background:#94a3b8; }
    .msg-vide { margin:auto; text-align:center; color:var(--gris); padding:30px; }
    .msg-vide i { font-size:46px; color:#bfdbfe; }
    .msg-vide h3 { font-size:17px !important; font-weight:800 !important; color:#0f172a; margin:10px 0 4px !important; }

    .notif { display:grid; grid-template-columns:34px minmax(0,1fr); gap:10px; padding:12px 16px; border-bottom:1px solid #f1f5f9; cursor:pointer; }
    .notif.non-lue { background:#eff6ff; }
    .notif .ico { width:34px; height:34px; border-radius:10px; display:grid; place-items:center; font-size:14px; }
    .notif .ico.info { background:#dbeafe; color:#1d4ed8; } .notif .ico.success { background:#dcfce7; color:#15803d; }
    .notif .ico.warning { background:#fef3c7; color:#b45309; } .notif .ico.error { background:#fee2e2; color:#b91c1c; } .notif .ico.chat { background:#e0e7ff; color:#4338ca; }
    .notif strong { font-size:13px; color:#0f172a; display:block; }
    .notif p { font-size:12.5px; color:#475569; margin:2px 0; }
    .notif small { font-size:11px; color:#94a3b8; }
</style>

<body>
<div class="layout-wrapper layout-content-navbar">
    <div class="layout-container">
        @include('components.sidebar')
        <div class="layout-page">
            @include('components.header', ['page_title' => 'Messages et <span class="text-gradient" style="background:linear-gradient(135deg,#1e40af,#1e3a8a);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">notifications</span>'])

            <div class="content-wrapper">
                <div class="msg" id="msg">
                    <div class="msg-gauche">
                        <div class="msg-tete">
                            <h2>{{ $entreprise->company_name ?? 'Entreprise' }}</h2>
                            <small>Seules les personnes de cette entreprise apparaissent ici.</small>
                            <div class="msg-onglets">
                                <button type="button" class="on" data-onglet="discussions">Discussions</button>
                                <button type="button" data-onglet="notifications">Notifications <span class="pastille" id="pNotifs" style="{{ $notifications->where('is_read', false)->count() ? '' : 'display:none' }}">{{ $notifications->where('is_read', false)->count() }}</span></button>
                            </div>
                            <input type="search" class="msg-recherche" id="recherche" placeholder="Rechercher une personne">
                        </div>

                        <div class="msg-liste" id="listeDiscussions">
                            @forelse($contacts as $c)
                                <div class="msg-contact" data-id="{{ $c['id'] }}" data-nom="{{ $c['nom'] }}" data-role="{{ $c['role'] }}" data-initiales="{{ $c['initiales'] }}">
                                    <div class="msg-avatar">{{ $c['initiales'] }}</div>
                                    <div style="min-width:0">
                                        <div class="msg-nom">{{ $c['nom'] }}</div>
                                        <div class="msg-apercu {{ $c['non_lus'] ? 'gras' : '' }}">{{ $c['dernier'] ?? $c['role'] }}</div>
                                    </div>
                                    <div class="msg-meta">
                                        <small>{{ $c['quand'] ? ($c['quand']->isToday() ? $c['quand']->format('H:i') : $c['quand']->format('d/m')) : '' }}</small>
                                        <span class="msg-badge" style="{{ $c['non_lus'] ? '' : 'display:none' }}">{{ $c['non_lus'] }}</span>
                                    </div>
                                </div>
                            @empty
                                <div class="msg-vide"><p>Personne d'autre n'est rattaché à cette entreprise pour l'instant.</p></div>
                            @endforelse
                        </div>

                        <div class="msg-liste" id="listeNotifications" style="display:none">
                            @if($notifications->where('is_read', false)->count())
                                <div style="padding:8px 16px; text-align:right;"><button type="button" class="btn btn-sm btn-link p-0" id="toutLire">Tout marquer comme lu</button></div>
                            @endif
                            @forelse($notifications as $n)
                                @php $ico = ['info' => 'fa-circle-info', 'success' => 'fa-circle-check', 'warning' => 'fa-triangle-exclamation', 'error' => 'fa-circle-xmark', 'chat' => 'fa-comment'][$n->type] ?? 'fa-bell'; @endphp
                                <div class="notif {{ $n->is_read ? '' : 'non-lue' }}" data-id="{{ $n->id }}">
                                    <div class="ico {{ $n->type }}"><i class="fas {{ $ico }}"></i></div>
                                    <div>
                                        <strong>{{ $n->title }}</strong>
                                        <p>{{ $n->message }}</p>
                                        <small>{{ $n->sender && $n->sender_id != auth()->id() ? $n->sender->name . ' · ' : '' }}{{ $n->created_at?->diffForHumans() }}</small>
                                    </div>
                                </div>
                            @empty
                                <div class="msg-vide"><p>Aucune notification.</p></div>
                            @endforelse
                        </div>
                    </div>

                    <div class="msg-droite">
                        <div class="msg-vide" id="filVide">
                            <i class="fas fa-comments"></i>
                            <h3>Messagerie de l'entreprise</h3>
                            <p>Choisissez une personne à gauche pour discuter.<br>Les messages arrivent sans recharger la page.</p>
                        </div>
                        <div id="filZone" style="display:none; flex-direction:column; min-height:0; flex:1;">
                            <div class="msg-fil-tete">
                                <button type="button" class="msg-retour" id="retour"><i class="fas fa-arrow-left"></i></button>
                                <div class="msg-avatar" id="filAvatar"></div>
                                <div><strong id="filNom"></strong><small id="filRole"></small></div>
                            </div>
                            <div class="msg-fil" id="fil"></div>
                            <form class="msg-saisie" id="saisie" autocomplete="off">
                                <textarea id="texte" rows="1" placeholder="Écrire un message…  (Entrée pour envoyer, Maj+Entrée pour aller à la ligne)"></textarea>
                                <button type="submit" id="envoyer" title="Envoyer"><i class="fas fa-paper-plane"></i></button>
                            </form>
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
    var csrf = '{{ csrf_token() }}';
    var urls = {
        conv: '{{ url('/notifications/conversation') }}/',
        envoyer: '{{ route('notifications.envoyer') }}',
        poll: '{{ route('notifications.poll') }}',
        lire: '{{ url('/notifications') }}/',
        toutLire: '{{ route('notifications.tout_lire') }}'
    };
    var moiId = {{ (int) auth()->id() }};
    var ouvert = null, dernierId = 0, dernierJour = null, vus = {};
    var $ = function (id) { return document.getElementById(id); };
    var fil = $('fil');

    function jourLib(j) {
        var d = new Date(j + 'T00:00:00'), auj = new Date(); auj.setHours(0,0,0,0);
        var diff = Math.round((auj - d) / 864e5);
        if (diff === 0) return "Aujourd'hui";
        if (diff === 1) return 'Hier';
        return d.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' });
    }
    function bulle(m, enAttente) {
        if (m.id && vus[m.id]) return;
        if (m.id) vus[m.id] = true;
        if (m.jour && m.jour !== dernierJour) {
            var j = document.createElement('div'); j.className = 'msg-jour'; j.textContent = jourLib(m.jour); fil.appendChild(j); dernierJour = m.jour;
        }
        var b = document.createElement('div');
        b.className = 'msg-bulle ' + (m.moi ? 'envoye' : 'recu') + (enAttente ? ' envoi' : '');
        b.textContent = m.texte;
        var h = document.createElement('span'); h.className = 'h'; h.textContent = (m.heure || '') + (m.moi ? (enAttente ? ' · envoi…' : ' ✓') : '');
        b.appendChild(h);
        fil.appendChild(b);
        return b;
    }
    function enBas() { fil.scrollTop = fil.scrollHeight; }
    function json(url, opts) {
        opts = opts || {};
        opts.headers = Object.assign({ 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' }, opts.headers || {});
        return fetch(url, opts).then(function (r) { if (!r.ok) throw r; return r.json(); });
    }

    function ouvrir(el) {
        document.querySelectorAll('.msg-contact').forEach(function (c) { c.classList.toggle('actif', c === el); });
        ouvert = parseInt(el.dataset.id, 10);
        $('filVide').style.display = 'none';
        $('filZone').style.display = 'flex';
        $('msg').classList.add('conv-ouverte');
        $('filNom').textContent = el.dataset.nom;
        $('filRole').textContent = el.dataset.role;
        $('filAvatar').textContent = el.dataset.initiales;
        fil.innerHTML = ''; vus = {}; dernierJour = null;
        json(urls.conv + ouvert).then(function (d) {
            d.messages.forEach(function (m) { bulle(m); dernierId = Math.max(dernierId, m.id); });
            enBas();
            var badge = el.querySelector('.msg-badge'); badge.style.display = 'none'; badge.textContent = '0';
            el.querySelector('.msg-apercu').classList.remove('gras');
            majCloche();
        });
        $('texte').focus();
        try { history.replaceState(null, '', '?avec=' + ouvert); } catch (e) {}
    }

    document.querySelectorAll('.msg-contact').forEach(function (c) { c.addEventListener('click', function () { ouvrir(c); }); });
    $('retour').addEventListener('click', function () { $('msg').classList.remove('conv-ouverte'); ouvert = null; });

    function majApercu(contactId, texte, moi, heure, incrementer) {
        var el = document.querySelector('.msg-contact[data-id="' + contactId + '"]');
        if (!el) return;
        el.querySelector('.msg-apercu').textContent = (moi ? 'Vous : ' : '') + texte.slice(0, 60);
        el.querySelector('.msg-meta small').textContent = heure;
        if (incrementer) {
            var b = el.querySelector('.msg-badge');
            b.textContent = (parseInt(b.textContent, 10) || 0) + 1; b.style.display = '';
            el.querySelector('.msg-apercu').classList.add('gras');
        }
        el.parentNode.prepend(el);
    }

    var texte = $('texte');
    texte.addEventListener('input', function () { texte.style.height = 'auto'; texte.style.height = Math.min(140, texte.scrollHeight) + 'px'; });
    texte.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); $('saisie').requestSubmit(); }
    });
    $('saisie').addEventListener('submit', function (e) {
        e.preventDefault();
        var t = texte.value.trim();
        if (!t || !ouvert) return;
        texte.value = ''; texte.style.height = 'auto';
        var now = new Date();
        var provisoire = bulle({ moi: true, texte: t, heure: now.toTimeString().slice(0, 5) }, true);
        enBas();
        var fd = new FormData(); fd.append('receiver_id', ouvert); fd.append('message', t);
        json(urls.envoyer, { method: 'POST', body: fd }).then(function (d) {
            vus[d.message.id] = true; dernierId = Math.max(dernierId, d.message.id);
            provisoire.classList.remove('envoi');
            provisoire.querySelector('.h').textContent = d.message.heure + ' ✓';
            majApercu(ouvert, t, true, d.message.heure, false);
        }).catch(function () {
            provisoire.querySelector('.h').textContent = 'Échec de l\'envoi';
            provisoire.style.background = '#b91c1c';
        });
    });

    // Réception : interrogation toutes les 3 s (6 s quand l'onglet est caché).
    function majCloche(total) {
        var badge = document.getElementById('unreadNotificationsCount');
        if (!badge || total === undefined) return;
        badge.innerText = total > 99 ? '99+' : total; badge.style.display = total > 0 ? 'block' : 'none';
    }
    function poll() {
        json(urls.poll + '?apres=' + dernierId).then(function (d) {
            var aLire = false;
            d.messages.forEach(function (m) {
                dernierId = Math.max(dernierId, m.id);
                var contact = m.moi ? m.a : m.de;
                if (ouvert === contact) { if (!vus[m.id]) { bulle(m); enBas(); if (!m.moi) aLire = true; } }
                if (!vus['a' + m.id]) { vus['a' + m.id] = true; majApercu(contact, m.texte, m.moi, m.heure, !m.moi && ouvert !== contact); }
            });
            if (aLire) json(urls.conv + ouvert + '?apres=' + dernierId);
            var p = $('pNotifs'); p.textContent = d.notifications_non_lues; p.style.display = d.notifications_non_lues ? '' : 'none';
            majCloche(d.total);
        }).catch(function () {}).finally(function () { setTimeout(poll, document.hidden ? 6000 : 3000); });
    }
    // Point de départ : le dernier message connu (les anciens ne sont pas recomptés).
    json(urls.poll + '?apres=0').then(function (d) {
        d.messages.forEach(function (m) { dernierId = Math.max(dernierId, m.id); vus['a' + m.id] = true; });
    }).finally(function () { setTimeout(poll, 3000); });

    // Onglets, recherche, notifications.
    document.querySelectorAll('.msg-onglets button').forEach(function (b) {
        b.addEventListener('click', function () {
            document.querySelectorAll('.msg-onglets button').forEach(function (x) { x.classList.toggle('on', x === b); });
            $('listeDiscussions').style.display = b.dataset.onglet === 'discussions' ? '' : 'none';
            $('listeNotifications').style.display = b.dataset.onglet === 'notifications' ? '' : 'none';
            $('recherche').style.display = b.dataset.onglet === 'discussions' ? '' : 'none';
        });
    });
    $('recherche').addEventListener('input', function () {
        var q = this.value.toLowerCase();
        document.querySelectorAll('.msg-contact').forEach(function (c) { c.style.display = c.dataset.nom.toLowerCase().indexOf(q) >= 0 ? '' : 'none'; });
    });
    document.querySelectorAll('.notif.non-lue').forEach(function (n) {
        n.addEventListener('click', function () { json(urls.lire + n.dataset.id + '/read', { method: 'POST' }).then(function () { n.classList.remove('non-lue'); }); });
    });
    var tl = $('toutLire');
    if (tl) tl.addEventListener('click', function () {
        json(urls.toutLire, { method: 'POST' }).then(function () { document.querySelectorAll('.notif.non-lue').forEach(function (n) { n.classList.remove('non-lue'); }); tl.remove(); });
    });

    @if($ouvrir)
        var cible = document.querySelector('.msg-contact[data-id="{{ $ouvrir }}"]');
        if (cible) ouvrir(cible);
    @endif
})();
</script>
</body>
</html>
