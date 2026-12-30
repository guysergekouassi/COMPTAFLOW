@include('components.head')
@include('admin.config.partials.ie_styles')

@php
    $ieSociete = session('current_company_id', auth()->user()->company_id);
    $ieAxes = \App\Models\AxeAnalytique::where('company_id', $ieSociete)->orderBy('code')->get();
    $ieExercices = \App\Models\ExerciceComptable::where('company_id', $ieSociete)->where('cloturer', 0)->orderByDesc('date_debut')->get();
    $ieFormats = \App\Http\Controllers\Admin\AdminConfigController::FORMATS_IMPORT;
@endphp

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            @include('components.sidebar')
            <div class="layout-page">
                @include('components.header', ['page_title' => 'Importation <span class="text-gradient">de données</span>'])

                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y ie-page">

                        @foreach(['success' => ['success', 'fa-circle-check'], 'error' => ['danger', 'fa-circle-xmark'], 'info' => ['info', 'fa-circle-info']] as $cle => [$classe, $icone])
                            @if(session($cle))
                                <div class="alert alert-{{ $classe }} border-0 shadow-sm rounded-xl mb-4 d-flex align-items-center" role="alert">
                                    <i class="fa-solid {{ $icone }} me-3 fa-lg"></i><span>{{ session($cle) }}</span>
                                </div>
                            @endif
                        @endforeach
                        @if(session('erreurs_import'))
                            <div class="alert alert-warning border-0 shadow-sm rounded-xl mb-4"><ul class="mb-0 small">@foreach(session('erreurs_import') as $e)<li>{{ $e }}</li>@endforeach</ul></div>
                        @endif

                        <div class="ie-hero">
                            <div class="ie-hero-ic"><i class="fa-solid fa-file-import"></i></div>
                            <div class="ie-hero-txt">
                                <h2>Importer vos données</h2>
                                <p>Reprenez le plan comptable, les tiers, les journaux, le plan analytique et les écritures de votre ancien logiciel (texte, Excel/CSV, XML ou HTML).</p>
                            </div>
                            <div class="ie-hero-actions">
                                <button type="button" class="ie-btn-blanc" data-bs-toggle="modal" data-bs-target="#modalImportInstructions"><i class="fa-solid fa-circle-info"></i> Guide d'importation</button>
                                @if(Route::has('admin.import.hub'))
                                    <a href="{{ route('admin.import.hub') }}" class="ie-btn-verre"><i class="fa-solid fa-clock-rotate-left"></i> Imports en cours</a>
                                @endif
                            </div>
                        </div>

                        <ul class="nav ie-onglets" role="tablist">
                            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabDossierSage" type="button"><i class="fa-solid fa-box-archive me-2"></i>Dossier Sage (.mae)</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabReferentiels" type="button"><i class="fa-solid fa-database me-2"></i>Référentiels</button></li>
                            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabMouvements" type="button"><i class="fa-solid fa-right-left me-2"></i>Mouvements (écritures)</button></li>
                        </ul>

                        <div class="tab-content p-0 bg-transparent shadow-none border-0">
                            {{-- ===== DOSSIER SAGE COMPLET ===== --}}
                            <div class="tab-pane fade show active" id="tabDossierSage">
                                @include('admin.config.partials.depot_dossier_sage')
                            </div>

                            {{-- ===== RÉFÉRENTIELS ===== --}}
                            <div class="tab-pane fade" id="tabReferentiels">
                                <div class="ie-etapes">
                                    <div class="ie-etape"><b>1</b><span>Configurer d'abord<small>Nombre de caractères des comptes, tiers et journaux</small></span></div>
                                    <div class="ie-etape"><b>2</b><span>Charger le fichier<small>Choisir le format qui correspond au fichier</small></span></div>
                                    <div class="ie-etape"><b>3</b><span>Associer les colonnes<small>Proposé d'office, modifiable</small></span></div>
                                    <div class="ie-etape"><b>4</b><span>Vérifier puis valider<small>Aperçu, corrections, création</small></span></div>
                                </div>
                                <div class="ie-encart ambre mb-3">
                                    <i class="fa-solid fa-triangle-exclamation me-1"></i>
                                    Avant d'importer, réglez dans la configuration le <strong>nombre de caractères</strong> des numéros de compte, des tiers et des codes journaux, et les types : les numéros importés sont mis à ce format (l'original est conservé). Ordre conseillé : plan comptable, tiers, journaux, plan analytique, puis écritures.
                                </div>
                                <div class="ie-grille">
                                    @foreach([
                                        ['initial', 'Plan comptable', 'Comptes généraux', 'bleu', 'fa-book-bookmark', [['Numéro de compte', 'req'], ['Intitulé', 'req'], ['Saisie analytique (Oui/Non)', '']], '#1e40af'],
                                        ['tiers', 'Plan tiers', 'Clients, fournisseurs, salariés…', 'indigo', 'fa-users', [['Intitulé', 'req'], ['Compte général (401, 411…)', 'req'], ['N° tiers', 'auto'], ['Type', 'auto']], '#4338ca'],
                                        ['journals', 'Codes journaux', 'Achats, ventes, banque, caisse, OD', 'vert', 'fa-book-open', [['Code journal', 'req'], ['Intitulé', 'req'], ['Type', 'req'], ['Compte de trésorerie', '']], '#047857'],
                                    ] as [$ieType, $ieTitre, $ieSous, $ieCouleur, $ieIcone, $ieColonnes, $ieFond])
                                        <div class="ie-carte">
                                            <div class="ie-carte-tete">
                                                <div class="ie-ic {{ $ieCouleur }}"><i class="fa-solid {{ $ieIcone }}"></i></div>
                                                <div><h5>{{ $ieTitre }}</h5><p class="ie-sous">{{ $ieSous }}</p></div>
                                            </div>
                                            <p class="ie-desc">Colonnes reconnues :</p>
                                            <div class="ie-cols">@foreach($ieColonnes as [$c, $k])<span class="ie-col {{ $k }}">{{ $c }}{{ $k === 'req' ? ' *' : '' }}</span>@endforeach</div>
                                            <form action="{{ route('admin.import.upload') }}" method="POST" enctype="multipart/form-data" class="mt-auto ie-form-import">
                                                @csrf
                                                <input type="hidden" name="type" value="{{ $ieType }}">
                                                <div class="ie-ligne">
                                                    <div><label class="ie-label">Fichier</label><input type="file" name="file" class="form-control" required></div>
                                                    <div><label class="ie-label">Format</label>
                                                        <select name="source" class="form-select ie-source">
                                                            @foreach($ieFormats as $v => $f)<option value="{{ $v }}">{{ $f['libelle'] }}</option>@endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                                <button type="submit" class="ie-btn" style="background:{{ $ieFond }}"><i class="fa-solid fa-upload"></i> Charger et associer les colonnes</button>
                                            </form>
                                        </div>
                                    @endforeach

                                    <div class="ie-carte">
                                        <div class="ie-carte-tete">
                                            <div class="ie-ic ambre"><i class="fa-solid fa-chart-pie"></i></div>
                                            <div><h5>Plan analytique</h5><p class="ie-sous">Axes et sections analytiques</p></div>
                                        </div>
                                        <p class="ie-desc">4 colonnes, dans cet ordre. Import direct (sans étape de mapping). <a href="{{ route('analytique.sections.modele') }}" class="ie-lien"><i class="fa-solid fa-download"></i> Modèle Excel</a></p>
                                        <div class="ie-cols">@foreach(\App\Services\Analytique\PlanAnalytiqueFichier::ENTETES as $c)<span class="ie-col req">{{ $c }}</span>@endforeach</div>
                                        <form action="{{ route('analytique.sections.import') }}" method="POST" enctype="multipart/form-data" class="mt-auto">
                                            @csrf
                                            <div class="ie-ligne">
                                                <div><label class="ie-label">Fichier (.xlsx, .xls, .csv, .txt)</label><input type="file" name="fichier" class="form-control" accept=".xlsx,.xls,.csv,.txt,.prn,.dat" required></div>
                                                <div><label class="ie-label">Axe(s)</label>
                                                    <select name="axe_ids[]" class="form-select" multiple placeholder="Selon le N° plan">
                                                        @foreach($ieAxes as $axe)<option value="{{ $axe->id }}">{{ $axe->code }} - {{ $axe->libelle }}</option>@endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <p class="ie-sous mt-2 mb-0">Sans axe choisi, chaque ligne va dans l'axe de son N° plan (créé s'il n'existe pas) ; avec des axes choisis, chaque section est créée dans chacun.</p>
                                            <button type="submit" class="ie-btn" style="background:#b45309"><i class="fa-solid fa-upload"></i> Importer le plan analytique</button>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            {{-- ===== MOUVEMENTS ===== --}}
                            <div class="tab-pane fade" id="tabMouvements">
                                <form action="{{ route('admin.import.upload') }}" method="POST" enctype="multipart/form-data" class="ie-form-import">
                                    @csrf
                                    <input type="hidden" name="type" value="courant">
                                    <div class="ie-panneau">
                                        <div class="ie-panneau-g">
                                            <h4><span class="ie-num">1</span> Paramètres</h4>
                                            <div class="row g-3 mb-3">
                                                <div class="col-md-6">
                                                    <label class="ie-label">Format du fichier</label>
                                                    <select name="source" class="form-select ie-source">
                                                        @foreach($ieFormats as $v => $f)<option value="{{ $v }}">{{ $f['libelle'] }} — .{{ implode(', .', $f['extensions']) }}</option>@endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="ie-label">Exercice qui reçoit les écritures</label>
                                                    <select name="exercice" class="form-select" required>
                                                        @forelse($ieExercices as $ex)
                                                            <option value="{{ $ex->id }}" @selected((session('current_exercice_id') ?: session('exercice_actif_id')) == $ex->id)>{{ $ex->intitule }} (ouvert)</option>
                                                        @empty
                                                            <option value="">Aucun exercice ouvert : créez-en un</option>
                                                        @endforelse
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="ie-encart bleu">
                                                <strong class="ie-t"><i class="fa-solid fa-wand-magic-sparkles me-1"></i> Format standard reconnu d'office</strong>
                                                Un fichier texte sans en-tête dans l'ordre ci-dessous est associé automatiquement (A, B, C…). Avec un en-tête (Excel, CSV, XML, HTML), les colonnes sont reconnues par leur nom. Le mapping du dernier import est repris s'il a le même nombre de colonnes.
                                                <div class="table-responsive mt-2">
                                                    <table class="ie-tableau">
                                                        <tr><th>A Date</th><th>B N° pièce</th><th>C Journal</th><th>D Référence</th><th>E Compte</th><th>F Libellé</th><th>G Débit</th><th>H Crédit</th><th>I Tiers</th><th>J N° plan ana.</th><th>K N° section</th></tr>
                                                        <tr><td>020126</td><td>110</td><td>ACH</td><td>FN01</td><td>601000</td><td>Achat marchandises</td><td>185609</td><td>0</td><td></td><td>0</td><td></td></tr>
                                                        <tr class="ie-ana"><td>020126</td><td>110</td><td>ACH</td><td>FN01</td><td>601000</td><td>Achat marchandises</td><td>185609</td><td>0</td><td></td><td>1</td><td>MAG01</td></tr>
                                                        <tr><td>020126</td><td>110</td><td>ACH</td><td>FN01</td><td>401000</td><td>Achat marchandises</td><td>0</td><td>185609</td><td>F0012</td><td>0</td><td></td></tr>
                                                    </table>
                                                </div>
                                            </div>

                                            <div class="ie-encart ambre">
                                                <strong class="ie-t"><i class="fa-solid fa-chart-pie me-1"></i> Écritures avec analytique</strong>
                                                La ligne surlignée (N° plan analytique ≠ 0 et N° section) n'est pas une écriture de plus : elle ventile la ligne générale qui la précède, pour son montant. Un fichier peut avoir un « N° section » par plan (K, L, M…) : associez la première, les suivantes sont lues d'elles-mêmes. Les sections doivent exister (carte Plan analytique).
                                            </div>
                                            <div class="ie-encart gris mb-0">
                                                <i class="fa-solid fa-scale-balanced me-1"></i> Chaque pièce doit être équilibrée (débit = crédit). L'aperçu signale les comptes, tiers ou journaux inconnus : vous pouvez les créer sur place avant de valider. Un import validé peut être annulé depuis « Imports en cours ».
                                            </div>
                                        </div>

                                        <div class="ie-panneau-d">
                                            <h4><span class="ie-num">2</span> Fichier</h4>
                                            <label class="ie-label">Sélectionner le fichier</label>
                                            <input type="file" name="file" class="form-control" required style="min-height:52px;padding-top:12px">
                                            <p class="ie-sous mt-2">Dates acceptées : 020126, 02012026, 02/01/2026, 2026-01-02 ou date Excel. Montants : 1500, 1 500, 1500,50.</p>
                                            <button type="submit" class="ie-btn mt-3" style="padding:14px"><i class="fa-solid fa-magnifying-glass-chart"></i> Lancer l'analyse</button>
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
    @include('components.import_instructions')
    <script>
        // Le sélecteur de fichier ne propose que les extensions du format choisi.
        (function () {
            var formats = @json(collect($ieFormats)->map(fn ($f) => $f['extensions']));
            document.querySelectorAll('.ie-form-import').forEach(function (form) {
                var source = form.querySelector('.ie-source');
                var fichier = form.querySelector('input[type=file]');
                if (!source || !fichier) return;
                function maj() { fichier.accept = (formats[source.value] || []).map(function (e) { return '.' + e; }).join(','); }
                source.addEventListener('change', maj);
                maj();
            });
        })();
    </script>
</body>
</html>
