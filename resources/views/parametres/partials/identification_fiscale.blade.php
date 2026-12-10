{{--
    Identification fiscale de l'entreprise (DGI), partagée par la liasse fiscale
    et les paramètres de l'entreprise. Variable attendue : $company.
    Formulaire autonome : il enregistre puis revient sur la page d'origine.
--}}
@php
    use App\Services\Liasse\IdentificationEntreprise as IdfService;
    $idf = app(IdfService::class)->lire($company);
    $idfGroupes = [];
    foreach (IdfService::CHAMPS as $idfCle => [$idfLib, , $idfGroupe]) { $idfGroupes[$idfGroupe][$idfCle] = $idfLib; }
    $idfCiap = include app_path('Services/Liasse/Donnees/ciap.php');
    $idfListes = [
        'banques' => 'Domiciliations bancaires',
        'dirigeants' => 'Dirigeants (fiche R3)',
        'conseil' => 'Membres du conseil d\'administration',
        'associes' => 'Associés / actionnaires (note 13)',
    ];
    $idfUid = 'idf' . substr(md5(uniqid('', true)), 0, 6);
@endphp
<style>
    .idf-carte { background:#fff; border-radius:14px; border:1px solid #e5e9f2; padding:18px 20px; }
    .idf-carte h4 { font-size:15px !important; font-weight:800 !important; color:#0f172a; margin:0 0 2px !important; }
    .idf-carte .idf-aide { font-size:12px; color:#64748b; margin:0 0 14px; }
    .idf-groupe { margin-bottom:16px; }
    .idf-groupe h5 { font-size:11px !important; letter-spacing:.08em; text-transform:uppercase; color:#1e40af; font-weight:800 !important; margin:0 0 8px !important; }
    .idf-grille { display:grid; grid-template-columns:repeat(auto-fill, minmax(230px, 1fr)); gap:10px 14px; }
    .idf-grille label { display:block; font-size:11.5px; font-weight:700; color:#334155; margin-bottom:3px; }
    .idf-grille .large { grid-column:1 / -1; }
    .idf-carte .form-control, .idf-carte .form-select { font-size:12.5px; border-radius:8px; }
    .idf-liste { width:100%; border-collapse:collapse; font-size:12px; }
    .idf-liste th { font-size:11px; color:#475569; font-weight:700; padding:4px 4px; text-align:left; }
    .idf-liste td { padding:3px 4px; }
    .idf-liste input { width:100%; border:1px solid #dbe2ec; border-radius:6px; padding:4px 6px; font-size:12px; }
    .idf-actions { display:flex; justify-content:flex-end; gap:8px; margin-top:12px; }
    .content-wrapper .idf-actions > * { width:auto !important; }
    .idf-btn { border:0; border-radius:10px; padding:8px 16px; font-size:12.5px; font-weight:700; background:#1e40af; color:#fff; }
    .idf-plus { border:1px dashed #94a3b8; background:#f8fafc; color:#1e40af; font-size:11.5px; font-weight:700; border-radius:8px; padding:3px 10px; margin-top:4px; }
</style>
<form method="POST" action="{{ route('parametres.identification_fiscale.enregistrer') }}" class="idf-carte" id="{{ $idfUid }}">
    @csrf
    <input type="hidden" name="retour" value="{{ url()->current() }}">
    <h4>Identification fiscale (DGI)</h4>
    <p class="idf-aide">Ces renseignements alimentent la liasse fiscale (page de garde, fiches R1 à R3, note 13) et la fiche de l'entreprise. Ils ne se saisissent qu'une fois.</p>

    @foreach($idfGroupes as $groupe => $champs)
        <div class="idf-groupe">
            <h5>{{ $groupe }}</h5>
            <div class="idf-grille">
                @foreach($champs as $cle => $lib)
                    @php $val = $idf[$cle] ?? ''; @endphp
                    <div class="{{ in_array($cle, ['adresse', 'activite', 'contact', 'etablissement_etats', 'expert_visa', 'expert_cac'], true) ? 'large' : '' }}">
                        <label for="{{ $idfUid }}_{{ $cle }}">{{ $lib }}</label>
                        @if($cle === 'forme_juridique')
                            <select class="form-select form-select-sm" name="{{ $cle }}" id="{{ $idfUid }}_{{ $cle }}">
                                <option value="">—</option>
                                @foreach(IdfService::FORMES as $c => $l)<option value="{{ $c }}" @selected($val === $c)>{{ $c }} — {{ $l }}</option>@endforeach
                            </select>
                        @elseif($cle === 'regime_fiscal')
                            <select class="form-select form-select-sm" name="{{ $cle }}" id="{{ $idfUid }}_{{ $cle }}">
                                <option value="">—</option>
                                @foreach(IdfService::REGIMES as $c => $l)<option value="{{ $c }}" @selected((string) $val === (string) $c)>{{ $c }} — {{ $l }} ({{ in_array($c, ['1', '2'], true) ? 'liasse système normal' : 'liasse système minimal de trésorerie' }})</option>@endforeach
                            </select>
                        @elseif($cle === 'type_controle')
                            <select class="form-select form-select-sm" name="{{ $cle }}" id="{{ $idfUid }}_{{ $cle }}">
                                <option value="">—</option>
                                @foreach(IdfService::CONTROLES as $l)<option value="{{ $l }}" @selected($val === $l)>{{ $l }}</option>@endforeach
                            </select>
                        @elseif($cle === 'code_activite')
                            <input class="form-control form-control-sm" name="{{ $cle }}" id="{{ $idfUid }}_{{ $cle }}" value="{{ $val }}" list="{{ $idfUid }}_ciap" placeholder="ex. M710001">
                        @else
                            <input class="form-control form-control-sm" name="{{ $cle }}" id="{{ $idfUid }}_{{ $cle }}" value="{{ is_numeric($val) && $cle === 'capital' ? (float) $val : $val }}">
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
    <datalist id="{{ $idfUid }}_ciap">
        @foreach($idfCiap as $c => $l)@if(strlen($c) >= 7)<option value="{{ $c }}">{{ $l }}</option>@endif @endforeach
    </datalist>

    @foreach($idfListes as $cle => $titre)
        @php $cols = IdfService::LISTES[$cle]; $lignes = $idf[$cle]; $n = max(1, count($lignes)); @endphp
        <div class="idf-groupe">
            <h5>{{ $titre }}</h5>
            <table class="idf-liste" data-idf-liste="{{ $cle }}" data-max="{{ IdfService::MAX_LIGNES[$cle] }}">
                <thead><tr>@foreach($cols as $c => $l)<th>{{ $l }}</th>@endforeach</tr></thead>
                <tbody>
                    @for($i = 0; $i < $n; $i++)
                        <tr>@foreach($cols as $c => $l)<td><input name="{{ $cle }}[{{ $i }}][{{ $c }}]" value="{{ $lignes[$i][$c] ?? '' }}"></td>@endforeach</tr>
                    @endfor
                </tbody>
            </table>
            <button type="button" class="idf-plus" data-idf-ajouter="{{ $cle }}">+ Ajouter une ligne</button>
        </div>
    @endforeach

    <div class="idf-actions"><button class="idf-btn" type="submit">Enregistrer l'identification</button></div>
</form>
<script>
(function () {
    var f = document.getElementById('{{ $idfUid }}');
    if (!f) return;
    f.querySelectorAll('[data-idf-ajouter]').forEach(function (b) {
        b.addEventListener('click', function () {
            var t = f.querySelector('[data-idf-liste="' + b.dataset.idfAjouter + '"] tbody');
            var max = parseInt(t.parentNode.dataset.max, 10);
            if (t.rows.length >= max) return;
            var r = t.rows[t.rows.length - 1].cloneNode(true), i = t.rows.length;
            r.querySelectorAll('input').forEach(function (inp) { inp.value = ''; inp.name = inp.name.replace(/\[\d+\]/, '[' + i + ']'); });
            t.appendChild(r);
        });
    });
})();
</script>
