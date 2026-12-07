<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact">

@include('components.head')

<style>
    .bg-slate-50\/50 { background-color: rgb(248 250 252 / 0.5); }
    .text-gradient {
        background: linear-gradient(135deg, #1e40af 0%, #1e3a8a 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    .glass-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
    }
    .btn-action { transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1); }
    .btn-action:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(30, 64, 175, 0.2);
    }
    .table-row { transition: background-color 0.2s; }
    .table-row:hover { background-color: #f1f5f9; }

    /* Premium Modal Styles */
    .premium-modal-content {
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(15px);
        border: 1px solid rgba(255, 255, 255, 1);
        border-radius: 20px;
        box-shadow: 0 20px 30px -10px rgba(0, 0, 0, 0.1);
        font-family: 'Plus Jakarta Sans', sans-serif !important;
        max-width: 450px;
        margin: auto;
        padding: 1.5rem !important;
    }
    .input-field-premium {
        transition: all 0.2s ease;
        border: 2px solid #f1f5f9 !important;
        background-color: #f8fafc !important;
        border-radius: 12px !important;
        padding: 0.75rem 1rem !important;
        font-size: 0.85rem !important;
        font-weight: 500 !important;
        width: 100%;
    }
    .input-field-premium:focus {
        border-color: #1e40af !important;
        background-color: #ffffff !important;
        outline: none !important;
    }
    .input-label-premium {
        font-size: 0.75rem !important;
        font-weight: 700 !important;
        color: #64748b !important;
        text-transform: uppercase !important;
        margin-bottom: 0.5rem !important;
        display: block !important;
    }
    .btn-save-premium {
        padding: 0.75rem 1rem !important;
        border-radius: 12px !important;
        background-color: #1e40af !important;
        color: white !important;
        font-weight: 700 !important;
        width: 100%;
        border: none !important;
    }
    .axes-choix {
        max-height: 320px; overflow-y: auto;
        border: 2px solid #f1f5f9; background: #f8fafc; border-radius: 12px; padding: .35rem;
    }
    .axe-option {
        display: flex; align-items: center; gap: .6rem; padding: .5rem .6rem;
        border-radius: 8px; cursor: pointer; margin: 0; font-size: .85rem;
    }
    .axe-option:hover { background: #eef2ff; }
    .axe-option input { width: 16px; height: 16px; accent-color: #1e40af; }
    .axe-option-nom { font-weight: 600; color: #334155; flex: 1; }
    .axe-ligne { border-radius: 10px; padding: .1rem 0; }
    .axe-ligne.coche { background: #eef2ff; }
    .axe-codes { display: none; grid-template-columns: 1fr 1fr; gap: .5rem; padding: 0 .6rem .55rem 2.2rem; }
    .axe-ligne.coche .axe-codes { display: grid; }
    .axe-mini { display: block; margin: 0; font-size: .65rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #64748b; }
    .axe-mini input { margin-top: 2px; }
    .axe-codes .input-field-premium { padding: .45rem .7rem !important; font-size: .82rem !important; background: #fff !important; }
    .axe-option-code { font-family: monospace; font-size: .75rem; color: #1e40af; background: #e0e7ff; padding: 1px 6px; border-radius: 4px; }
    .btn-cancel-premium {
        padding: 0.75rem 1rem !important;
        border-radius: 12px !important;
        color: #94a3b8 !important;
        font-weight: 700 !important;
        background: transparent !important;
        width: 100%;
        border: none !important;
    }
</style>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            @include('components.sidebar')

            <div class="layout-page">
                @include('components.header', ['page_title' => 'Sections <span class="text-gradient">Analytiques</span>'])

                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y">
                        
                        <!-- Notifications -->
                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                                {{ session('success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        @endif
                        @if (session('erreurs_import'))
                            <div class="alert alert-warning mb-4">
                                <strong>Lignes non importées :</strong>
                                <ul class="mb-0 mt-1" style="font-size:.85rem;">
                                    @foreach (session('erreurs_import') as $erreurImport)
                                        <li>{{ $erreurImport }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                                {{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        @endif

                        <!-- Filter Bar -->
                        <div class="glass-card p-6 mb-8">
                            <form action="{{ route('analytique.sections.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                                <div>
                                    <label class="input-label-premium">Filtrer par Axe</label>
                                    <select name="axe_id" class="input-field-premium" onchange="this.form.submit()">
                                        <option value="">Tous les axes</option>
                                        @foreach ($axes as $axe)
                                            <option value="{{ $axe->id }}" {{ request('axe_id') == $axe->id ? 'selected' : '' }}>
                                                {{ $axe->libelle }} ({{ $axe->code }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <button type="submit" class="btn-action px-4 py-2.5 bg-white border border-slate-200 rounded-lg text-slate-700 font-semibold text-sm w-full">
                                        <i class="fas fa-filter text-blue-600 mr-2"></i>Filtrer
                                    </button>
                                </div>
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('analytique.sections.export', array_filter(['axe_id' => request('axe_id')])) }}"
                                        class="btn-action flex items-center gap-2 px-3 py-2.5 bg-white border border-slate-200 rounded-lg text-slate-700 font-semibold text-sm">
                                        <i class="fas fa-file-export text-emerald-600"></i>Exporter
                                    </a>
                                    <button type="button" data-bs-toggle="modal" data-bs-target="#modalImportSections"
                                        class="btn-action flex items-center gap-2 px-3 py-2.5 bg-white border border-slate-200 rounded-lg text-slate-700 font-semibold text-sm">
                                        <i class="fas fa-file-import text-blue-600"></i>Importer
                                    </button>
                                    <button type="button" data-bs-toggle="modal" data-bs-target="#modalCreateSection"
                                        class="btn-action flex items-center justify-center gap-2 px-4 py-2.5 text-white rounded-lg font-semibold text-sm border-0 shadow-md hover:opacity-90 transition-all max-w-max"
                                        style="background-color: #1e40af !important; color: white !important;">
                                        <i class="fas fa-plus"></i>
                                        Nouvelle Section
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Table Card -->
                        <div class="glass-card overflow-hidden">
                            <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center">
                                <h3 class="text-lg font-bold text-slate-800 mb-0">Liste des sections</h3>
                                <span class="badge bg-blue-50 text-blue-700 border-blue-100 px-3 py-1 font-bold">{{ $totalSections }} sections</span>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="bg-slate-50/50 border-b border-slate-100">
                                            <th class="px-8 py-5 text-sm font-bold text-slate-500 uppercase tracking-wider">Nom de l'Axe</th>
                                            <th class="px-8 py-5 text-sm font-bold text-slate-500 uppercase tracking-wider">Type d'Axe</th>
                                            <th class="px-8 py-5 text-sm font-bold text-slate-500 uppercase tracking-wider">Code Section</th>
                                            <th class="px-8 py-5 text-sm font-bold text-slate-500 uppercase tracking-wider">Abrégé</th>
                                            <th class="px-8 py-5 text-sm font-bold text-slate-500 uppercase tracking-wider">Nom de la Section</th>
                                            <th class="px-8 py-5 text-sm font-bold text-slate-500 uppercase tracking-wider text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-50">
                                        @foreach ($sections as $section)
                                        <tr class="table-row">
                                            <td class="px-8 py-6">
                                                <span class="badge bg-blue-50 text-blue-700 border border-blue-100">{{ $section->axe->libelle }}</span>
                                            </td>
                                            <td class="px-8 py-6 text-sm text-slate-600 font-semibold">
                                                {{ ucfirst($section->axe->type) }}
                                            </td>
                                            <td class="px-8 py-6">
                                                <span class="font-mono font-bold text-blue-700">{{ $section->code }}</span>
                                            </td>
                                            <td class="px-8 py-6 text-sm text-slate-500">{{ $section->abrege ?: '—' }}</td>
                                            <td class="px-8 py-6">
                                                <span class="font-medium text-slate-800">{{ $section->libelle }}</span>
                                            </td>
                                            <td class="px-8 py-6 text-right">
                                                <div class="flex justify-end gap-2">
                                                    <button onclick="editSection({{ $section->json_data }})" class="p-2 text-slate-400 hover:text-blue-600 transition">
                                                        <i class="fas fa-edit text-lg"></i>
                                                    </button>
                                                    <button onclick="confirmDelete({{ $section->id }}, '{{ $section->libelle }}')" class="p-2 text-slate-400 hover:text-red-600 transition">
                                                        <i class="fas fa-trash text-lg"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        @endforeach
                                        @if($sections->isEmpty())
                                        <tr>
                                            <td colspan="6" class="text-center py-12">
                                                <div class="flex flex-col items-center">
                                                    <i class="fa-solid fa-folder-open text-slate-200 text-5xl mb-4"></i>
                                                    <p class="text-slate-400 font-medium">Aucune section trouvée.</p>
                                                </div>
                                            </td>
                                        </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Create -->
    <div class="modal fade" id="modalCreateSection" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('analytique.sections.store') }}" method="POST" class="w-full">
                @csrf
                <div class="modal-content premium-modal-content">
                    <div class="text-center mb-6">
                        <h1 class="text-xl font-extrabold text-slate-900">Nouvelle <span class="text-blue-600">Section</span></h1>
                        <div class="h-1 w-8 bg-blue-700 mx-auto mt-2 rounded-full"></div>
                    </div>
                    <div class="space-y-4">
                        <div>
                            <div class="flex items-center justify-between">
                                <label class="input-label-premium">Axes analytiques</label>
                                <button type="button" class="text-xs font-bold text-blue-700" onclick="toutCocherAxes()">Tout cocher</button>
                            </div>
                            <div class="axes-choix" id="axesChoix">
                                @forelse ($axes as $axe)
                                    @php $coche = request('axe_id') == $axe->id || old("sections.{$axe->id}"); @endphp
                                    <div class="axe-ligne {{ $coche ? 'coche' : '' }}">
                                        <label class="axe-option">
                                            <input type="checkbox" class="axe-case" value="{{ $axe->id }}" {{ $coche ? 'checked' : '' }}>
                                            <span class="axe-option-nom">{{ $axe->libelle }}</span>
                                            <span class="axe-option-code">{{ $axe->code }}</span>
                                        </label>
                                        <div class="axe-codes">
                                            <label class="axe-mini">Code<input type="text" name="sections[{{ $axe->id }}][code]" class="input-field-premium" placeholder="Code (ex : {{ $axe->code }}-01)" maxlength="20" value="{{ old("sections.{$axe->id}.code") }}" {{ $coche ? '' : 'disabled' }}></label>
                                            <label class="axe-mini">Abrégé<input type="text" name="sections[{{ $axe->id }}][abrege]" class="input-field-premium" placeholder="Abrégé" maxlength="50" value="{{ old("sections.{$axe->id}.abrege") }}" {{ $coche ? '' : 'disabled' }}></label>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-sm text-slate-400 m-0">Aucun axe : créez d'abord un axe analytique.</p>
                                @endforelse
                            </div>
                            <p class="text-xs text-slate-400 mt-1 mb-0">Cochez un ou plusieurs axes, puis donnez à chacun son code et son abrégé : un code ne peut servir qu'à une seule section du dossier.</p>
                        </div>
                        <div>
                            <label class="input-label-premium">Nom de la Section</label>
                            <input type="text" name="libelle" class="input-field-premium" placeholder="Ex: Département Nord" value="{{ old('libelle') }}" required>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4 pt-8">
                        <button type="button" class="btn-cancel-premium" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn-save-premium">Enregistrer</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Import -->
    <div class="modal fade" id="modalImportSections" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('analytique.sections.import') }}" method="POST" enctype="multipart/form-data" class="w-full">
                @csrf
                <div class="modal-content premium-modal-content">
                    <div class="text-center mb-6">
                        <h1 class="text-xl font-extrabold text-slate-900">Importer le <span class="text-blue-600">plan analytique</span></h1>
                        <div class="h-1 w-8 bg-blue-700 mx-auto mt-2 rounded-full"></div>
                    </div>
                    <div class="space-y-4">
                        <div>
                            <label class="input-label-premium">Axe de destination</label>
                            <select name="axe_id" class="input-field-premium">
                                <option value="">Celui indiqué dans le fichier (colonne A)</option>
                                @foreach ($axes as $axe)
                                    <option value="{{ $axe->id }}" {{ request('axe_id') == $axe->id ? 'selected' : '' }}>{{ $axe->libelle }} ({{ $axe->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="input-label-premium">Fichier (.xlsx, .xls, .csv)</label>
                            <input type="file" name="fichier" accept=".xlsx,.xls,.csv" class="input-field-premium" required>
                        </div>
                        <div class="p-3 rounded-xl" style="background:#eff6ff;font-size:.78rem;color:#1e3a8a;">
                            <strong>4 colonnes, dans cet ordre :</strong>
                            <table class="w-full mt-2" style="font-size:.75rem;">
                                <tr><td class="font-mono font-bold pr-2">A</td><td>N° plan analytique (code de l'axe — vide = l'axe choisi ci-dessus)</td></tr>
                                <tr><td class="font-mono font-bold pr-2">B</td><td>Abrégé</td></tr>
                                <tr><td class="font-mono font-bold pr-2">C</td><td>Intitulé</td></tr>
                                <tr><td class="font-mono font-bold pr-2">D</td><td>N° compte analytique (lettres ou chiffres)</td></tr>
                            </table>
                            <div class="mt-2">Une section déjà présente (même code dans le même axe) est mise à jour. Les codes chiffrés se reconnaissent même si Excel a retiré les zéros (0101 = 101).</div>
                            <a href="{{ route('analytique.sections.modele') }}" class="font-bold text-blue-700 d-inline-block mt-2"><i class="fas fa-download me-1"></i>Télécharger le modèle</a>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4 pt-8">
                        <button type="button" class="btn-cancel-premium" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn-save-premium">Importer</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit -->
    <div class="modal fade" id="modalEditSection" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="editForm" method="POST" class="w-full">
                @csrf
                @method('PUT')
                <div class="modal-content premium-modal-content">
                    <div class="text-center mb-6">
                        <h1 class="text-xl font-extrabold text-slate-900">Modifier la <span class="text-blue-600">Section</span></h1>
                        <div class="h-1 w-8 bg-blue-700 mx-auto mt-2 rounded-full"></div>
                    </div>
                    <div class="space-y-4">
                        <div>
                            <label class="input-label-premium">Axe Analytique</label>
                            <select id="edit_axe_id" name="axe_id" class="input-field-premium" required>
                                @foreach ($axes as $axe)
                                    <option value="{{ $axe->id }}">{{ $axe->libelle }} ({{ $axe->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="input-label-premium">Code Section</label>
                            <input type="text" id="edit_code" name="code" class="input-field-premium" required>
                        </div>
                        <div>
                            <label class="input-label-premium">Abrégé</label>
                            <input type="text" id="edit_abrege" name="abrege" class="input-field-premium" maxlength="50">
                        </div>
                        <div>
                            <label class="input-label-premium">Nom de la Section</label>
                            <input type="text" id="edit_libelle" name="libelle" class="input-field-premium" required>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4 pt-8">
                        <button type="button" class="btn-cancel-premium" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn-save-premium">Mettre à jour</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Delete -->
    <div class="modal fade" id="modalDeleteSection" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content premium-modal-content">
                <div class="text-center mb-6">
                    <div class="w-12 h-12 bg-red-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-trash-alt text-red-600 text-xl"></i>
                    </div>
                    <h1 class="text-xl font-extrabold text-slate-900">Supprimer la <span class="text-red-600">Section</span></h1>
                </div>
                <p class="text-center text-slate-500 font-medium mb-8">
                    Êtes-vous sûr de vouloir supprimer la section <span id="deleteSectionName" class="text-slate-900 font-bold"></span> ?
                </p>
                <form id="deleteForm" method="POST" class="grid grid-cols-2 gap-4">
                    @csrf
                    @method('DELETE')
                    <button type="button" class="btn-cancel-premium" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn-save-premium !bg-red-600">Supprimer</button>
                </form>
            </div>
        </div>
    </div>

    @include('components.footer')

    <script>
        window.editSection = function(section) {
            $('#edit_axe_id').val(section.axe_id);
            $('#edit_code').val(section.code);
            $('#edit_abrege').val(section.abrege || '');
            $('#edit_libelle').val(section.libelle);
            $('#editForm').attr('action', `/analytique/sections/${section.id}`);
            new bootstrap.Modal(document.getElementById('modalEditSection')).show();
        };

        function basculerAxe(caseAxe) {
            const ligne = caseAxe.closest('.axe-ligne');
            ligne.classList.toggle('coche', caseAxe.checked);
            ligne.querySelectorAll('.axe-codes input').forEach(champ => {
                champ.disabled = !caseAxe.checked;
                champ.required = caseAxe.checked && champ.name.endsWith('[code]');
            });
            if (caseAxe.checked) ligne.querySelector('.axe-codes input').focus();
        }
        document.querySelectorAll('#axesChoix .axe-case').forEach(c => {
            c.addEventListener('change', () => basculerAxe(c));
            if (c.checked) basculerAxe(c);
        });

        window.toutCocherAxes = function() {
            const cases = document.querySelectorAll('#axesChoix .axe-case');
            const tout = Array.from(cases).every(c => c.checked);
            cases.forEach(c => { c.checked = !tout; basculerAxe(c); });
        };

        document.querySelector('#modalCreateSection form').addEventListener('submit', function (e) {
            if (!this.querySelector('.axe-case:checked')) {
                e.preventDefault();
                alert('Cochez au moins un axe.');
                return;
            }
            const vus = {};
            for (const champ of this.querySelectorAll('.axe-codes input[name$="[code]"]:not(:disabled)')) {
                const cle = champ.value.trim().toUpperCase().replace(/\s+/g, '').replace(/^0+(?=\d)/, '');
                if (vus[cle]) {
                    e.preventDefault();
                    alert('Le code « ' + champ.value + ' » est donné à deux axes : chaque axe doit avoir son propre code.');
                    champ.focus();
                    return;
                }
                vus[cle] = true;
            }
        });

        @if ($errors->any() || old('sections'))
            new bootstrap.Modal(document.getElementById('modalCreateSection')).show();
        @endif

        window.confirmDelete = function(id, name) {
            $('#deleteSectionName').text(name);
            $('#deleteForm').attr('action', `/analytique/sections/${id}`);
            new bootstrap.Modal(document.getElementById('modalDeleteSection')).show();
        };
    </script>
</body>
</html>
