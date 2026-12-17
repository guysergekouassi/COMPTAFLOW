{{--
    Connexion instable : une seule couche, chargée dans l'en-tête de toutes les pages.

    Coupures de courant, réseau mobile qui décroche : l'utilisateur voyait un
    écran figé, un enregistrement qui échouait sans rien dire, ou un message
    technique brut (« Failed to fetch », « CSRF token mismatch », page d'erreur
    en anglais). Cette couche :
      - signale la perte de connexion par un bandeau, et son retour ;
      - intercepte fetch, jQuery.ajax et axios : erreur réseau, session expirée
        (419), erreur serveur (5xx) → message clair en français, sans code ;
      - renouvelle le jeton de sécurité expiré et rejoue une fois l'appel ;
      - empêche le double envoi d'un formulaire et bloque l'envoi hors ligne ;
      - avant d'envoyer un formulaire ouvert depuis longtemps, rafraîchit son jeton.
--}}
<style>
    #cnxBandeau { position: fixed; left: 50%; top: 12px; transform: translate(-50%, -140%); z-index: 30000;
        display: flex; align-items: center; gap: 12px; max-width: calc(100vw - 32px);
        background: #7c2d12; color: #fff; border-radius: 12px; padding: 10px 14px 10px 16px;
        font: 600 13.5px/1.35 Inter, system-ui, sans-serif; box-shadow: 0 12px 30px -10px rgba(0,0,0,.45);
        transition: transform .25s ease; }
    #cnxBandeau.visible { transform: translate(-50%, 0); }
    #cnxBandeau.retablie { background: #166534; }
    #cnxBandeau i { font-size: 15px; }
    #cnxBandeau button { border: 0; border-radius: 8px; padding: 5px 11px; font: 700 12.5px Inter, system-ui, sans-serif;
        background: rgba(255,255,255,.18); color: #fff; cursor: pointer; white-space: nowrap; }
    #cnxBandeau button:hover { background: rgba(255,255,255,.3); }
    form[data-envoi-en-cours] [type=submit] { opacity: .65; cursor: progress; }
