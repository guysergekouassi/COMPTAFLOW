@include('components.head')
@include('admin.config.partials.ie_styles')

@php
    $ieSociete = session('current_company_id', auth()->user()->company_id);
    $ieJournaux = \App\Models\CodeJournal::where('company_id', $ieSociete)->orderBy('code_journal')->get();
    $ieAxes = \App\Models\AxeAnalytique::where('company_id', $ieSociete)->orderBy('code')->get();
    $ieExerciceId = session('current_exercice_id') ?: session('exercice_actif_id');
    $ieExercice = $ieExerciceId ? \App\Models\ExerciceComptable::where('company_id', $ieSociete)->find($ieExerciceId) : null;
    $ieFormatsRef = ['excel' => 'Excel (.xlsx)', 'csv' => 'CSV (;)', 'txt' => 'Texte (.txt)'];
@endphp

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            @include('components.sidebar')
            <div class="layout-page">
                @include('components.header', ['page_title' => 'Exportation <span class="text-gradient">de données</span>'])

                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y ie-page">

                        @if(session('error'))
                            <div class="alert alert-danger border-0 shadow-sm rounded-xl mb-4"><i class="fa-solid fa-circle-xmark me-2"></i>{{ session('error') }}</div>
                        @endif

                        <div class="ie-hero">
                            <div class="ie-hero-ic"><i class="fa-solid fa-file-export"></i></div>
                            <div class="ie-hero-txt">
                                <h2>Exporter vos données</h2>
                                <p>Référentiels et écritures en Excel, CSV ou texte. Les colonnes sont celles de l'import : un fichier exporté se réimporte tel quel, dans ComptaFlow ou dans un autre dossier.</p>
                            </div>
                            <div class="ie-hero-actions">
                                @if(Route::has('admin.config.external_import'))
                                    <a href="{{ route('admin.config.external_import') }}" class="ie-btn-blanc"><i class="fa-solid fa-file-import"></i> Aller à l'importation</a>
                                @endif
                            </div>
                        </div>

                        <ul class="nav ie-onglets" role="tablist">
                            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabReferentiels" type="button"><i class="fa-solid fa-database me-2"></i>Référentiels</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabMouvements" type="button"><i class="fa-solid fa-right-left me-2"></i>Mouvements (écritures)</button></li>
                        </ul>

                        <div class="tab-content p-0 bg-transparent shadow-none border-0">
                            {{-- ===== RÉFÉRENTIELS ===== --}}
                            <div class="tab-pane fade show active" id="tabReferentiels">
                                <div class="ie-grille">
                                    @foreach([
                                        ['plan_comptable', 'Plan comptable', 'Comptes généraux', 'bleu', 'fa-book-bookmark', ['Numéro de compte', 'Intitulé du compte']],
                                        ['plan_tiers', 'Plan tiers', 'Clients, fournisseurs, salariés…', 'indigo', 'fa-users', ['N° tiers', 'Intitulé', 'Type', 'Compte général']],
                                        ['journals', 'Codes journaux', 'Achats, ventes, trésorerie, OD', 'vert', 'fa-book-open', ['Code journal', 'Intitulé', 'Type', 'Compte de trésorerie']],
                                    ] as [$ieType, $ieTitre, $ieSous, $ieCouleur, $ieIcone, $ieColonnes])
                                        <div class="ie-carte">
                                            <div class="ie-carte-tete">
                                                <div class="ie-ic {{ $ieCouleur }}"><i class="fa-solid {{ $ieIcone }}"></i></div>
                                                <div><h5>{{ $ieTitre }}</h5><p class="ie-sous">{{ $ieSous }}</p></div>
                                            </div>
                                            <p class="ie-desc">Colonnes du fichier :</p>
                                            <div class="ie-cols">@foreach($ieColonnes as $c)<span class="ie-col">{{ $c }}</span>@endforeach</div>
                                            <form action="{{ route('admin.export.process') }}" method="POST" class="mt-auto">
                                                @csrf
                                                <input type="hidden" name="type" value="{{ $ieType }}">
                                                <label class="ie-label">Format</label>
                                                <select name="format" class="form-select">
                                                    @foreach($ieFormatsRef as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
                                                </select>
                                                <button type="submit" class="ie-btn"><i class="fa-solid fa-download"></i> Exporter</button>
                                            </form>
                                        </div>
                                    @endforeach

                                    <div class="ie-carte">
                                        <div class="ie-carte-tete">
                                            <div class="ie-ic ambre"><i class="fa-solid fa-chart-pie"></i></div>
                                            <div><h5>Plan analytique</h5><p class="ie-sous">Sections de chaque axe</p></div>
                                        </div>
                                        <p class="ie-desc">Colonnes du fichier (Excel) :</p>
                                        <div class="ie-cols">@foreach(\App\Services\Analytique\PlanAnalytiqueFichier::ENTETES as $c)<span class="ie-col">{{ $c }}</span>@endforeach</div>
                                        <form action="{{ route('analytique.sections.export') }}" method="GET" class="mt-auto">
                                            <label class="ie-label">Axe</label>
                                            <select name="axe_id" class="form-select">
                                                <option value="">Tous les axes</option>
                                                @foreach($ieAxes as $axe)<option value="{{ $axe->id }}">{{ $axe->code }} - {{ $axe->libelle }}</option>@endforeach
                                            </select>
                                            <button type="submit" class="ie-btn" style="background:#b45309"><i class="fa-solid fa-download"></i> Exporter (.xlsx)</button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            {{-- ===== MOUVEMENTS ===== --}}
                            <div class="tab-pane fade" id="tabMouvements">
                                <form action="{{ route('admin.export.process') }}" method="POST" id="ieFormEcritures">
                                    @csrf
                                    <input type="hidden" name="type" value="ecritures">
                                    <div class="ie-panneau">
                                        <div class="ie-panneau-g">
                                            <h4><span class="ie-num">1</span> Quelles écritures ?</h4>
                                            <div class="row g-3 mb-3">
                                                <div class="col-md-6">
                                                    <label class="ie-label">Période</label>
                                                    <select name="periode" id="iePeriode" class="form-select">
                                                        <option value="all">{{ $ieExercice ? 'Tout l\'exercice en cours (' . $ieExercice->intitule . ')' : 'Toutes les écritures' }}</option>
                                                        <option value="custom">Période personnalisée…</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="ie-label">Journal</label>
                                                    <select name="journal" class="form-select">
                                                        <option value="all">Tous les journaux</option>
                                                        @foreach($ieJournaux as $j)<option value="{{ $j->id }}">{{ $j->code_journal }} - {{ $j->intitule }}</option>@endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="row g-3 mb-3 d-none" id="iePeriodeDates">
                                                <div class="col-md-6">
                                                    <label class="ie-label" for="ieDu">Du</label>
                                                    <input type="date" name="date_debut" id="ieDu" class="form-control" value="{{ $ieExercice ? \Carbon\Carbon::parse($ieExercice->date_debut)->format('Y-m-d') : '' }}">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="ie-label" for="ieAu">Au</label>
                                                    <input type="date" name="date_fin" id="ieAu" class="form-control" value="{{ $ieExercice ? \Carbon\Carbon::parse($ieExercice->date_fin)->format('Y-m-d') : '' }}">
                                                </div>
                                            </div>

                                            <label class="ie-label">Statut</label>
                                            <div class="ie-radio-ligne mb-3">
                                                <label class="ie-radio"><input type="radio" name="status" value="validated" checked><span><b>Validées uniquement</b><small>Recommandé</small></span></label>
                                                <label class="ie-radio"><input type="radio" name="status" value="all"><span><b>Toutes</b><small>Y compris en attente d'approbation</small></span></label>
                                            </div>

                                            <input type="hidden" name="analytique" value="0">
                                            <label class="ie-radio mb-3" style="flex:none">
                                                <input type="checkbox" name="analytique" value="1" id="ieAnalytique" checked>
                                                <span><b>Inclure les lignes analytiques</b><small>Sous chaque ligne ventilée, une ligne par section (colonnes N° plan analytique et N° section), comme dans les exports des logiciels comptables. Décochez pour un fichier sans doublon de montants.</small></span>
                                            </label>

                                            <div class="ie-encart gris mb-0">
                                                <strong class="ie-t"><i class="fa-solid fa-table-columns me-1"></i> Colonnes du fichier (format standard de l'import)</strong>
                                                <div class="ie-cols mb-0 mt-2">
                                                    @foreach(['Date', 'N° saisie', 'Journal', 'Référence', 'Compte', 'Libellé', 'Débit', 'Crédit', 'Tiers', 'N° plan analytique', 'N° section'] as $i => $c)
                                                        <span class="ie-col">{{ \App\Services\Import\MappingEcritures::lettre($i) }} · {{ $c }}</span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>

                                        <div class="ie-panneau-d">
                                            <h4><span class="ie-num">2</span> Format de sortie</h4>
                                            <div class="ie-formats">
                                                <label class="ie-format on"><input type="radio" name="format" value="excel" checked>
                                                    <div class="ie-ic vert"><i class="fa-solid fa-file-excel"></i></div>
                                                    <div><b>Excel (.xlsx)</b><small>Classeur avec dates et montants typés</small></div></label>
                                                <label class="ie-format"><input type="radio" name="format" value="csv">
                                                    <div class="ie-ic bleu"><i class="fa-solid fa-file-csv"></i></div>
                                                    <div><b>CSV (.csv)</b><small>Séparateur point-virgule, en-tête, dates jj/mm/aaaa</small></div></label>
                                                <label class="ie-format"><input type="radio" name="format" value="txt">
                                                    <div class="ie-ic indigo"><i class="fa-solid fa-file-lines"></i></div>
                                                    <div><b>Texte (.txt)</b><small>Tabulations, sans en-tête, dates JJMMAA (format des logiciels comptables)</small></div></label>
                                            </div>
                                            <button type="submit" class="ie-btn mt-4" style="padding:14px"><i class="fa-solid fa-download"></i> Générer l'export</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    @include('components.footer')
                </div>
            </div>
        </div>
    </div>

    @include('components.dates_francaises', ['champs' => '#ieDu, #ieAu'])
    <script>
        document.querySelectorAll('.ie-format').forEach(function (carte) {
            carte.addEventListener('click', function () {
                document.querySelectorAll('.ie-format').forEach(function (c) { c.classList.remove('on'); });
                carte.classList.add('on');
                carte.querySelector('input').checked = true;
            });
        });
        (function () {
            var periode = document.getElementById('iePeriode');
            var dates = document.getElementById('iePeriodeDates');
            function maj() { dates.classList.toggle('d-none', periode.value !== 'custom'); }
            periode.addEventListener('change', maj);
            maj();
        })();
    </script>
</body>
</html>
