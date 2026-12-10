<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact">

@include('components.head')
@include('analytique.partials.config_style')
@php $anCouleurs = ['#2563eb', '#7c3aed', '#059669', '#d97706', '#db2777', '#0891b2', '#4f46e5', '#65a30d']; @endphp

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
    .saisie-libre { display: inline-flex; align-items: center; gap: .3rem; margin: 0; font-size: .7rem; font-weight: 700; color: #1e40af; cursor: pointer; }
    .saisie-libre input { width: 14px; height: 14px; accent-color: #1e40af; }
    #choixCompte .select2-container .select2-selection { min-height: 46px; border-radius: 12px; border: 2px solid #f1f5f9; background: #f8fafc; display: flex; align-items: center; }
    .identifiants { display: flex; flex-wrap: wrap; gap: .35rem; min-height: 0; }
    .identifiants:empty { display: none; }
    .identifiants .ident { font-family: monospace; font-size: .75rem; font-weight: 700; color: #1e40af; background: #e0e7ff; padding: 3px 8px; border-radius: 6px; }
    .identifiants .ident-titre { font-size: .72rem; color: #64748b; width: 100%; }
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

                        <div class="an-hero">
                            <div class="an-hero-ic"><i class="fa-solid fa-shapes"></i></div>
                            <div class="an-hero-txt">
                                <h2>Sections analytiques</h2>
                                <p>Les sections sont les « cases » d'un axe (Agence Nord, Chantier A…) sur lesquelles on ventile une charge ou un produit. Une section se reconnaît à son axe et à son numéro : « 1 / BOUTI » et « 2 / BOUTI » sont deux sections.</p>
                            </div>
                            <div class="an-hero-actions">
                                <button type="button" data-bs-toggle="modal" data-bs-target="#modalCreateSection" class="an-btn-blanc"><i class="fas fa-plus"></i> Nouvelle section</button>
                                <button type="button" data-bs-toggle="modal" data-bs-target="#modalImportSections" class="an-btn-verre"><i class="fas fa-file-import"></i> Importer</button>
                                <a href="{{ route('analytique.sections.export', array_filter(['axe_id' => request('axe_id')])) }}" class="an-btn-verre"><i class="fas fa-file-export"></i> Exporter</a>
                            </div>
                        </div>

                        @php $anParAxe = $sections->sortBy(fn ($s) => [($s->axe->code ?? ''), $s->code])->groupBy('axe_id'); $anOrdreAxes = $axes->pluck('id')->values(); @endphp

                        <div class="an-carte">
                            <div class="an-carte-tete">
                                <div>
                                    <h5>Liste des sections</h5>
                                    <div class="an-sous">{{ $totalSections }} section{{ $totalSections > 1 ? 's' : '' }} dans {{ $anParAxe->count() }} axe{{ $anParAxe->count() > 1 ? 's' : '' }}</div>
                                </div>
                                <form action="{{ route('analytique.sections.index') }}" method="GET" class="ms-auto d-flex gap-2 align-items-center flex-wrap">
                                    <select name="axe_id" class="form-select form-select-sm" style="min-width:220px;border-radius:10px" onchange="this.form.submit()">
                                        <option value="">Tous les axes</option>
                                        @foreach ($axes as $axe)
                                            <option value="{{ $axe->id }}" {{ request('axe_id') == $axe->id ? 'selected' : '' }}>{{ $axe->code }} — {{ $axe->libelle }}</option>
                                        @endforeach
                                    </select>
                                    <input type="search" id="anRecherche" class="form-control form-control-sm" style="min-width:220px;border-radius:10px" placeholder="Rechercher un n°, un abrégé, un intitulé…">
                                </form>
                            </div>
                            <div class="table-responsive">
                                <table class="an-table" id="anTableSections">
                                    <thead>
                                        <tr>
                                            <th>N° plan / N° compte</th>
                                            <th>Abrégé</th>
                                            <th>Intitulé de la section</th>
                                            <th>Axe</th>
                                            <th>Type d'axe</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($anParAxe as $axeId => $lot)
                                            @php $axeL = $lot->first()->axe; $couleur = $anCouleurs[max(0, $anOrdreAxes->search($axeId)) % count($anCouleurs)]; @endphp
                                            <tr class="an-groupe">
                                                <td colspan="6">
                                                    <span class="an-axe" style="background: {{ $couleur }}"><i class="fa-solid fa-layer-group"></i> {{ $axeL->code ?? '?' }} · {{ $axeL->libelle ?? 'Axe supprimé' }}</span>
                                                    <span class="an-muet small ms-2">{{ ucfirst($axeL->type ?? '') }} — {{ $lot->count() }} section{{ $lot->count() > 1 ? 's' : '' }}</span>
                                                </td>
                                            </tr>
                                            @foreach ($lot as $section)
                                                <tr class="an-ligne" data-texte="{{ mb_strtolower(($section->axe->code ?? '') . ' ' . $section->code . ' ' . $section->abrege . ' ' . $section->libelle . ' ' . ($section->axe->libelle ?? '')) }}">
                                                    <td><span class="an-code"><span style="opacity:.55">{{ $section->axe->code ?? '?' }} /</span> {{ $section->code }}</span></td>
                                                    <td>{!! $section->abrege ? e($section->abrege) : '<span class="an-muet">—</span>' !!}</td>
                                                    <td class="fw-semibold" style="color:#0f172a">{{ $section->libelle }}</td>
                                                    <td><span style="display:inline-block;width:9px;height:9px;border-radius:50%;background:{{ $couleur }};margin-right:6px"></span>{{ $section->axe->libelle ?? '' }}</td>
                                                    <td><span class="an-type">{{ ucfirst($section->axe->type ?? '') }}</span></td>
                                                    <td class="text-end">
                                                        <div class="an-actions">
                                                            <button type="button" onclick="editSection({{ $section->json_data }})" class="an-ico-btn" title="Modifier"><i class="fas fa-pen"></i></button>
                                                            <button type="button" onclick="confirmDelete({{ $section->id }}, @js($section->libelle))" class="an-ico-btn rouge" title="Supprimer"><i class="fas fa-trash"></i></button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @endforeach
                                        @if($sections->isEmpty())
                                            <tr><td colspan="6"><div class="an-vide"><i class="fa-solid fa-folder-open"></i>Aucune section. Créez-en une ou importez le plan analytique.</div></td></tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <script>
                            document.getElementById('anRecherche')?.addEventListener('input', function () {
                                var q = this.value.trim().toLowerCase();
                                document.querySelectorAll('#anTableSections tr.an-ligne').forEach(function (tr) {
                                    tr.style.display = !q || tr.dataset.texte.indexOf(q) !== -1 ? '' : 'none';
                                });
                                document.querySelectorAll('#anTableSections tr.an-groupe').forEach(function (g) {
                                    var n = g.nextElementSibling, visible = false;
                                    while (n && n.classList.contains('an-ligne')) { if (n.style.display !== 'none') visible = true; n = n.nextElementSibling; }
                                    g.style.display = visible ? '' : 'none';
                                });
                            });
                        </script>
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
                                    <label class="axe-option">
                                        <input type="checkbox" name="axe_ids[]" class="axe-case" value="{{ $axe->id }}" data-plan="{{ $axe->code }}"
                                            {{ request('axe_id') == $axe->id || in_array($axe->id, (array) old('axe_ids', [])) ? 'checked' : '' }}>
                                        <span class="axe-option-nom">{{ $axe->libelle }}</span>
                                        <span class="axe-option-code" title="N° plan analytique">{{ $axe->code }}</span>
                                    </label>
                                @empty
                                    <p class="text-sm text-slate-400 m-0">Aucun axe : créez d'abord un axe analytique.</p>
                                @endforelse
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <div class="flex items-center justify-between">
                                    <label class="input-label-premium">N° compte analytique</label>
                                    <label class="saisie-libre" title="Saisir un numéro qui n'est pas dans la liste">
                                        <input type="checkbox" id="saisieLibre" {{ old('code_libre') ? 'checked' : '' }}> Saisie libre
                                    </label>
                                </div>
                                <div id="choixCompte">
                                    <select id="listeComptes" class="select2-enable" placeholder="Choisir dans le plan comptable">
                                        <option value=""></option>
                                        <optgroup label="Plan comptable">
                                            @foreach ($comptes as $compte)
                                                <option value="{{ $compte->numero_de_compte }}" data-intitule="{{ $compte->intitule }}"
                                                    {{ old('code') === $compte->numero_de_compte ? 'selected' : '' }}>{{ $compte->numero_de_compte }} - {{ $compte->intitule }}</option>
                                            @endforeach
                                        </optgroup>
                                        @if ($numerosLibres->isNotEmpty())
                                            <optgroup label="Numéros déjà saisis">
                                                @foreach ($numerosLibres as $libre)
                                                    <option value="{{ $libre->code }}" data-intitule="{{ $libre->libelle }}"
                                                        {{ old('code') === $libre->code ? 'selected' : '' }}>{{ $libre->code }} - {{ $libre->libelle }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endif
                                    </select>
                                </div>
                                <input type="text" id="nouveauCode" class="input-field-premium" placeholder="Ex : BOUTI" maxlength="20" value="{{ old('code') }}" style="display:none">
                                <input type="hidden" name="code" id="codeChoisi" value="{{ old('code') }}">
                                <input type="hidden" name="code_libre" id="codeLibre" value="{{ old('code_libre') }}">
                            </div>
                            <div>
                                <label class="input-label-premium">Abrégé</label>
                                <input type="text" name="abrege" class="input-field-premium" placeholder="Ex : Boutique" maxlength="50" value="{{ old('abrege') }}">
                            </div>
                        </div>
                        <div class="identifiants" id="identifiants"></div>
                        <div>
                            <label class="input-label-premium">Nom de la Section</label>
                            <input type="text" name="libelle" class="input-field-premium" placeholder="Ex : Boutique" value="{{ old('libelle') }}" required>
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
                            <label class="input-label-premium">Axe(s) de destination</label>
                            <select name="axe_ids[]" class="select2-enable" multiple placeholder="Selon le fichier (N° plan analytique)">
                                @foreach ($axes as $axe)
                                    <option value="{{ $axe->id }}" {{ request('axe_id') == $axe->id ? 'selected' : '' }}>{{ $axe->code }} - {{ $axe->libelle }}</option>
                                @endforeach
                            </select>
                            <p class="text-xs text-slate-400 mt-1 mb-0">Aucun axe : chaque ligne va dans l'axe de son N° plan. Un ou plusieurs axes : chaque section du fichier est créée dans chacun.</p>
                        </div>
                        <div>
                            <label class="input-label-premium">Fichier (.xlsx, .xls, .csv ou texte .txt)</label>
                            <input type="file" name="fichier" accept=".xlsx,.xls,.csv,.txt" class="input-field-premium" required>
                        </div>
                        <div class="p-3 rounded-xl" style="background:#eff6ff;font-size:.78rem;color:#1e3a8a;">
                            <strong>4 colonnes, dans cet ordre :</strong>
                            <table class="w-full mt-2" style="font-size:.75rem;">
                                <tr><td class="font-mono font-bold pr-2">A</td><td>N° plan analytique (= code de l'axe)</td></tr>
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
                            <label class="input-label-premium">N° compte analytique</label>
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

        // N° compte analytique : choisi dans le plan comptable, ou saisi
        // librement quand la case « Saisie libre » est cochée.
        function codeCourant() {
            return document.getElementById('saisieLibre').checked
                ? document.getElementById('nouveauCode').value.trim()
                : (document.getElementById('listeComptes').value || '');
        }
        function basculerSaisie() {
            const libre = document.getElementById('saisieLibre').checked;
            document.getElementById('choixCompte').style.display = libre ? 'none' : '';
            const champ = document.getElementById('nouveauCode');
            champ.style.display = libre ? '' : 'none';
            document.getElementById('codeLibre').value = libre ? '1' : '';
            if (libre) champ.focus();
            majIdentifiants();
        }
        document.getElementById('saisieLibre').addEventListener('change', basculerSaisie);
        $('#listeComptes').on('change', function () {
            const option = this.selectedOptions[0];
            const intitule = option ? option.dataset.intitule : '';
            const nom = document.querySelector('#modalCreateSection input[name=libelle]');
            if (intitule && !nom.value.trim()) nom.value = intitule;
            majIdentifiants();
        });

        // Aperçu des sections créées : N° plan / N° compte, comme dans Sage.
        function majIdentifiants() {
            const code = codeCourant() || '…';
            document.getElementById('codeChoisi').value = codeCourant();
            const cases = Array.from(document.querySelectorAll('#axesChoix .axe-case:checked'));
            const zone = document.getElementById('identifiants');
            zone.innerHTML = cases.length
                ? '<span class="ident-titre">Sections créées (N° plan / N° compte) :</span>' +
                  cases.map(c => '<span class="ident">' + c.dataset.plan + ' / ' + code.replace(/</g, '&lt;') + '</span>').join('')
                : '';
        }
        document.querySelectorAll('#axesChoix .axe-case').forEach(c => c.addEventListener('change', majIdentifiants));
        document.getElementById('nouveauCode').addEventListener('input', majIdentifiants);
        basculerSaisie();

        window.toutCocherAxes = function() {
            const cases = document.querySelectorAll('#axesChoix .axe-case');
            const tout = Array.from(cases).every(c => c.checked);
            cases.forEach(c => c.checked = !tout);
            majIdentifiants();
        };

        document.querySelector('#modalCreateSection form').addEventListener('submit', function (e) {
            document.getElementById('codeChoisi').value = codeCourant();
            if (!this.querySelector('.axe-case:checked')) {
                e.preventDefault();
                alert('Cochez au moins un axe.');
            } else if (!codeCourant()) {
                e.preventDefault();
                alert('Choisissez le N° compte analytique, ou cochez « Saisie libre » pour le taper.');
            }
        });

        @if ($errors->any() || old('axe_ids'))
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
