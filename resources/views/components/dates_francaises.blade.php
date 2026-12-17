{{--
    Dates saisies et affichées en jj/mm/aaaa, quel que soit le poste.

    Un champ « date » natif s'affiche dans la langue du navigateur (15/01/2024
    sur un poste français, 01-15-2024 sur un poste anglais). On pose donc un
    calendrier en français par-dessus les champs visés : il montre jj/mm/aaaa à
    tout le monde et continue d'envoyer la date au format du serveur (aaaa-mm-jj).

    Saisie au clavier fiable :
      - masque jj/mm/aaaa : les barres « / » s'ajoutent en tapant (01012026 → 01/01/2026) ;
      - la date tapée est gardée telle quelle en quittant le champ (01012026,
        010126, 1/1/26, 01-01-2026 et 2026-01-01 sont compris) ;
      - le calendrier reste disponible (clic ou icône) ;
      - champ plus grand et lisible.
    Si la bibliothèque ne se charge pas, les champs restent des champs « date » natifs.

    Variable : $champs — sélecteur CSS des champs concernés.
    Le composant peut être inclus plusieurs fois sur une page : chaque champ
    n'est équipé qu'une fois, et window.cfDatesFr(selecteur) équipe des champs
    ajoutés plus tard (modales construites en JavaScript).
--}}
@php $champs = $champs ?? 'input[type="date"]'; @endphp