</style>
<script>
(function () {
    if (window.ConnexionInstable) return;

    var MSG = {
        reseau: "Connexion instable — vérifiez votre connexion. Votre action n'a pas pu être envoyée.",
        horsLigne: "Connexion instable — vérifiez votre connexion.",
        retablie: "Connexion rétablie.",
        session: "Votre session a expiré. Rechargez la page puis recommencez.",
        serveur: "Le serveur a rencontré un problème. Réessayez dans un instant ; si cela persiste, contactez le support.",
        indisponible: "Le service est momentanément indisponible (maintenance ou surcharge). Réessayez dans un instant.",
        formulaireHorsLigne: "Pas de connexion : le formulaire n'a pas été envoyé. Vos saisies sont conservées à l'écran ; réessayez dès le retour du réseau."
    };

    var ouverteLe = Date.now();
    var fetchOrigine = window.fetch ? window.fetch.bind(window) : null;
    var dernierToast = {};

    function jeton() {
        var m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.getAttribute('content') : '';
    }

    function poserJeton(t) {
        if (!t) return;
        var m = document.querySelector('meta[name="csrf-token"]');
        if (m) m.setAttribute('content', t);
        document.querySelectorAll('input[name="_token"]').forEach(function (i) { i.value = t; });
        if (window.jQuery && jQuery.ajaxSetup) jQuery.ajaxSetup({ headers: { 'X-CSRF-TOKEN': t } });
        if (window.axios && axios.defaults) axios.defaults.headers.common['X-CSRF-TOKEN'] = t;
    }

    // Nouveau jeton (la route répond même déconnecté, sans toucher à la session).
    var enCours = null;
    function renouvelerJeton() {
        if (enCours) return enCours;
        enCours = (fetchOrigine ? fetchOrigine('/jeton-csrf', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (j) {
                if (j && j.token) poserJeton(j.token);
                return j && j.connecte !== false ? (j.token || null) : null;
            })
            .catch(function () { return null; }) : Promise.resolve(null))
            .finally(function () { setTimeout(function () { enCours = null; }, 1000); });
        return enCours;
    }

    function toast(cle, texte, type) {
        var maintenant = Date.now();
        if (dernierToast[cle] && maintenant - dernierToast[cle] < 6000) return;   // pas de rafale
        dernierToast[cle] = maintenant;
        if (window.FlowToast) { window.FlowToast.show(texte, type || 'error', 6000); return; }
        if (window.Swal) { Swal.fire({ toast: true, position: 'top-end', icon: type === 'warning' ? 'warning' : 'error', title: texte, showConfirmButton: false, timer: 6000 }); }
    }

    // ── Bandeau ──
    var bandeau, minuteur, rejouer = null;
    function construireBandeau() {
        if (bandeau || !document.body) return bandeau;
        bandeau = document.createElement('div');
        bandeau.id = 'cnxBandeau';
        bandeau.setAttribute('role', 'status');
        bandeau.setAttribute('aria-live', 'polite');
        bandeau.innerHTML = '<i class="fa-solid fa-wifi"></i><span></span><button type="button" hidden>Réessayer</button>';
        bandeau.querySelector('button').addEventListener('click', function () {
            if (rejouer) { var f = rejouer; rejouer = null; masquerBandeau(); f(); }
            else location.reload();
        });
        document.body.appendChild(bandeau);
        return bandeau;
    }
    function montrerBandeau(texte, opts) {
        opts = opts || {};
        if (!construireBandeau()) return;
        clearTimeout(minuteur);
        bandeau.classList.toggle('retablie', !!opts.ok);
        bandeau.querySelector('span').textContent = texte;
        var b = bandeau.querySelector('button');
        b.hidden = !opts.reessayer;
        b.textContent = opts.libelle || 'Réessayer';
        rejouer = opts.rejouer || null;
        bandeau.classList.add('visible');
        if (opts.duree) minuteur = setTimeout(masquerBandeau, opts.duree);
    }
    function masquerBandeau() { if (bandeau) bandeau.classList.remove('visible'); }

    window.addEventListener('offline', function () { montrerBandeau(MSG.horsLigne); });
    window.addEventListener('online', function () {
        montrerBandeau(MSG.retablie, { ok: true, duree: 3500 });
        renouvelerJeton();
    });
    document.addEventListener('DOMContentLoaded', function () {
        if (navigator.onLine === false) montrerBandeau(MSG.horsLigne);
    });

    function memeOrigine(url) {
        try { return new URL(url, location.href).origin === location.origin; } catch (e) { return false; }
    }

    // ── fetch ──
    if (fetchOrigine) {
        window.fetch = function (ressource, init) {
            var url = typeof ressource === 'string' ? ressource : (ressource && ressource.url) || '';
            if (!memeOrigine(url)) return fetchOrigine(ressource, init);

            return fetchOrigine(ressource, init).then(function (reponse) {
                if (reponse.status === 419 && !(init && init.__rejoue)) {
                    // Jeton expiré : on en prend un neuf et on rejoue une fois.
                    return renouvelerJeton().then(function (t) {
                        if (!t || typeof ressource !== 'string') { toast('session', MSG.session); return reponse; }
                        var copie = Object.assign({}, init || {}, { __rejoue: true });
                        var h = new Headers((init && init.headers) || {});
                        if (h.has('X-CSRF-TOKEN')) h.set('X-CSRF-TOKEN', t);
                        copie.headers = h;
                        if (copie.body instanceof FormData && copie.body.has('_token')) copie.body.set('_token', t);
                        return fetchOrigine(ressource, copie).then(function (r2) {
                            if (r2.status === 419) toast('session', MSG.session);
                            return r2;
                        });
                    });
                }
                if (reponse.status === 503) toast('serveur', MSG.indisponible);
                else if (reponse.status >= 500) toast('serveur', MSG.serveur);
                return reponse;
            }, function (erreur) {
                if (erreur && erreur.name === 'AbortError') throw erreur;
                montrerBandeau(MSG.reseau, { reessayer: true, rejouer: null, libelle: 'Recharger' });
                var e = new Error(MSG.horsLigne);
                e.name = 'ErreurReseau';
                e.cause = erreur;
                throw e;
            });
        };
    }

    // ── jQuery.ajax ──
    function brancherJQuery() {
        var $ = window.jQuery;
        if (!$ || $.__cnxBranche) return;
        $.__cnxBranche = true;
        // Le jeton est lu à l'envoi, pour suivre ses renouvellements.
        $.ajaxPrefilter(function (options, orig, xhr) {
            if (memeOrigine(options.url || location.href) && jeton()) xhr.setRequestHeader('X-CSRF-TOKEN', jeton());
        });
        $(document).ajaxError(function (ev, xhr, reglages, err) {
            if (!xhr || err === 'abort' || xhr.statusText === 'abort') return;
            if (xhr.status === 0) {
                montrerBandeau(MSG.reseau, { reessayer: true, rejouer: function () { $.ajax(reglages); } });
            } else if (xhr.status === 419) {
                renouvelerJeton().then(function (t) {
                    if (t && !reglages.__rejoue) {
                        reglages.__rejoue = true;
                        if (typeof reglages.data === 'string') reglages.data = reglages.data.replace(/(^|&)_token=[^&]*/, '$1_token=' + encodeURIComponent(t));
                        montrerBandeau(MSG.session, { reessayer: true, libelle: 'Réessayer', rejouer: function () { $.ajax(reglages); } });
                    } else {
                        toast('session', MSG.session);
                    }
                });
            } else if (xhr.status === 503) {
                toast('serveur', MSG.indisponible);
            } else if (xhr.status >= 500) {
                toast('serveur', MSG.serveur);
            }
        });
    }
    brancherJQuery();
    document.addEventListener('DOMContentLoaded', brancherJQuery);

    // ── axios (s'il est chargé par une page) ──
    function brancherAxios() {
        if (!window.axios || axios.__cnxBranche || !axios.interceptors) return;
        axios.__cnxBranche = true;
        axios.interceptors.request.use(function (c) { c.headers = c.headers || {}; if (jeton()) c.headers['X-CSRF-TOKEN'] = jeton(); return c; });
        axios.interceptors.response.use(null, function (erreur) {
            var r = erreur && erreur.response;
            if (!r) montrerBandeau(MSG.reseau, { reessayer: true, libelle: 'Recharger' });
            else if (r.status === 419) { renouvelerJeton(); toast('session', MSG.session); }
            else if (r.status >= 500) toast('serveur', r.status === 503 ? MSG.indisponible : MSG.serveur);
            return Promise.reject(erreur);
        });
    }
    document.addEventListener('DOMContentLoaded', brancherAxios);

    // ── Formulaires classiques ──
    // Écouteur posé sur le document : il passe APRÈS ceux de la page. Un envoi
    // déjà pris en charge en AJAX (defaultPrevented) n'est pas concerné.
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (e.defaultPrevented || !(form instanceof HTMLFormElement)) return;
        if (form.hasAttribute('data-sans-garde') || (form.target && form.target !== '_self')) return;
        var methode = (form.getAttribute('method') || 'get').toLowerCase();
        if (methode === 'get') return;

        if (navigator.onLine === false) {
            e.preventDefault();
            montrerBandeau(MSG.formulaireHorsLigne, { reessayer: true, libelle: 'Réessayer', rejouer: function () { if (form.requestSubmit) form.requestSubmit(); else form.submit(); } });
            return;
        }

        if (form.hasAttribute('data-envoi-en-cours')) { e.preventDefault(); return; }   // double clic

        var tokenChamp = form.querySelector('input[name="_token"]');
        var verrouiller = function () {
            form.setAttribute('data-envoi-en-cours', '1');
            // Si la page ne part pas (réseau coupé), on rend la main au bout de 20 s.
            setTimeout(function () { form.removeAttribute('data-envoi-en-cours'); }, 20000);
        };

        // Page ouverte depuis longtemps : le jeton a pu expirer. On en prend
        // un neuf avant d'envoyer, plutôt que d'aboutir sur « session expirée ».
        if (tokenChamp && Date.now() - ouverteLe > 15 * 60 * 1000 && !form.__jetonFrais) {
            e.preventDefault();
            verrouiller();
            renouvelerJeton().then(function (t) {
                if (t) tokenChamp.value = t;
                form.__jetonFrais = true;
                ouverteLe = Date.now();
                form.removeAttribute('data-envoi-en-cours');
                if (form.requestSubmit) form.requestSubmit(e.submitter || undefined); else form.submit();
            });
            return;
        }
        if (tokenChamp && jeton()) tokenChamp.value = jeton();
        verrouiller();
    });

    // Retour arrière depuis le cache : les formulaires redeviennent utilisables.
    window.addEventListener('pageshow', function (ev) {
        if (ev.persisted) document.querySelectorAll('form[data-envoi-en-cours]').forEach(function (f) { f.removeAttribute('data-envoi-en-cours'); });
    });

    window.ConnexionInstable = { renouvelerJeton: renouvelerJeton, montrer: montrerBandeau, masquer: masquerBandeau, messages: MSG };
})();
</script>
