{{--
    Animation saisonnière (inclus une seule fois depuis components/head).

    Tout tient dans ce fichier : pour la retirer, supprimer ce fichier et la
    ligne @include('components.noel') de components/head.blade.php.

    Activation : selon la date du serveur, fuseau Africa/Abidjan. Un thème est
    actif si le mois courant figure dans « mois » et si « actif » vaut true.
    Hors de ces mois, rien n'est rendu (aucune balise, aucun script).

    Ajouter un thème : copier une entrée de $themes (ex. « bonne_annee » pour
    janvier, prévue ci-dessous et désactivée) et passer « actif » à true.

    Jamais dans les PDF (les vues PDF n'incluent pas components/head) ni à
    l'impression ; rien pour un visiteur non connecté ; désactivable pour la
    session par l'utilisateur (bouton ×) ; mouvement coupé si le système
    demande de réduire les animations.
--}}
@php
    $themes = [
        'noel' => [
            'actif' => true,
            'mois' => [12],
            'message' => "Joyeuses fêtes de fin d'année",
            'signature' => "l'équipe DC-KNOWING",
            'couleurs' => ['#dc2626', '#ffffff', '#f59e0b'],
            'flocons' => true,
        ],
        // Exemple prêt à l'emploi pour janvier : passer « actif » à true.
        'bonne_annee' => [
            'actif' => false,
            'mois' => [1],
            'message' => 'Bonne année',
            'signature' => "l'équipe DC-KNOWING",
            'couleurs' => ['#1e40af', '#ffffff', '#f59e0b'],
            'flocons' => false,
        ],
    ];

    $moisCourant = (int) now('Africa/Abidjan')->month;
    $saisonCle = null;
    foreach ($themes as $cle => $t) {
        if ($t['actif'] && in_array($moisCourant, $t['mois'], true)) {
            $saisonCle = $cle;
            break;
        }
    }
    $saison = $saisonCle ? $themes[$saisonCle] : null;
@endphp
@if ($saison && auth()->check())
@php [$c1, $c2, $c3] = $saison['couleurs']; @endphp
<style id="saison-styles">
    /* Thème saisonnier « {{ $saisonCle }} » : tout est sous html.saison-on,
       retiré d'un coup quand l'utilisateur ferme le bandeau. */
    #saison-ciel { position: fixed; inset: 0; width: 100vw; height: 100vh; pointer-events: none; z-index: 1990; }
    #saison-bandeau {
        position: fixed; left: 50%; bottom: 14px; transform: translateX(-50%); z-index: 1991;
        display: flex; align-items: center; gap: 10px; padding: 7px 8px 7px 14px; border-radius: 999px;
        background: #fff; border: 2px solid {{ $c1 }}; box-shadow: 0 10px 28px -12px rgba(220, 38, 38, .55);
        font: 600 12.5px/1.2 Inter, 'Public Sans', sans-serif; color: #7f1d1d; max-width: calc(100vw - 32px);
        animation: saison-entree .6s ease-out both;
    }
    #saison-bandeau .saison-etoile { width: 20px; height: 20px; flex: 0 0 20px; color: {{ $c3 }}; }
    #saison-bandeau strong { color: {{ $c1 }}; font-weight: 800; }
    #saison-bandeau em { font-style: normal; }
    #saison-bandeau span { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    #saison-bandeau button {
        width: 24px; height: 24px; flex: 0 0 24px; border-radius: 50%; border: 0; padding: 0; cursor: pointer;
        background: {{ $c1 }}; color: {{ $c2 }}; font-size: 15px; line-height: 24px; text-align: center;
    }
    #saison-bandeau button:hover, #saison-bandeau button:focus-visible { background: #991b1b; outline: none; }
    @keyframes saison-entree { from { opacity: 0; transform: translate(-50%, 20px); } to { opacity: 1; transform: translate(-50%, 0); } }

    /* Paillettes au pied des boutons principaux (arrière-plan ajouté, pas de
       pseudo-élément : aucun risque de casser les boutons existants). */
    html.saison-on .btn-primary:not(.dropdown-toggle),
    html.saison-on .btn-save-premium,
    html.saison-on .ec-btn.pri {
        background-image:
            radial-gradient(circle at 12% 92%, rgba(255,255,255,.95) 0 1.2px, transparent 1.8px),
            radial-gradient(circle at 34% 86%, {{ $c3 }} 0 1.1px, transparent 1.7px),
            radial-gradient(circle at 58% 94%, rgba(255,255,255,.9) 0 1px, transparent 1.6px),
            radial-gradient(circle at 81% 88%, {{ $c3 }} 0 1.2px, transparent 1.8px),
            radial-gradient(circle at 93% 95%, rgba(255,255,255,.85) 0 .9px, transparent 1.5px) !important;
        background-repeat: no-repeat !important;
        transition: background-color .2s, color .2s, box-shadow .2s, border-color .2s;
    }
    html.saison-on .btn-primary:not(.dropdown-toggle):hover,
    html.saison-on .btn-save-premium:hover,
    html.saison-on .ec-btn.pri:hover {
        background-color: {{ $c1 }} !important; border-color: {{ $c1 }} !important; color: {{ $c2 }} !important;
        animation: saison-scintille 1.2s ease-in-out infinite;
    }
    html.saison-on .btn-primary:not(.dropdown-toggle):active,
    html.saison-on .btn-save-premium:active,
    html.saison-on .ec-btn.pri:active {
        background-color: {{ $c2 }} !important; color: {{ $c1 }} !important; border: 1px solid {{ $c1 }} !important;
        box-shadow: 0 0 0 3px rgba(220, 38, 38, .2) !important;
    }
    @keyframes saison-scintille { 0%, 100% { background-position: 0 0; } 50% { background-position: 0 -2px; } }

    @media (prefers-reduced-motion: reduce) {
        #saison-ciel { display: none !important; }
        #saison-bandeau { animation: none; }
        html.saison-on .btn-primary:hover, html.saison-on .btn-save-premium:hover, html.saison-on .ec-btn.pri:hover { animation: none !important; }
    }
    @media print { #saison-ciel, #saison-bandeau { display: none !important; } }
</style>
<script id="saison-script">
(function () {
    var CLE = 'saison-fermee-{{ $saisonCle }}';
    try { if (sessionStorage.getItem(CLE) === '1') return; } catch (e) {}
    document.documentElement.classList.add('saison-on');

    function demarrer() {
        if (document.getElementById('saison-bandeau')) return;

        var bandeau = document.createElement('div');
        bandeau.id = 'saison-bandeau';
        bandeau.setAttribute('role', 'note');
        bandeau.innerHTML =
            '<svg class="saison-etoile" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2l2.6 6.9L22 9.3l-5.8 4.6L18.2 21 12 17l-6.2 4 2-7.1L2 9.3l7.4-.4z"/></svg>' +
            '<span><strong></strong> — <em></em></span>' +
            '<button type="button" aria-label="Masquer l\'animation pour cette session" title="Masquer pour cette session">&times;</button>';
        bandeau.querySelector('strong').textContent = @json($saison['message']);
        bandeau.querySelector('em').textContent = @json($saison['signature']);
        document.body.appendChild(bandeau);

        var ciel = null, raf = null;
        bandeau.querySelector('button').addEventListener('click', function () {
            try { sessionStorage.setItem(CLE, '1'); } catch (e) {}
            document.documentElement.classList.remove('saison-on');
            bandeau.remove();
            if (raf) cancelAnimationFrame(raf);
            if (ciel) ciel.remove();
        });

        @if ($saison['flocons'])
        // Neige et paillettes : un seul canvas, ~45 particules, en pause quand l'onglet est caché.
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        ciel = document.createElement('canvas');
        ciel.id = 'saison-ciel';
        ciel.setAttribute('aria-hidden', 'true');
        document.body.appendChild(ciel);
        var ctx = ciel.getContext('2d');
        if (!ctx) return;
        var couleurs = ['#cbd5e1', '#e2e8f0', '#ffffff', '{{ $c1 }}', '{{ $c3 }}'];
        var w = 0, h = 0, dpr = Math.min(window.devicePixelRatio || 1, 2), parts = [];
        function taille() {
            w = window.innerWidth; h = window.innerHeight;
            ciel.width = w * dpr; ciel.height = h * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        }
        function particule(haut) {
            var paillette = Math.random() < 0.3;
            return {
                x: Math.random() * w, y: haut ? -10 : Math.random() * h,
                r: paillette ? 1 + Math.random() * 1.2 : 1.6 + Math.random() * 2.2,
                vy: 0.25 + Math.random() * 0.6, vx: -0.2 + Math.random() * 0.4,
                a: Math.random() * 6.28, c: paillette ? couleurs[3 + (Math.random() < 0.5 ? 0 : 1)] : couleurs[Math.floor(Math.random() * 3)],
                p: paillette,
            };
        }
        taille();
        for (var i = 0; i < 45; i++) parts.push(particule(false));
        window.addEventListener('resize', taille);
        function dessiner() {
            ctx.clearRect(0, 0, w, h);
            for (var i = 0; i < parts.length; i++) {
                var q = parts[i];
                q.a += 0.02; q.y += q.vy; q.x += q.vx + Math.sin(q.a) * 0.3;
                if (q.y > h + 10 || q.x < -10 || q.x > w + 10) { parts[i] = particule(true); continue; }
                ctx.globalAlpha = q.p ? 0.55 + Math.abs(Math.sin(q.a * 3)) * 0.45 : 0.8;
                ctx.fillStyle = q.c;
                ctx.beginPath();
                ctx.arc(q.x, q.y, q.r, 0, 6.283);
                ctx.fill();
                if (!q.p) { ctx.strokeStyle = 'rgba(148,163,184,.55)'; ctx.lineWidth = 0.6; ctx.stroke(); }
            }
            raf = requestAnimationFrame(dessiner);
        }
        document.addEventListener('visibilitychange', function () {
            if (document.hidden) { if (raf) cancelAnimationFrame(raf); raf = null; }
            else if (!raf && document.getElementById('saison-ciel')) raf = requestAnimationFrame(dessiner);
        });
        raf = requestAnimationFrame(dessiner);
        @endif
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', demarrer);
    else demarrer();
})();
</script>
@endif