@once
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/fr.js"></script>
<style>
    input.cf-date-fr {
        min-height: 46px;
        font-size: 15px !important;
        font-weight: 600;
        letter-spacing: .04em;
        padding-left: 14px !important;
        padding-right: 40px !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%232563eb' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3' y='4' width='18' height='18' rx='2'/%3E%3Cline x1='16' y1='2' x2='16' y2='6'/%3E%3Cline x1='8' y1='2' x2='8' y2='6'/%3E%3Cline x1='3' y1='10' x2='21' y2='10'/%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 12px center !important;
        background-size: 18px 18px !important;
        background-color: #fff !important;
        cursor: text;
    }
    input.cf-date-fr::placeholder { font-weight: 500; color: #94a3b8; letter-spacing: .08em; }
    input.cf-date-fr.cf-date-invalide { border-color: #dc2626 !important; box-shadow: 0 0 0 3px rgba(220, 38, 38, .12) !important; }
    .flatpickr-calendar { font-size: 14px; border-radius: 14px; box-shadow: 0 18px 40px -12px rgba(15, 23, 42, .25); z-index: 99999 !important; }
    .flatpickr-day.selected, .flatpickr-day.selected:hover { background: #2563eb; border-color: #2563eb; }
    .flatpickr-day.today { border-color: #93c5fd; }
</style>
<script>
(function () {
    /** « 01012026 », « 010126 », « 1/1/26 », « 01-01-2026 », « 2026-01-01 » → Date (ou null). */
    function lireDate(texte) {
        var t = String(texte || '').trim();
        if (!t) return null;
        var m = t.match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/);
        var j, mo, a;
        if (m) { a = +m[1]; mo = +m[2]; j = +m[3]; }
        else {
            m = t.match(/^(\d{1,2})[\/\-. ](\d{1,2})[\/\-. ](\d{2}|\d{4})$/);
            if (m) { j = +m[1]; mo = +m[2]; a = +m[3]; }
            else {
                var c = t.replace(/\D/g, '');
                if (c.length === 8) { j = +c.slice(0, 2); mo = +c.slice(2, 4); a = +c.slice(4); }
                else if (c.length === 6) { j = +c.slice(0, 2); mo = +c.slice(2, 4); a = +c.slice(4); }
                else return null;
            }
        }
        if (a < 100) a += 2000;
        var d = new Date(a, mo - 1, j);
        return (d.getFullYear() === a && d.getMonth() === mo - 1 && d.getDate() === j) ? d : null;
    }

    /** Masque jj/mm/aaaa : on ne garde que les chiffres et on place les barres. */
    function masquer(valeur) {
        var c = String(valeur).replace(/\D/g, '').slice(0, 8);
        if (c.length > 4) return c.slice(0, 2) + '/' + c.slice(2, 4) + '/' + c.slice(4);
        if (c.length > 2) return c.slice(0, 2) + '/' + c.slice(2);
        return c;
    }

    function equiper(champ) {
        if (champ.dataset.calendrierFr === 'pose') return;
        champ.dataset.calendrierFr = 'pose';

        var instance = flatpickr(champ, {
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd/m/Y',
            allowInput: true,
            disableMobile: true,
            locale: 'fr',
            // La saisie clavier est lue par nous : jamais de date « réinventée ».
            parseDate: function (texte) { return lireDate(texte) || undefined; },
            onReady: function (dates, valeur, inst) {
                var visible = inst.altInput;
                visible.className = champ.className.replace('flatpickr-input', '') + ' cf-date-fr';
                visible.placeholder = 'jj/mm/aaaa';
                visible.setAttribute('inputmode', 'numeric');
                visible.setAttribute('maxlength', '10');
                visible.setAttribute('autocomplete', 'off');
                // Pas de « required » sur ce champ jumeau : il n'a pas de nom, et le
                // navigateur bloquait l'envoi en silence (« An invalid form control
                // with name='' is not focusable »). Le contrôle est fait à l'envoi
                // du formulaire, avec un message clair (voir controlerAvantEnvoi).

                visible.addEventListener('input', function (e) {
                    var avant = visible.value;
                    // Effacement : on laisse l'utilisateur retirer la barre.
                    if (e.inputType && e.inputType.indexOf('delete') === 0) return;
                    var apres = masquer(avant);
                    if (apres !== avant) {
                        visible.value = apres;
                        visible.setSelectionRange(apres.length, apres.length);
                    }
                    visible.classList.remove('cf-date-invalide');
                    effacerMessage(visible);
                    if (apres.length === 10) {
                        var d = lireDate(apres);
                        if (d) { inst.setDate(d, true); inst.jumpToDate(d); }
                        else visible.classList.add('cf-date-invalide');
                    }
                });

                // En quittant le champ : la date tapée est gardée (ou signalée si elle n'existe pas).
                function valider() {
                    var texte = visible.value.trim();
                    if (texte === '') { inst.clear(); visible.classList.remove('cf-date-invalide'); return; }
                    var d = lireDate(texte);
                    if (d) {
                        inst.setDate(d, true);
                        visible.classList.remove('cf-date-invalide');
                        effacerMessage(visible);
                    } else {
                        afficherMessage(visible, 'Date impossible : saisissez-la au format jj/mm/aaaa.');
                        // Le calendrier vide le champ en se fermant : on remet le texte tapé.
                        setTimeout(function () {
                            if (visible.value === '') {
                                visible.value = texte;
                                visible.classList.add('cf-date-invalide');
                            }
                        }, 0);
                    }
                }
                // Capturé sur le parent, avant le traitement du calendrier : une date
                // impossible (31/02) reste affichée en rouge au lieu d'être effacée.
                if (visible.parentNode) {
                    visible.parentNode.addEventListener('blur', function (e) {
                        if (e.target !== visible) return;
                        valider();
                        e.stopPropagation();
                    }, true);
                } else {
                    visible.addEventListener('blur', valider);
                }
                visible.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') { valider(); inst.close(); }
                });
            },
        });
        return instance;
    }

    /** Message sous le champ visible (texte seul, jamais de HTML). */
    function afficherMessage(visible, texte) {
        var msg = visible.parentNode && visible.parentNode.querySelector('.cf-date-message');
        if (!msg) {
            msg = document.createElement('div');
            msg.className = 'cf-date-message text-danger small mt-1';
            msg.setAttribute('role', 'alert');
            visible.insertAdjacentElement('afterend', msg);
        }
        msg.textContent = texte;
        visible.classList.add('cf-date-invalide');
    }
    function effacerMessage(visible) {
        var msg = visible.parentNode && visible.parentNode.querySelector('.cf-date-message');
        if (msg) msg.remove();
    }

    /**
     * À l'envoi d'un formulaire : une date obligatoire vide ou une date impossible
     * bloque l'envoi avec un message sous le champ (au lieu du blocage muet du
     * navigateur). Écouté en capture sur le document : passe avant les envois AJAX.
     */
    function controlerAvantEnvoi(e) {
        var form = e.target;
        if (!form || !form.querySelectorAll) return;
        var premier = null;
        form.querySelectorAll('input[data-calendrier-fr="pose"]').forEach(function (champ) {
            var inst = champ._flatpickr;
            var visible = inst && inst.altInput;
            if (!visible) return;
            var texte = visible.value.trim();
            // Le champ d'origine est passé en « hidden » : on cherche son libellé par l'id.
            var etiquette = champ.id ? document.querySelector('label[for="' + champ.id + '"]') : null;
            var libelle = etiquette ? etiquette.textContent.trim() : 'La date';
            if (texte !== '' && !lireDate(texte)) {
                afficherMessage(visible, libelle + ' : date impossible, saisissez-la au format jj/mm/aaaa.');
                premier = premier || visible;
            } else if (champ.required && !champ.value) {
                afficherMessage(visible, libelle + ' : champ obligatoire (jj/mm/aaaa).');
                premier = premier || visible;
            } else {
                effacerMessage(visible);
            }
        });
        if (premier) {
            e.preventDefault();
            e.stopPropagation();
            try { premier.focus(); } catch (err) {}
        }
    }
    document.addEventListener('submit', controlerAvantEnvoi, true);

    window.cfDatesFr = function (selecteur) {
        if (typeof flatpickr === 'undefined') return;   // sans la bibliothèque, on garde le champ natif
        if (flatpickr.l10ns && flatpickr.l10ns.fr) flatpickr.localize(flatpickr.l10ns.fr);
        document.querySelectorAll(selecteur).forEach(equiper);
    };
    window.cfLireDate = lireDate;
})();
</script>
@endonce

<script>
(function () {
    function poser() { if (window.cfDatesFr) window.cfDatesFr(@json($champs)); }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', poser);
    } else {
        poser();
    }
})();
</script>
