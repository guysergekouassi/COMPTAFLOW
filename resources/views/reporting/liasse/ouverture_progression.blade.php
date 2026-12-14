{{-- Reconstruction de la colonne N-1 : styles des encadrés, fenêtre de progression (une requête par étape réelle). --}}
<style>
    .lqo { display: flex; gap: 14px; align-items: flex-start; background: #fff; border: 1px solid #bbf7d0; border-left: 5px solid #00602b; border-radius: 14px; padding: 16px 18px; box-shadow: 0 8px 24px -16px rgba(0,96,43,.45); color: #1e293b; font-size: 13px; }
    .lqo.ok { border-color: #a7f3d0; border-left-color: #004d22; background: #f6fdf9; }
    .lqo.perime { border-left-color: #d97706; }
    .lqo.compact { padding: 10px 14px; font-size: 12.5px; border-radius: 12px; margin-bottom: 8px; }
    .lqo-icone { flex: 0 0 38px; height: 38px; border-radius: 11px; background: #dcfce7; color: #00602b; display: grid; place-items: center; font-size: 17px; }
    .lqo.compact .lqo-icone { flex-basis: 30px; height: 30px; font-size: 14px; border-radius: 9px; }
    .lqo.perime .lqo-icone { background: #fef3c7; color: #b45309; }
    .lqo-corps { flex: 1; min-width: 0; }
    .lqo-titre { font-weight: 800; font-size: 14.5px; color: #0f172a; margin-bottom: 4px; }
    .lqo.compact .lqo-titre { font-size: 13px; }
    .lqo-par { font-weight: 600; color: #64748b; font-size: 12.5px; }
    .lqo p { margin: 0 0 8px; color: #334155; line-height: 1.5; }
    .lqo-question { font-weight: 800; color: #00602b; font-size: 14px; margin: 6px 0 4px; }
    .lqo.compact .lqo-question { font-size: 13px; margin-top: 2px; }
    .lqo-info { font-size: 12.5px; color: #475569; background: #f1f5f9; border-radius: 9px; padding: 6px 10px; margin-bottom: 8px; }
    .lqo-info .fa-check { color: #059669; }
    .lqo-info .fa-triangle-exclamation { color: #b45309; }
    .lqo-limite { font-size: 12px !important; color: #64748b !important; margin: 8px 0 0 !important; }
    .lqo-limite i { color: #00602b; }
    .lqo-alerte { background: #fffbeb; border: 1px solid #fde68a; color: #92400e !important; border-radius: 9px; padding: 6px 10px; }
    .content-wrapper .lqo-boutons, .lqo-boutons { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .content-wrapper .lqo-boutons > *, .content-wrapper .lqo-boutons form > * { width: auto !important; max-width: none !important; }
    .lqo-boutons form { margin: 0; }
    .lqo-btn { border: 1px solid #cbd5e1; background: #fff; color: #1e293b; border-radius: 10px; padding: 7px 14px; font-size: 12.5px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; text-decoration: none; cursor: pointer; }
    .lqo-btn:hover { border-color: #00602b; color: #00602b; }
    .lqo-btn.plein { background: #00602b; border-color: #00602b; color: #fff; }
    .lqo-btn.plein:hover { background: #007a37; border-color: #007a37; color: #fff; }
    .lqo-chiffres { list-style: none; padding: 0; margin: 6px 0 4px; display: flex; flex-wrap: wrap; gap: 8px; }
    .lqo-chiffres li { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 6px 12px; display: flex; flex-direction: column; min-width: 150px; }
    .lqo-chiffres span { font-size: 11px; color: #64748b; font-weight: 600; }
    .lqo-chiffres b { font-size: 15px; color: #0f172a; font-variant-numeric: tabular-nums; }
    .lqo-chiffres em { font-size: 11px; color: #64748b; font-style: normal; }
    .lqo-tete { padding: 14px 22px 0; }
    .lqo-mention { display: flex; gap: 8px; align-items: center; font-size: 12px; color: #065f46; background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 6px 10px; margin-bottom: 8px; }
    .lqo-mention.vide { color: #475569; background: #f8fafc; border-color: #e2e8f0; }
    /* Fenêtre de progression */
    .lqo-modal { border: 0; border-radius: 16px; padding: 22px 24px 18px; }
    .lqo-modal h5 { font-weight: 800; font-size: 17px; margin: 0 0 4px; color: #0f172a; }
    .lqo-modal .sous { font-size: 12.5px; color: #64748b; margin-bottom: 14px; }
    .lqo-jauge { height: 10px; background: #e2e8f0; border-radius: 6px; overflow: hidden; }
    .lqo-jauge div { height: 100%; width: 0; background: linear-gradient(90deg, #00602b, #16a34a); border-radius: 6px; transition: width .45s ease; }
    .lqo-jauge.ko div { background: #dc2626; }
    .lqo-pct { font-size: 12px; font-weight: 700; color: #00602b; text-align: right; margin: 4px 0 10px; font-variant-numeric: tabular-nums; }
    .lqo-etapes { list-style: none; padding: 0; margin: 0; }
    .lqo-etapes li { display: grid; grid-template-columns: 26px minmax(0, 1fr); gap: 4px 8px; padding: 7px 0; border-top: 1px solid #f1f5f9; font-size: 13px; color: #94a3b8; }
    .lqo-etapes li .ic { width: 22px; height: 22px; border-radius: 50%; border: 2px solid #cbd5e1; display: grid; place-items: center; font-size: 11px; }
    .lqo-etapes li .det { grid-column: 2; font-size: 12px; color: #475569; }
    .lqo-etapes li.encours { color: #00602b; font-weight: 700; }
    .lqo-etapes li.encours .ic { border-color: #00602b; border-top-color: transparent; animation: lqoTourne .8s linear infinite; }
    .lqo-etapes li.fait { color: #0f172a; }
    .lqo-etapes li.fait .ic { background: #00602b; border-color: #00602b; color: #fff; }
    .lqo-etapes li.echec { color: #b91c1c; font-weight: 700; }
    .lqo-etapes li.echec .ic { background: #dc2626; border-color: #dc2626; color: #fff; }
    .lqo-etapes li.echec .det { color: #991b1b; font-weight: 500; }
    @keyframes lqoTourne { to { transform: rotate(360deg); } }
    .lqo-refus { background: #fef2f2; border: 1px solid #fecaca; border-radius: 10px; padding: 10px 12px; font-size: 12.5px; color: #7f1d1d; margin-top: 12px; }
    .lqo-lecture { font-size: 12.5px; color: #065f46; background: #f0fdf4; border: 1px dashed #86efac; border-radius: 9px; padding: 7px 10px; display: flex; gap: 8px; align-items: center; }
    .lqo-pied { display: flex; justify-content: flex-end; gap: 8px; margin-top: 14px; }
</style>

<div class="modal fade" id="lqoModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content lqo-modal">
            <h5 id="lqoTitre">Reconstruction en cours…</h5>
            <div class="sous">Colonne N-1 du bilan et trésorerie d'ouverture du TFT, à partir des à-nouveaux de l'exercice.</div>
            <div class="lqo-jauge" id="lqoJauge" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><div></div></div>
            <div class="lqo-pct" id="lqoPct">0 %</div>
            <ol class="lqo-etapes" id="lqoEtapes">
                @foreach(\App\Services\Liasse\OuvertureReconstruite::ETAPES as $cle => $lib)
                    <li data-etape="{{ $cle }}"><span class="ic"></span><span>{{ $lib }}</span><span class="det"></span></li>
                @endforeach
            </ol>
            <div class="lqo-refus" id="lqoRefus" hidden>
                <div id="lqoRefusTexte"></div>
                <a class="lqo-btn plein mt-2" id="lqoImport" href="{{ \App\Http\Controllers\Reporting\LiasseFiscaleController::urlImport() }}"><i class="fas fa-file-import"></i> Importer la balance ou l'historique</a>
            </div>
            <div class="lqo-pied"><button type="button" class="lqo-btn" id="lqoFermer" data-bs-dismiss="modal" hidden>Fermer</button></div>
        </div>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('lqoModal');
    if (!modal) return;
    var etapes = Array.prototype.slice.call(modal.querySelectorAll('[data-etape]'));
    var jauge = document.getElementById('lqoJauge'), pct = document.getElementById('lqoPct');
    var titre = document.getElementById('lqoTitre'), refus = document.getElementById('lqoRefus'), fermer = document.getElementById('lqoFermer');
    var url = '{{ route('reporting.liasse.ouverture.reconstruire', $regime) }}';
    var enCours = false;

    function avancer(n) {
        var p = Math.round(n / etapes.length * 100);
        jauge.firstElementChild.style.width = p + '%';
        jauge.setAttribute('aria-valuenow', p);
        pct.textContent = p + ' %';
    }
    function initialiser() {
        etapes.forEach(function (li) { li.className = ''; li.querySelector('.ic').innerHTML = ''; li.querySelector('.det').textContent = ''; });
        jauge.classList.remove('ko'); avancer(0);
        titre.textContent = 'Reconstruction en cours…';
        refus.hidden = true; fermer.hidden = true;
    }
    function etape(i) {
        if (i >= etapes.length) {
            titre.textContent = 'Reconstruction terminée';
            setTimeout(function () { location.reload(); }, 900);
            return;
        }
        var li = etapes[i];
        li.className = 'encours';
        var fd = new FormData();
        fd.append('etape', li.dataset.etape);
        fd.append('_token', '{{ csrf_token() }}');
        fetch(url, { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
            .then(function (x) {
                if (!x.ok || !x.j.ok) throw x.j;
                li.className = 'fait';
                li.querySelector('.ic').innerHTML = '&#10003;';
                li.querySelector('.det').textContent = x.j.message;
                avancer(i + 1);
                setTimeout(function () { etape(i + 1); }, 350);
            })
            .catch(function (j) {
                // L'étape refusée peut être une étape antérieure (les à-nouveaux ont changé entre deux appels).
                var cible = etapes.find(function (e) { return j && e.dataset.etape === j.etape; }) || li;
                li.className = ''; cible.className = 'echec';
                cible.querySelector('.ic').innerHTML = '&#10005;';
                cible.querySelector('.det').textContent = (j && j.message) || 'Erreur inattendue : réessayez.';
                jauge.classList.add('ko');
                titre.textContent = 'Reconstruction refusée';
                document.getElementById('lqoRefusTexte').textContent = (j && j.import)
                    ? 'Les à-nouveaux ne permettent pas une reconstruction fiable. Importez la balance (ou les à-nouveaux) des exercices précédents.'
                    : ((j && j.message) || 'La reconstruction n\'a pas pu aboutir.');
                if (j && j.import_url) document.getElementById('lqoImport').href = j.import_url;
                refus.hidden = false; fermer.hidden = false; enCours = false;
            });
    }
    document.addEventListener('click', function (e) {
        var oui = e.target.closest('[data-lqo-oui]'), non = e.target.closest('[data-lqo-non]'), retour = e.target.closest('[data-lqo-retour]');
        if (oui && !enCours) {
            enCours = true; initialiser();
            bootstrap.Modal.getOrCreateInstance(modal).show();
            setTimeout(function () { etape(0); }, 300);
        }
        if (non || retour) {
            var bloc = (non || retour).closest('[data-lqo]');
            bloc.querySelector('[data-lqo-question]').hidden = !!non;
            bloc.querySelector('[data-lqo-reponse-non]').hidden = !non;
        }
    });
})();
</script>
