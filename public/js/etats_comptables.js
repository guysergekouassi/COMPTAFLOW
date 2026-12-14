/*
 * États comptables (Grand livre, Grand livre des tiers, Balance, Balance des
 * tiers) : panneau des critères, aperçu, génération et liste des documents.
 * Configuration : window.EtatComptable = { apercuUrl, suppressionUrl, objet }.
 */
document.addEventListener('DOMContentLoaded', function () {
    const cfg = window.EtatComptable || {};
    const form = document.getElementById('ecForm');
    if (!form) return;

    const debut = document.getElementById('ec_date_debut');
    const fin = document.getElementById('ec_date_fin');
    const borne1 = document.getElementById('ec_borne1');
    const borne2 = document.getElementById('ec_borne2');
    const tous = document.getElementById('ecTous');
    const btnApercu = document.getElementById('ecApercu');
    const btnGenerer = document.getElementById('ecGenerer');
    const avecJquery = !!(window.jQuery && jQuery.fn && jQuery.fn.select2);

    const avertir = (msg) => (window.FlowToast ? FlowToast.warning(msg) : alert(msg));
    const erreur = (msg) => (window.FlowToast ? FlowToast.error(msg) : alert(msg));

    // ── Listes déroulantes avec recherche ──────────────────────────────────
    // Un numéro tapé filtre par début de numéro ; un mot cherche dans l'intitulé.
    function filtre(params, data) {
        const terme = jQuery.trim(params.term || '').toLowerCase();
        if (terme === '' || typeof data.text === 'undefined') return data;
        const texte = data.text.trim();
        const i = texte.indexOf(' - ');
        const numero = (i !== -1 ? texte.substring(0, i) : texte).trim().toLowerCase();
        const intitule = (i !== -1 ? texte.substring(i + 3) : '').trim().toLowerCase();
        if (/^\d/.test(terme)) return numero.startsWith(terme) ? data : null;
        return (intitule.includes(terme) || numero.includes(terme)) ? data : null;
    }
    if (avecJquery) {
        jQuery('.ec-select2').each(function () {
            jQuery(this).select2({ theme: 'bootstrap4', width: '100%', language: 'fr', matcher: filtre, dropdownParent: jQuery(document.body) });
        });
    }
    const valeur = (select, v) => {
        select.value = v;
        if (avecJquery) jQuery(select).trigger('change.select2');
    };
    const options = () => Array.from(borne1.options).filter((o) => o.value !== '');

    // ── « Tous les comptes / tiers » ───────────────────────────────────────
    function appliquerTous() {
        const coche = tous.checked;
        if (coche) {
            const opts = options();
            if (opts.length) {
                valeur(borne1, opts[0].value);
                valeur(borne2, opts[opts.length - 1].value);
            }
        }
        [borne1, borne2].forEach((s) => {
            s.disabled = coche;
            if (avecJquery) jQuery(s).prop('disabled', coche).trigger('change.select2');
        });
    }
    tous.addEventListener('change', appliquerTous);

    // ── Raccourcis de période ──────────────────────────────────────────────
    const raccourcis = document.querySelectorAll('#ecRaccourcis button');
    function marquerRaccourci() {
        raccourcis.forEach((b) => b.classList.toggle('on', b.dataset.debut === debut.value && b.dataset.fin === fin.value));
    }
    raccourcis.forEach((b) => b.addEventListener('click', () => {
        debut.value = b.dataset.debut;
        fin.value = b.dataset.fin;
        debut.classList.remove('is-invalid');
        fin.classList.remove('is-invalid');
        marquerRaccourci();
    }));
    [debut, fin].forEach((i) => i.addEventListener('change', () => { i.classList.remove('is-invalid'); marquerRaccourci(); }));
    marquerRaccourci();

    // ── Contrôles avant envoi ──────────────────────────────────────────────
    function valider() {
        if (!debut.value || !fin.value) {
            debut.classList.toggle('is-invalid', !debut.value);
            fin.classList.toggle('is-invalid', !fin.value);
            avertir('Renseignez les dates de début et de fin.');
            return false;
        }
        if (debut.value > fin.value) {
            fin.classList.add('is-invalid');
            avertir('La date de fin doit être postérieure ou égale à la date de début.');
            return false;
        }
        if (!borne1.value || !borne2.value) {
            avertir(cfg.objet === 'tiers' ? 'Choisissez le tiers de début et le tiers de fin.' : 'Choisissez le compte de début et le compte de fin.');
            return false;
        }
        return true;
    }

    // Les listes désactivées (« Tous ») ne sont pas envoyées par le navigateur.
    function donnees() {
        const fd = new FormData(form);
        fd.set(borne1.name, borne1.value);
        fd.set(borne2.name, borne2.value);
        return fd;
    }

    function occupe(btn, oui, texte) {
        btn.disabled = oui;
        btn.querySelector('.spinner-border').classList.toggle('d-none', !oui);
        btn.querySelector('.bx').classList.toggle('d-none', oui);
        const lib = btn.querySelector('.lib');
        if (!lib.dataset.defaut) lib.dataset.defaut = lib.textContent;
        lib.textContent = oui ? texte : lib.dataset.defaut;
    }

    // ── Génération ─────────────────────────────────────────────────────────
    form.addEventListener('submit', function (e) {
        if (!valider()) { e.preventDefault(); return; }
        borne1.disabled = false;
        borne2.disabled = false;
        occupe(btnGenerer, true, 'Génération…');
    });

    // ── Prévisualisation ───────────────────────────────────────────────────
    btnApercu.addEventListener('click', function () {
        if (!valider()) return;
        occupe(btnApercu, true, 'Préparation…');
        fetch(cfg.apercuUrl, {
            method: 'POST',
            body: donnees(),
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'), 'Accept': 'application/json' },
        })
            .then((r) => r.json().catch(() => ({ success: false, error: 'Réponse inattendue du serveur.' })))
            .then((data) => {
                occupe(btnApercu, false);
                if (data && data.success && data.url) {
                    const cadre = document.getElementById('pdfPreviewFrame');
                    if (cadre) cadre.src = data.format === 'excel' ? data.url + '#' : data.url;
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPreviewPDF')).show();
                } else {
                    erreur((data && (data.error || data.message)) || 'La prévisualisation a échoué.');
                }
            })
            .catch(() => { occupe(btnApercu, false); erreur('Impossible de générer la prévisualisation.'); });
    });

    // ── Documents générés : recherche et filtre par format ────────────────
    const lignes = Array.from(document.querySelectorAll('#ecDocuments tr[data-format]'));
    const aucun = document.querySelector('#ecDocuments .ec-aucun');
    const recherche = document.getElementById('ecRecherche');
    const compteur = document.getElementById('ecCompte');
    let formatChoisi = '';
    function filtrer() {
        const q = (recherche.value || '').trim().toLowerCase();
        let n = 0;
        lignes.forEach((tr) => {
            const ok = (!formatChoisi || tr.dataset.format === formatChoisi) && (!q || tr.textContent.toLowerCase().includes(q));
            tr.style.display = ok ? '' : 'none';
            if (ok) n++;
        });
        if (aucun) aucun.style.display = lignes.length && n === 0 ? '' : 'none';
        if (compteur) compteur.textContent = n;
    }
    recherche.addEventListener('input', filtrer);
    document.querySelectorAll('#ecFiltreFormat button').forEach((b) => b.addEventListener('click', () => {
        formatChoisi = b.dataset.format;
        document.querySelectorAll('#ecFiltreFormat button').forEach((x) => x.classList.toggle('on', x === b));
        filtrer();
    }));

    // ── Aperçu d'un document déjà généré ──────────────────────────────────
    document.querySelectorAll('.ec-voir').forEach((b) => b.addEventListener('click', () => {
        const cadre = document.getElementById('pdfViewer');
        if (cadre) cadre.src = b.dataset.url;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('pdfPreviewModal')).show();
    }));

    // ── Suppression ────────────────────────────────────────────────────────
    const modaleSuppr = document.getElementById('ecSuppression');
    if (modaleSuppr) {
        modaleSuppr.addEventListener('show.bs.modal', function (event) {
            const b = event.relatedTarget;
            if (!b) return;
            document.getElementById('ecSuppressionForm').action = cfg.suppressionUrl.replace('__ID__', b.getAttribute('data-id'));
            document.getElementById('ecSuppressionNom').textContent = b.getAttribute('data-nom') || '';
        });
    }
});
