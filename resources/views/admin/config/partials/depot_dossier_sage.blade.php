{{-- Dossier Sage complet (.mae) : un seul dépôt importe tout. Voir public/js/sage-mae. --}}
@php
    $smVersion = fn ($f) => asset('js/sage-mae/' . $f) . '?v=' . @filemtime(public_path('js/sage-mae/' . $f));
    $smConfig = [
        'base' => url('/admin/import/dossier-sage'),
        'jeton' => csrf_token(),
        'entreprise' => (int) session('current_company_id', auth()->user()->company_id),
        'lecteur' => $smVersion('lecteur-mae.js'),
        'regles' => auth()->user()->hasPermission('analytique.regles.index') ? route('analytique.regles.index') . '#comptes-analytiques' : null,
    ];
@endphp
<style>
    #sage-mae [hidden] { display: none !important; }
    #sage-mae { background: #fff; border: 1px solid #e2e8f0; border-radius: 18px; padding: 24px 26px; box-shadow: 0 8px 22px -16px rgba(15, 23, 42, .25); }
    #sage-mae h4 { font-size: 17px; font-weight: 800; color: #0f172a; margin: 0 0 4px; }
    #sage-mae p { color: #475569; font-size: 13.5px; }
    .sm-depot { display: grid; place-items: center; text-align: center; gap: 4px; min-height: 170px; padding: 22px; border: 2px dashed #93c5fd; border-radius: 16px; background: #eff6ff; color: #1e3a8a; cursor: pointer; margin: 14px 0 0; }
    .sm-depot.sur { background: #dbeafe; border-color: #1d4ed8; }
    .sm-depot b { font-size: 17px; font-weight: 800; }
    .sm-depot span { font-size: 13px; color: #334155; }
    .sm-fichier { position: absolute; width: 1px; height: 1px; opacity: 0; }
    .sm-fichier:focus-visible + .sm-depot { outline: 3px solid #f59e0b; outline-offset: 2px; }
    .sm-occupe .sm-depot { opacity: .5; pointer-events: none; }
    .sm-bloc { margin-top: 18px; }
    .sm-piste { height: 10px; border-radius: 99px; background: #e2e8f0; overflow: hidden; }
    .sm-piste i { display: block; height: 100%; width: 0; background: #1d4ed8; border-radius: 99px; transition: width .3s; }
    @media (prefers-reduced-motion: reduce) { .sm-piste i { transition: none; } }
    .sm-chiffres { display: flex; flex-wrap: wrap; gap: 10px 28px; margin: 10px 0 14px; }
    .sm-chiffres b { display: block; font-size: 21px; font-weight: 800; color: #0f172a; font-variant-numeric: tabular-nums; }
    .sm-chiffres span { font-size: 12.5px; color: #475569; }
    #sage-mae .ie-tableau .n { text-align: right; font-variant-numeric: tabular-nums; }
    #sage-mae .ie-tableau td:last-child { white-space: normal; }
    .sm-erreur { padding: 13px 16px; border-radius: 12px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 13.5px; font-weight: 600; }
    .sm-questions { padding: 16px 18px; border-radius: 14px; background: #fffbeb; border: 1px solid #fcd34d; color: #451a03; font-size: 13.5px; }
    .sm-questions ul, .sm-rapport ul, .sm-remarques ul { margin: 6px 0 12px; padding-left: 20px; }
    .sm-questions li { margin-bottom: 8px; }
    .sm-choix label { display: block; margin-top: 6px; cursor: pointer; }
    .sm-boutons { display: flex; gap: 10px; flex-wrap: wrap; }
    .sm-boutons button { border-radius: 11px; padding: 11px 18px; min-height: 44px; font-weight: 700; font-size: 13.5px; border: 1px solid #1e40af; background: #1e40af; color: #fff; }
    .sm-boutons button.sm-second { background: #fff; color: #1e293b; border-color: #94a3b8; }
    .sm-rapport { padding: 16px 18px; border-radius: 14px; background: #ecfdf5; border: 1px solid #6ee7b7; color: #064e3b; font-size: 13.5px; }
    .sm-rapport.sm-attention { background: #fffbeb; border-color: #fcd34d; color: #451a03; }
    #sage-mae .sm-rapport p { color: inherit; font-weight: 700; margin: 10px 0 4px; }
    .sm-rapport strong { font-size: 16px; }
    .sm-rapport details { margin: 0 0 12px; }
    .sm-rapport summary { cursor: pointer; font-weight: 700; }
    .sm-rapport details .table-responsive { max-height: 340px; overflow: auto; margin-top: 8px; background: #fff; }
    .sm-remarques { font-size: 13px; color: #78350f; }
</style>
<div id="sage-mae" data-config='@json($smConfig, JSON_HEX_APOS | JSON_HEX_TAG | JSON_HEX_AMP)'>
    <h4>Dossier Sage complet (.mae)</h4>
    <p class="mb-0">Déposez votre comptabilité Sage 100 : plan comptable, tiers, journaux, plan analytique et écritures s'importent d'un coup, sans rien associer. Ce qui existe déjà est ignoré. Déposez le fichier de nouveau plus tard : seul ce qui a changé dans Sage est mis à jour.</p>

    <input type="file" class="sm-fichier" id="sm-fichier" data-r="fichier" accept=".mae,.MAE">
    <label class="sm-depot" for="sm-fichier" data-r="depot">
        <i class="fa-solid fa-file-arrow-down fa-2x mb-1" aria-hidden="true"></i>
        <b>Déposer le fichier .mae ici</b>
        <span>ou cliquer pour le choisir. Le fichier est lu dans votre navigateur et n'est jamais modifié ; fermez-le d'abord dans Sage.</span>
    </label>

    <div class="sm-bloc sm-erreur" data-r="erreur" role="alert" hidden></div>

    <div class="sm-bloc" data-r="recap" hidden>
        <h4 data-r="nom"></h4>
        <div class="sm-chiffres" data-r="chiffres"></div>
        <div class="table-responsive">
            <table class="ie-tableau">
                <thead><tr><th>Exercice</th><th class="n">Écritures</th><th class="n">Débit</th><th class="n">Crédit</th><th>Dans ComptaFlow</th></tr></thead>
                <tbody data-r="exercices"></tbody>
            </table>
        </div>
        <div class="sm-remarques mt-2" data-r="remarques"></div>
    </div>

    <div class="sm-bloc sm-questions" data-r="questions" hidden>
        <strong>Avant d'importer</strong>
        <ul data-r="listeQuestions"></ul>
        <div class="sm-boutons">
            <button type="button" data-r="continuer">Continuer l'import</button>
            <button type="button" class="sm-second" data-r="arreter">Arrêter</button>
        </div>
    </div>

    <div class="sm-bloc" data-r="progres" role="status" hidden>
        <p class="mb-2" data-r="etape"></p>
        <div class="sm-piste" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="Avancement de l'import"><i data-r="barre"></i></div>
        <p class="mt-2 mb-0">Gardez cette page ouverte. En cas de coupure, déposez le même fichier : l'import reprend où il s'est arrêté.</p>
    </div>

    <div class="sm-bloc sm-rapport" data-r="rapport" hidden>
        <strong data-r="rapportTitre"></strong>
        <div data-r="rapportCorps"></div>
        <a class="ie-lien" href="{{ route('accounting_entry_list') }}">Voir les écritures</a>
    </div>
</div>
<script src="{{ $smVersion('lecteur-mae.js') }}"></script>
<script src="{{ $smVersion('ecran-mae.js') }}"></script>
