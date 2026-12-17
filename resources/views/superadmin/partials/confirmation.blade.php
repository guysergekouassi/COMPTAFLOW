{{--
    Fenêtre de confirmation commune (jamais le confirm() du navigateur).

    Sur un formulaire : <form ... data-sa-confirmer="Supprimer ce modèle ?" data-sa-detail="Texte facultatif" data-sa-bouton="Supprimer">
    Action sans danger : ajouter data-sa-ton="normal" (bouton bleu).
    Sur un bouton d'envoi : les mêmes attributs, posés sur le bouton (le formulaire visé est celui du bouton).
--}}
<div class="sa-modal-fond" id="saConfirmation" role="dialog" aria-modal="true" aria-labelledby="saConfTitre">
    <div class="sa-modal">
        <div class="sa-modal-tete">
            <span class="ico danger" id="saConfIco"><i class="fa-solid fa-triangle-exclamation"></i></span>
            <h4 id="saConfTitre">Confirmer</h4>
        </div>
        <div class="sa-modal-corps" id="saConfDetail"></div>
        <div class="sa-modal-pied">
            <button type="button" class="sa-btn gris" data-sa-annuler>Annuler</button>
            <button type="button" class="sa-btn danger" id="saConfOk">Confirmer</button>
        </div>
    </div>
</div>
<script>
(function () {
    var fond = document.getElementById('saConfirmation');
    if (!fond) return;
    var cible = null;

    function ouvrir(form, source) {
        cible = form;
        document.getElementById('saConfTitre').textContent = source.dataset.saConfirmer || 'Confirmer cette action ?';
        document.getElementById('saConfDetail').textContent = source.dataset.saDetail || 'Cette action ne peut pas être annulée.';
        document.getElementById('saConfOk').textContent = source.dataset.saBouton || 'Confirmer';
        // data-sa-ton="normal" : action sans danger (envoi, validation) → bouton bleu.
        var normal = source.dataset.saTon === 'normal';
        document.getElementById('saConfOk').classList.toggle('danger', !normal);
        document.getElementById('saConfIco').classList.toggle('danger', !normal);
        document.getElementById('saConfIco').innerHTML = normal ? '<i class="fa-solid fa-circle-question"></i>' : '<i class="fa-solid fa-triangle-exclamation"></i>';
        fond.classList.add('ouvert');
        document.getElementById('saConfOk').focus();
    }
    function fermer() { fond.classList.remove('ouvert'); cible = null; }

    document.addEventListener('submit', function (e) {
        var form = e.target;
        var source = (e.submitter && e.submitter.dataset.saConfirmer !== undefined) ? e.submitter : form;
        if (source.dataset.saConfirmer === undefined || form.dataset.saConfirme === '1') return;
        e.preventDefault();
        ouvrir(form, source);
    }, true);

    document.getElementById('saConfOk').addEventListener('click', function () {
        if (!cible) return;
        cible.dataset.saConfirme = '1';
        var f = cible; fermer();
        f.requestSubmit ? f.requestSubmit() : f.submit();
    });
    fond.addEventListener('click', function (e) { if (e.target === fond || e.target.hasAttribute('data-sa-annuler')) fermer(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && fond.classList.contains('ouvert')) fermer(); });

    // Fenêtres d'édition génériques : <button data-sa-ouvrir="idFenetre">, fermeture par [data-sa-fermer].
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-sa-ouvrir]');
        if (b) { var m = document.getElementById(b.dataset.saOuvrir); if (m) { m.classList.add('ouvert'); m.dispatchEvent(new CustomEvent('sa:ouvert', {detail: b})); } return; }
        var f = e.target.closest('[data-sa-fermer]');
        if (f) { f.closest('.sa-modal-fond')?.classList.remove('ouvert'); return; }
        if (e.target.classList && e.target.classList.contains('sa-modal-fond') && e.target.id !== 'saConfirmation') e.target.classList.remove('ouvert');
    });
})();
</script>
