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
                @include('components.header', ['page_title' => 'Axes <span class="text-gradient">Analytiques</span>'])

                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y">
                        
                        <!-- Notifications -->
                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                                {{ session('success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        @endif
                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                                {{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                            </div>
                        @endif

                        <div class="an-hero">
                            <div class="an-hero-ic"><i class="fa-solid fa-layer-group"></i></div>
                            <div class="an-hero-txt">
                                <h2>Axes analytiques</h2>
                                <p>Un axe est une façon d'analyser vos charges et produits : par agence, par projet, par département… Chaque axe regroupe des sections (Agence Nord, Chantier A…). Le code de l'axe est le « N° plan analytique » des fichiers d'import.</p>
                            </div>
                            <div class="an-hero-actions">
                                <button type="button" data-bs-toggle="modal" data-bs-target="#modalCreateAxe" class="an-btn-blanc"><i class="fas fa-plus"></i> Nouvel axe</button>
                                <a href="{{ route('analytique.sections.index') }}" class="an-btn-verre"><i class="fa-solid fa-shapes"></i> Sections</a>
                            </div>
                        </div>

                        <div class="an-kpis">
                            <div class="an-kpi"><div class="an-kpi-ic" style="background:#eff6ff;color:#1d4ed8"><i class="fa-solid fa-layer-group"></i></div><div><div class="an-kpi-lbl">Axes</div><div class="an-kpi-val">{{ $totalAxes }}</div></div></div>
                            <div class="an-kpi"><div class="an-kpi-ic" style="background:#eef2ff;color:#4338ca"><i class="fa-solid fa-shapes"></i></div><div><div class="an-kpi-lbl">Sections</div><div class="an-kpi-val">{{ $totalSections }}</div></div></div>
                            <div class="an-kpi"><div class="an-kpi-ic" style="background:#ecfdf5;color:#047857"><i class="fa-solid fa-tags"></i></div><div><div class="an-kpi-lbl">Types d'axe</div><div class="an-kpi-val">{{ $axes->pluck('type')->filter()->map(fn ($t) => ucfirst(strtolower($t)))->unique()->count() }}</div></div></div>
                        </div>

                        @if($axes->isEmpty())
                            <div class="an-carte an-vide"><i class="fa-solid fa-layer-group"></i>Aucun axe pour l'instant. Créez-en un, ou importez le plan analytique (Import / Export › Importation de données › Plan analytique).</div>
                        @else
                            <div class="an-axes-grille">
                                @foreach ($axes as $i => $axe)
                                    @php $anSections = $axe->sections()->orderBy('code')->get(['code', 'libelle']); @endphp
                                    <div class="an-axe-carte" style="--an-c: {{ $anCouleurs[$i % count($anCouleurs)] }}">
                                        <div class="d-flex align-items-start justify-content-between gap-2">
                                            <div>
                                                <span class="an-code">{{ $axe->code }}</span>
                                                <h6 class="mt-2">{{ $axe->libelle }}</h6>
                                            </div>
                                            <div class="an-actions">
                                                <button type="button" onclick="editAxe({{ $axe->json_data }})" class="an-ico-btn" title="Modifier"><i class="fas fa-pen"></i></button>
                                                <button type="button" onclick="confirmDelete({{ $axe->id }}, @js($axe->libelle))" class="an-ico-btn rouge" title="Supprimer"><i class="fas fa-trash"></i></button>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <span class="an-type"><i class="fa-solid fa-tag me-1"></i>{{ ucfirst($axe->type ?: 'Divers') }}</span>
                                            <span class="an-pastille">{{ $anSections->count() }} section{{ $anSections->count() > 1 ? 's' : '' }}</span>
                                        </div>
                                        <div class="an-chips">
                                            @forelse($anSections->take(8) as $s)
                                                <span class="an-chip" title="{{ $s->libelle }}">{{ $s->code }} · {{ \Illuminate\Support\Str::limit($s->libelle, 18) }}</span>
                                            @empty
                                                <span class="an-muet small">Aucune section dans cet axe.</span>
                                            @endforelse
                                            @if($anSections->count() > 8)<span class="an-chip">+{{ $anSections->count() - 8 }}</span>@endif
                                        </div>
                                        <a href="{{ route('analytique.sections.index', ['axe_id' => $axe->id]) }}" class="mt-auto small fw-bold text-decoration-none" style="color:#1d4ed8">Voir les sections de l'axe <i class="fa-solid fa-arrow-right ms-1"></i></a>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Create -->
    <div class="modal fade" id="modalCreateAxe" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('analytique.axes.store') }}" method="POST" class="w-full">
                @csrf
                <div class="modal-content premium-modal-content">
                    <div class="text-center mb-6">
                        <h1 class="text-xl font-extrabold text-slate-900">Nouvel <span class="text-blue-600">Axe</span></h1>
                        <div class="h-1 w-8 bg-blue-700 mx-auto mt-2 rounded-full"></div>
                    </div>
                    <div class="space-y-4">
                        <div>
                            <label class="input-label-premium">Code</label>
                            <input type="text" name="code" class="input-field-premium" placeholder="Ex: PROJ" required>
                        </div>
                        <div>
                            <label class="input-label-premium">Nom</label>
                            <input type="text" name="libelle" class="input-field-premium" placeholder="Ex: Par Projet" required>
                        </div>
                        <div>
                            <label class="input-label-premium">Type</label>
                            <select name="type" id="create_type_select" class="input-field-premium" onchange="toggleCustomTypeInput(this, 'create_custom_type_container')">
                                @foreach($types as $typeOpt)
                                    <option value="{{ $typeOpt }}">{{ $typeOpt }}</option>
                                @endforeach
                                <option value="custom">+ Créer un nouveau type...</option>
                            </select>
                        </div>
                        <div id="create_custom_type_container" class="d-none mt-2">
                            <label class="input-label-premium">Saisir le nouveau type</label>
                            <input type="text" name="custom_type" class="input-field-premium" placeholder="Ex: Activité">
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

    <!-- Modal Edit -->
    <div class="modal fade" id="modalEditAxe" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form id="editForm" method="POST" class="w-full">
                @csrf
                @method('PUT')
                <div class="modal-content premium-modal-content">
                    <div class="text-center mb-6">
                        <h1 class="text-xl font-extrabold text-slate-900">Modifier l'<span class="text-blue-600">Axe</span></h1>
                        <div class="h-1 w-8 bg-blue-700 mx-auto mt-2 rounded-full"></div>
                    </div>
                    <div class="space-y-4">
                        <div>
                            <label class="input-label-premium">Code</label>
                            <input type="text" id="edit_code" name="code" class="input-field-premium" required>
                        </div>
                        <div>
                            <label class="input-label-premium">Nom</label>
                            <input type="text" id="edit_libelle" name="libelle" class="input-field-premium" required>
                        </div>
                        <div>
                            <label class="input-label-premium">Type</label>
                            <select id="edit_type" name="type" class="input-field-premium" onchange="toggleCustomTypeInput(this, 'edit_custom_type_container')">
                                @foreach($types as $typeOpt)
                                    <option value="{{ $typeOpt }}">{{ $typeOpt }}</option>
                                @endforeach
                                <option value="custom">+ Créer un nouveau type...</option>
                            </select>
                        </div>
                        <div id="edit_custom_type_container" class="d-none mt-2">
                            <label class="input-label-premium">Saisir le nouveau type</label>
                            <input type="text" id="edit_custom_type" name="custom_type" class="input-field-premium" placeholder="Ex: Activité">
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
    <div class="modal fade" id="modalDeleteAxe" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content premium-modal-content">
                <div class="text-center mb-6">
                    <div class="w-12 h-12 bg-red-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-trash-alt text-red-600 text-xl"></i>
                    </div>
                    <h1 class="text-xl font-extrabold text-slate-900">Supprimer l'<span class="text-red-600">Axe</span></h1>
                </div>
                <p class="text-center text-slate-500 font-medium mb-8">
                    Êtes-vous sûr de vouloir supprimer l'axe <span id="deleteAxeName" class="text-slate-900 font-bold"></span> ?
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
        window.toggleCustomTypeInput = function(selectEl, containerId) {
            const container = document.getElementById(containerId);
            if (selectEl.value === 'custom') {
                container.classList.remove('d-none');
                container.querySelector('input').setAttribute('required', 'required');
            } else {
                container.classList.add('d-none');
                container.querySelector('input').removeAttribute('required');
            }
        };

        window.editAxe = function(axe) {
            $('#edit_code').val(axe.code);
            $('#edit_libelle').val(axe.libelle);
            
            const typeSelect = document.getElementById('edit_type');
            let hasOption = false;
            for (let i = 0; i < typeSelect.options.length; i++) {
                if (typeSelect.options[i].value.toLowerCase() === (axe.type || '').toLowerCase()) {
                    typeSelect.selectedIndex = i;
                    hasOption = true;
                    break;
                }
            }
            
            const customContainer = document.getElementById('edit_custom_type_container');
            if (!hasOption && axe.type) {
                typeSelect.value = 'custom';
                $('#edit_custom_type').val(axe.type);
                customContainer.classList.remove('d-none');
                customContainer.querySelector('input').setAttribute('required', 'required');
            } else {
                $('#edit_custom_type').val('');
                customContainer.classList.add('d-none');
                customContainer.querySelector('input').removeAttribute('required');
            }
            
            $('#editForm').attr('action', `/analytique/axes/${axe.id}`);
            new bootstrap.Modal(document.getElementById('modalEditAxe')).show();
        };

        window.confirmDelete = function(id, name) {
            $('#deleteAxeName').text(name);
            $('#deleteForm').attr('action', `/analytique/axes/${id}`);
            new bootstrap.Modal(document.getElementById('modalDeleteAxe')).show();
        };
    </script>
</body>
</html>
