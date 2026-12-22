<!DOCTYPE html>

<html lang="en" class="layout-menu-fixed layout-compact" data-assets-path="../assets/"
    data-template="vertical-menu-template-free">

@include('components.head')

<style>
    /* Premium Modal Styles */
    .premium-modal-content {
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(15px);

        border: 1px solid rgba(255, 255, 255, 1);
        border-radius: 20px;
        box-shadow: 0 20px 30px -10px rgba(0, 0, 0, 0.1);
        font-family: 'Plus Jakarta Sans', sans-serif !important;
        max-width: 400px;
        margin: auto;
        padding: 1.25rem !important;
    }

    .input-field-premium {
        transition: all 0.2s ease;
        border: 2px solid #f1f5f9 !important;
        background-color: #f8fafc !important;
        border-radius: 12px !important;
        padding: 0.75rem 1rem !important;
        font-size: 0.8rem !important;
        font-weight: 600 !important;
        color: #0f172a !important;
        width: 100%;
        box-sizing: border-box;
    }

    .input-field-premium:focus {
        border-color: #1e40af !important;
        background-color: #ffffff !important;
        box-shadow: 0 0 0 4px rgba(30, 64, 175, 0.05) !important;
        outline: none !important;
    }

    .text-blue-gradient-premium {
        background: linear-gradient(to right, #1e40af, #3b82f6);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        font-weight: 800;
    }

    .input-label-premium {
        font-size: 0.7rem !important;
        font-weight: 800 !important;
        color: #64748b !important;
        text-transform: uppercase !important;
        letter-spacing: 0.05em !important;
        margin-left: 0.1rem !important;
        margin-bottom: 0.35rem !important;
        display: block !important;
    }

    .btn-save-premium {
        padding: 0.75rem 1rem !important;
        border-radius: 12px !important;
        background-color: #1e40af !important;
        color: white !important;
        font-weight: 800 !important;
        font-size: 0.7rem !important;
        text-transform: uppercase !important;
        letter-spacing: 0.05em !important;
        box-shadow: 0 4px 6px -1px rgba(30, 64, 175, 0.1) !important;
        transition: all 0.2s ease !important;
        border: none !important;
        width: 100%;
    }

    .btn-save-premium:hover {
        background-color: #1e3a8a !important;
        transform: translateY(-2px) !important;
    }

    .btn-cancel-premium {
        padding: 0.75rem 1rem !important;
        border-radius: 12px !important;
        color: #94a3b8 !important;
        font-weight: 700 !important;
        font-size: 0.7rem !important;
        text-transform: uppercase !important;
        letter-spacing: 0.05em !important;
        transition: all 0.2s ease !important;
        border: none !important;
        background: transparent !important;
        width: 100%;
    }

    .btn-cancel-premium:hover {
        background-color: #f8fafc !important;
        color: #475569 !important;
    }

    /* Premium Modal Content Wide for complex forms */
    .premium-modal-content-wide {
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(15px);
        border: 1px solid rgba(255, 255, 255, 1);
        border-radius: 20px;
        box-shadow: 0 20px 30px -10px rgba(0, 0, 0, 0.1);
        font-family: 'Plus Jakarta Sans', sans-serif !important;
        max-width: 90%;
        margin: auto;
        padding: 1.5rem !important;
    }

    .glass-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
        transition: all 0.3s ease;
    }

    .btn-action {
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .btn-action:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(30, 64, 175, 0.2);
    }

    /* Styles spécifiques pour les boutons d'action */
    .btn-action-edit {
        transition: all 0.2s ease !important;
    }
    .btn-action-edit:hover {
        background-color: #2563eb !important;
        color: white !important;
        border-color: #2563eb !important;
        transform: translateY(-2px) !important;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
    }

    .btn-action-delete {
        transition: all 0.2s ease !important;
    }
    .btn-action-delete:hover {
        background-color: #dc2626 !important;
        color: white !important;
        border-color: #dc2626 !important;
        transform: translateY(-2px) !important;
        box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3);
    }

    .btn-action-view {
        transition: all 0.2s ease !important;
    }
    .btn-action-view:hover {
        background-color: #4f46e5 !important;
        color: white !important;
        border-color: #4f46e5 !important;
        transform: translateY(-2px) !important;
        box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
    }

    .btn-action-cloturer {
        transition: all 0.2s ease !important;
    }
    .btn-action-cloturer:hover {
        background-color: #ca8a04 !important;
        color: white !important;
        border-color: #ca8a04 !important;
        transform: translateY(-2px) !important;
        box-shadow: 0 4px 12px rgba(202, 138, 4, 0.3);
    }

    .table-row {
        transition: background-color 0.2s;
    }

    .table-row:hover {
        background-color: #f1f5f9;
    }

    #exerciceTable_wrapper .dataTables_length,
    #exerciceTable_wrapper .dataTables_filter {
        display: none;
    }

    #exerciceTable {
        border-collapse: separate !important;
        border-spacing: 0 !important;
    }

    #exerciceTable thead th {
        background-color: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 1.25rem 2rem !important;
        font-size: 0.875rem !important;
        font-weight: 700 !important;
        color: #64748b !important;
        text-transform: uppercase !important;
        letter-spacing: 0.05em !important;
    }

    #exerciceTable tbody td {
        padding: 1.5rem 2rem !important;
        vertical-align: middle !important;
    }

    .status-active-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 12px;
        background-color: #f0fdf4;
        color: #166534;
        border-radius: 9999px;
        font-size: 0.7rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border: 1px solid #dcfce7;
    }

    .active-dot {
        width: 8px;
        height: 8px;
        background-color: #22c55e;
        border-radius: 50%;
        box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.2);
    }

    /* --- Page Exercices (préfixe ex-) --- */
    .ex-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 24px; }
    .content-wrapper .ex-kpis > * { width: auto !important; }
    .ex-kpi { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 18px 20px; display: flex; align-items: center; gap: 14px; box-shadow: 0 6px 18px -10px rgba(15, 23, 42, .15); }
    .ex-kpi-ic { width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 18px; flex: 0 0 44px; }
    .ex-kpi-lbl { font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: .06em; }
    .ex-kpi-val { font-size: 20px; font-weight: 800; color: #0f172a; line-height: 1.2; }
    @media (max-width: 992px) { .ex-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .ex-intitule { display: flex; align-items: center; gap: 12px; font-weight: 800; color: #0f172a; }
    .ex-intitule-ic { width: 38px; height: 38px; border-radius: 10px; background: #eff6ff; color: #1e40af; display: flex; align-items: center; justify-content: center; }
    .ex-periode { font-size: 12px; color: #64748b; font-weight: 600; }
    .ex-date { font-weight: 700; color: #1e293b; font-variant-numeric: tabular-nums; }
    .ex-badge { display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; border-radius: 999px; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; }
    .ex-badge-ouvert { background: #eff6ff; color: #1d4ed8; border: 1px solid #dbeafe; }
    .ex-badge-clos { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }
    .ex-pill { display: inline-block; min-width: 44px; padding: 4px 12px; border-radius: 999px; background: #f1f5f9; color: #0f172a; font-weight: 800; font-size: 13px; }
    #exerciceTable tbody tr:hover { background: #f8fafc; }
    #exerciceTable tbody tr.ex-row-active { background: linear-gradient(90deg, rgba(34, 197, 94, .06), transparent 40%); }
    #exerciceTable thead th { font-size: 0.72rem !important; padding: 1rem 1.25rem !important; }
    #exerciceTable tbody td { padding: 1rem 1.25rem !important; }
    #exerciceTable_wrapper > .row:last-child { padding: 6px 20px 16px; margin: 0; }
    #modalCenterCreate .premium-modal-content { max-width: 540px; padding: 2rem !important; }
    #modalCenterCreate .ex-dates { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
    #modalCenterCreate .ex-aide { font-size: 12px; color: #64748b; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 12px; padding: 10px 14px; }
    #modalCenterCreate .ex-resume { display: flex; justify-content: space-between; align-items: center; background: #eff6ff; color: #1e3a8a; border-radius: 12px; padding: 12px 16px; font-weight: 700; font-size: 13px; }
    @media (max-width: 576px) { #modalCenterCreate .ex-dates { grid-template-columns: 1fr; } }

    .btn-action-activate {
        transition: all 0.2s ease !important;
    }
    .btn-action-activate:hover {
        background-color: #059669 !important;
        color: white !important;
        border-color: #059669 !important;
        transform: translateY(-2px) !important;
        box-shadow: 0 4px 12px rgba(5, 150, 105, 0.3);
    }
</style>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            @include('components.sidebar')
            <div class="layout-page">
                @include('components.header', ['page_title' => 'Exercice <span class="text-gradient">Comptable</span> <span class="inline-block px-3 py-0.5 text-xs font-bold tracking-widest text-blue-700 uppercase bg-blue-50 rounded-full ml-3">Configuration</span>'])

                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y">
                        <div class="text-center mb-8 -mt-4">
                            <p class="text-slate-500 font-medium max-w-xl mx-auto">
                                Gérez vos périodes comptables : ouverture, clôture et suivi des journaux.
                            </p>
                        </div>

                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show mb-6 rounded-2xl shadow-sm border-0 bg-green-50 text-green-800" role="alert">
                                <div class="flex items-center gap-3">
                                    <i class="fas fa-check-circle text-xl"></i>
                                    <span class="font-medium">{{ session('success') }}</span>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show mb-6 rounded-2xl shadow-sm border-0 bg-red-50 text-red-800" role="alert">
                                <div class="flex items-center gap-3">
                                    <i class="fas fa-exclamation-circle text-xl"></i>
                                    <span class="font-medium">{{ session('error') }}</span>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                            </div>
                        @endif

                        <!-- Synthèse des exercices (calculée à partir du tableau) -->
                        <div class="ex-kpis" id="exKpis">
                            <div class="ex-kpi"><div class="ex-kpi-ic" style="background:#ecfdf5;color:#059669"><i class="fas fa-bolt"></i></div><div><div class="ex-kpi-lbl">Exercice actif</div><div class="ex-kpi-val" id="exKpiActif">—</div></div></div>
                            <div class="ex-kpi"><div class="ex-kpi-ic" style="background:#eff6ff;color:#1d4ed8"><i class="fas fa-calendar-days"></i></div><div><div class="ex-kpi-lbl">Exercices</div><div class="ex-kpi-val" id="exKpiTotal">—</div></div></div>
                            <div class="ex-kpi"><div class="ex-kpi-ic" style="background:#eef2ff;color:#4338ca"><i class="fas fa-lock-open"></i></div><div><div class="ex-kpi-lbl">Ouverts</div><div class="ex-kpi-val" id="exKpiOuverts">—</div></div></div>
                            <div class="ex-kpi"><div class="ex-kpi-ic" style="background:#f1f5f9;color:#475569"><i class="fas fa-lock"></i></div><div><div class="ex-kpi-lbl">Clôturés</div><div class="ex-kpi-val" id="exKpiClos">—</div></div></div>
                        </div>

                        <!-- Actions Bar (même modèle que Plan Tiers) -->
                        <div class="flex justify-between items-center mb-8 w-full gap-4">
                            <!-- Left Group: Filter -->
                            <div class="flex items-center">
                                <button type="button" id="toggleFilterBtn"
                                    class="btn-action flex items-center gap-2 px-6 py-3 bg-white border border-slate-200 rounded-2xl text-slate-700 font-semibold text-sm">
                                    <i class="fas fa-filter text-blue-600"></i>
                                    Filtrer
                                </button>
                            </div>

                            <!-- Right Group: Actions -->
                            @if(auth()->user()->hasPermission('compta.create') || auth()->user()->hasPermission('exercice_comptable'))
                            <div class="flex flex-wrap items-center justify-end gap-3">
                                <button type="button" data-bs-toggle="modal" data-bs-target="#modalCenterCreate"
                                    class="btn-action flex items-center gap-2 px-6 py-3 bg-blue-700 text-white rounded-2xl font-semibold text-sm border-0 shadow-lg shadow-blue-200">
                                    <i class="fas fa-plus"></i>
                                    Nouvel exercice
                                </button>
                            </div>
                            @endif
                        </div>

                        <!-- Advanced Filter Panel (même modèle que Plan Tiers) -->
                        <div id="advancedFilterPanel" style="display: none;" class="mb-8 transition-all duration-300">
                            <div class="glass-card p-6">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div class="relative w-full">
                                        <input type="date" id="filter-date-debut"
                                            class="w-full pl-10 pr-4 py-3 bg-white border border-slate-200 rounded-2xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition shadow-sm">
                                        <i class="fas fa-calendar-alt absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                    </div>

                                    <div class="relative w-full">
                                        <input type="date" id="filter-date-fin"
                                            class="w-full pl-10 pr-4 py-3 bg-white border border-slate-200 rounded-2xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 outline-none transition shadow-sm">
                                        <i class="fas fa-calendar-check absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                    </div>

                                    <div class="flex justify-end gap-3">
                                        <button type="button" class="btn btn-secondary rounded-xl px-6 font-semibold" id="reset-filters" onclick="window.resetAdvancedFilters()">
                                            <i class="fas fa-undo me-2"></i>Réinitialiser
                                        </button>
                                        <button type="button" class="btn btn-primary rounded-xl px-6 font-semibold" id="apply-filters" onclick="window.applyAdvancedFilters()">
                                            <i class="fas fa-search me-2"></i>Rechercher
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Main Table Card -->
                        <div class="glass-card overflow-hidden">
                            <div class="px-6 py-4 border-b border-slate-100">
                                <h3 class="text-lg font-bold text-slate-800">Exercices Comptables</h3>
                                <p class="text-sm text-slate-500">Liste des exercices et accès rapide aux journaux saisis</p>
                            </div>
                            <div class="table-responsive">
                                <table class="w-full text-left border-collapse" id="exerciceTable">
                                    <thead class="bg-slate-50/50 border-b border-slate-100">
                                        <tr>
                                            <th class="px-8 py-5 text-sm font-bold text-slate-500 uppercase tracking-wider">Intitulé</th>
                                            <th class="px-8 py-5 text-sm font-bold text-slate-500 uppercase tracking-wider">Date de début</th>
                                            <th class="px-8 py-5 text-sm font-bold text-slate-500 uppercase tracking-wider">Date de fin</th>
                                            <th class="px-8 py-5 text-sm font-bold text-slate-500 uppercase tracking-wider text-center">Statut</th>
                                            <th class="px-8 py-5 text-sm font-bold text-slate-500 uppercase tracking-wider text-center">Durée</th>
                                            <th class="px-8 py-5 text-sm font-bold text-slate-500 uppercase tracking-wider text-center">Journaux</th>
                                            @if(auth()->user()->hasPermission('exercice_comptable'))
                                            <th class="px-8 py-5 text-sm font-bold text-slate-500 uppercase tracking-wider text-right">Actions</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-50">
                                        <!-- Content populated by JS (exercice_comptable.js) -->
                                        <!-- Make sure JS renders rows with class="table-row" and td with px-8 py-4 classes -->
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="modal fade" id="modalCenterCreate" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered" role="document">
                                <form id="formCreateExercice" method="POST" action="{{ route('exercice_comptable.store') }}" class="w-full">
                                    @csrf
                                    <div class="modal-content premium-modal-content">
                                        <!-- Header -->
                                        <div class="text-center mb-6 position-relative">
                                            <button type="button" class="btn-close position-absolute end-0 top-0" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                            <h1 class="text-xl font-extrabold tracking-tight text-slate-900">
                                                Nouvel <span class="text-blue-gradient-premium">Exercice</span>
                                            </h1>
                                            <div class="h-1 w-8 bg-blue-700 mx-auto mt-2 rounded-full"></div>
                                        </div>

                                        <div class="space-y-4">
                                            <div class="ex-dates">
                                                <!-- Date de début -->
                                                <div class="space-y-1">
                                                    <label for="date_debut" class="input-label-premium">Date de début</label>
                                                    <input type="date" class="input-field-premium" id="date_debut" name="date_debut" required>
                                                    <span id="error_date_debut" class="text-danger small mt-1 d-block"></span>
                                                </div>

                                                <!-- Date de fin -->
                                                <div class="space-y-1">
                                                    <label for="date_fin" class="input-label-premium">Date de fin</label>
                                                    <input type="date" class="input-field-premium" id="date_fin" name="date_fin" required>
                                                    <span id="error_date_fin" class="text-danger small mt-1 d-block"></span>
                                                </div>
                                            </div>
                                            <div class="ex-aide"><i class="fas fa-keyboard me-1 text-blue-600"></i> Tapez la date au clavier (ex. <strong>01012026</strong> devient <strong>01/01/2026</strong>) ou choisissez-la dans le calendrier. La date de fin est proposée d'office (un an moins un jour).</div>
                                            <div class="ex-resume" id="exResume" style="display:none"><span><i class="fas fa-clock me-1"></i> Durée</span><span id="exResumeDuree"></span></div>

                                            <!-- Intitulé -->
                                            <div class="space-y-1">
                                                <label for="intitule_exercice" class="input-label-premium">Intitulé de l'exercice</label>
                                                <input type="text" class="input-field-premium bg-light" id="intitule_exercice" name="intitule" placeholder="Généré automatiquement" readonly>
                                                <span id="error_intitule" class="text-danger small mt-1 d-block"></span>
                                            </div>
                                        </div>

                                        <!-- Actions -->
                                        <div class="grid grid-cols-2 gap-4 pt-8">
                                            <button type="button" class="btn-cancel-premium" data-bs-dismiss="modal">
                                                Annuler
                                            </button>
                                            <button type="submit" class="btn-save-premium" id="btnSubmitExercice">
                                                Enregistrer
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div class="modal fade" id="deleteConfirmationModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <form method="POST" id="deleteForm" action="" class="w-full">
                                    @csrf
                                    @method('DELETE')
                                    <div class="modal-content premium-modal-content">
                                        <!-- Header -->
                                        <div class="text-center mb-6 position-relative">
                                            <button type="button" class="btn-close position-absolute end-0 top-0" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                            <div class="w-12 h-12 bg-red-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                                                <i class="fas fa-trash-alt text-red-600 text-xl"></i>
                                            </div>
                                            <h1 class="text-xl font-extrabold tracking-tight text-slate-900">
                                                Confirmer la <span class="text-red-600">Suppression</span>
                                            </h1>
                                        </div>

                                        <div class="text-center space-y-3 mb-8">
                                            <p class="text-slate-500 text-sm font-medium leading-relaxed">
                                                Êtes-vous sûr de vouloir supprimer cet exercice ? Cette action est irréversible.
                                            </p>
                                            <p class="text-slate-900 font-bold" id="projectToDelete"></p>
                                        </div>

                                        <!-- Actions -->
                                        <div class="grid grid-cols-2 gap-4">
                                            <button type="button" class="btn-cancel-premium" data-bs-dismiss="modal">
                                                Annuler
                                            </button>
                                            <button type="submit" class="btn-save-premium !bg-red-600 hover:!bg-red-700 shadow-red-200" id="confirmDeleteBtn">
                                                Supprimer
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div class="modal fade" id="clotureConfirmationModal" tabindex="-1" aria-labelledby="clotureModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered" role="document">
                                <form method="POST" id="clotureForm" class="w-full">
                                    @csrf
                                    @method('PATCH')
                                    <div class="modal-content premium-modal-content">
                                        <!-- Header -->
                                        <div class="text-center mb-6 position-relative">
                                            <button type="button" class="btn-close position-absolute end-0 top-0" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                            <div class="w-12 h-12 bg-yellow-50 rounded-2xl flex items-center justify-center mx-auto mb-4" style="width: 3rem; height: 3rem; display: flex; align-items: center; justify-content: center; background-color: #fefce8; border-radius: 1rem; margin: 0 auto 1rem;">
                                                <i class="bx bx-lock-alt text-yellow-600 text-xl" style="color: #ca8a04; font-size: 1.25rem;"></i>
                                            </div>
                                            <h1 class="text-xl font-extrabold tracking-tight text-slate-900">
                                                Clôturer l'<span style="color: #ca8a04; font-weight: 800;">Exercice</span>
                                            </h1>
                                        </div>

                                        <div class="text-center space-y-3 mb-6">
                                            <p class="text-slate-500 text-sm font-medium leading-relaxed">
                                                Êtes-vous sûr de vouloir <strong>clôturer</strong> cet exercice ?<br>
                                                Le report à nouveau sera généré. L'écriture de résultat doit déjà avoir été passée séparément. Si la date de fin est future, elle sera ramenée à aujourd'hui.
                                            </p>
                                            <p class="text-slate-900 font-bold" id="exerciceToCloture"></p>
                                        </div>

                                        {{-- Passée à la main, l'écriture de résultat oblige à deux lignes et
                                             son sens se trompe une fois sur deux. La clôture la porte donc
                                             elle-même, dans le même mouvement que le report à nouveau. --}}
                                        <div class="text-start mb-8 p-3"
                                            style="background:#fefce8;border:1px solid #fde68a;border-radius:12px">
                                            <p class="mb-2" style="font-size:0.78rem;font-weight:800;color:#854d0e">
                                                <i class="bx bx-info-circle me-1"></i>Ce que la clôture va écrire
                                            </p>
                                            <ul class="mb-0 ps-3" style="font-size:0.75rem;color:#713f12;line-height:1.5">
                                                <li>Le <strong>report à nouveau</strong> des comptes de bilan (classes 1 à 5)
                                                    dans l'exercice suivant.</li>
                                                <li>L'<strong>écriture de résultat</strong>, dans le même mouvement :
                                                    un <strong>bénéfice</strong> au <strong>crédit</strong> du compte
                                                    <strong>1301</strong>, une <strong>perte</strong> au
                                                    <strong>débit</strong> du compte <strong>1309</strong>.</li>
                                                <li>Vous n'avez donc pas à la passer à la main.</li>
                                            </ul>
                                        </div>

                                        <!-- Actions -->
                                        <div class="grid grid-cols-2 gap-4">
                                            <button type="button" class="btn-cancel-premium" data-bs-dismiss="modal">
                                                Annuler
                                            </button>
                                            <button type="submit" class="btn-save-premium" style="background-color: #ca8a04 !important;">
                                                Clôturer
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div class="modal fade" id="reouvrirConfirmationModal" tabindex="-1" aria-labelledby="reouvrirModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered" role="document">
                                <form method="POST" id="reouvrirForm" class="w-full">
                                    @csrf
                                    @method('PATCH')
                                    <div class="modal-content premium-modal-content">
                                        <!-- Header -->
                                        <div class="text-center mb-6 position-relative">
                                            <button type="button" class="btn-close position-absolute end-0 top-0" data-bs-dismiss="modal" aria-label="Fermer"></button>
                                            <div class="w-12 h-12 bg-blue-50 rounded-2xl flex items-center justify-center mx-auto mb-4" style="width: 3rem; height: 3rem; display: flex; align-items: center; justify-content: center; background-color: #eff6ff; border-radius: 1rem; margin: 0 auto 1rem;">
                                                <i class="bx bx-lock-open-alt text-blue-600 text-xl" style="color: #2563eb; font-size: 1.25rem;"></i>
                                            </div>
                                            <h1 class="text-xl font-extrabold tracking-tight text-slate-900">
                                                Réouvrir l'<span style="color: #2563eb; font-weight: 800;">Exercice</span>
                                            </h1>
                                        </div>

                                        <div class="text-center space-y-3 mb-8">
                                            <p class="text-slate-500 text-sm font-medium leading-relaxed">
                                                Êtes-vous sûr de vouloir <strong>réouvrir</strong> cet exercice ?<br>
                                                Les reports à nouveau générés seront <strong>supprimés</strong>.
                                            </p>
                                            <p class="text-slate-900 font-bold" id="exerciceToReouvrir"></p>
                                        </div>

                                        <!-- Actions -->
                                        <div class="grid grid-cols-2 gap-4">
                                            <button type="button" class="btn-cancel-premium" data-bs-dismiss="modal">
                                                Annuler
                                            </button>
                                            <button type="submit" class="btn-save-premium" style="background-color: #2563eb !important;">
                                                Réouvrir
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <div class="layout-overlay layout-menu-toggle"></div>
        </div>
        @include('components.footer')

        <!-- Formulaire caché pour l'activation -->
        <form id="activateForm" method="POST" action="" style="display: none;">
            @csrf
        </form>
        <form id="passerResultatForm" method="POST" action="" style="display:none;">
            @csrf
            @method('PATCH')
        </form>

        <script>

            const journauxSaisisUrl = "{{ route('journaux_saisis') }}";
            const exercice_comptableDeleteUrl = "{{ route('exercice_comptable.destroy', ['exercice_comptable' => '__ID__']) }}";
            const exercice_comptableCloturerUrl = "{{ route('exercice_comptable.cloturer', ['exercice_comptable' => '__ID__']) }}";
            const exercice_comptableResultatUrl = "{{ route('exercice_comptable.resultat', ['exercice_comptable' => '__ID__']) }}";
            const exercice_comptableReouvrirUrl = "{{ route('exercice_comptable.reouvrir', ['exercice_comptable' => '__ID__']) }}";
            const exercice_comptableActivateUrl = "{{ route('exercice_comptable.activate', ['exercice_comptable' => '__ID__']) }}";

        </script>
        {{-- <script src="{{ asset('js/exercice_compt.js') }}"></script> --}}

        <script>
            document.addEventListener('DOMContentLoaded', function() {

                // Éléments du DOM
                const formExercice = document.getElementById('formCreateExercice');
                const modalCreate = document.getElementById('modalCenterCreate');
                const dateDebutInput = document.getElementById('date_debut');
                const dateFinInput = document.getElementById('date_fin');
                const intituleInput = document.getElementById('intitule_exercice');
                let dataTable;
                let modalInstance;

                // Initialisation du modal Bootstrap
                if (modalCreate && window.bootstrap) {
                    modalInstance = bootstrap.Modal.getOrCreateInstance(modalCreate);
                }

                // Binding robuste
                const toggleBtn = document.getElementById('toggleFilterBtn');
                if (toggleBtn) {
                    toggleBtn.addEventListener('click', function(e) {
                        e.preventDefault();
                        const panel = document.getElementById('advancedFilterPanel');
                        if (panel) {
                            panel.style.display = (panel.style.display === 'none' || panel.style.display === '') ? 'block' : 'none';
                        }
                    });
                }

                // Initialiser la DataTable
                try {
                    initDataTable();
                } catch (e) {
                    console.error('Erreur initialisation DataTable exercice_comptable:', e);
                }

                window.applyAdvancedFilters = function() {
                    const dateDebut = document.getElementById('filter-date-debut')?.value || '';
                    const dateFin = document.getElementById('filter-date-fin')?.value || '';
                    if (dataTable) {
                        dataTable.ajax.url(`{{ route('exercice_comptable.data') }}?date_debut=${encodeURIComponent(dateDebut)}&date_fin=${encodeURIComponent(dateFin)}`).load();
                    }
                };

                window.resetAdvancedFilters = function() {
                    const d1 = document.getElementById('filter-date-debut');
                    const d2 = document.getElementById('filter-date-fin');
                    if (d1) d1.value = '';
                    if (d2) d2.value = '';
                    if (dataTable) {
                        dataTable.ajax.url(`{{ route('exercice_comptable.data') }}`).load();
                    }
                };

                // Initialisation du DataTable
                function initDataTable() {
                    if ($.fn.DataTable.isDataTable('#exerciceTable')) {
                        dataTable.destroy();
                    }

                    dataTable = $('#exerciceTable').DataTable({
                        ajax: {
                            url: '{{ route("exercice_comptable.data") }}',
                            type: 'GET'
                        },
                        columns: [
                            {
                                data: 'intitule',
                                render: function(data, type, row) {
                                    if (type !== 'display') return data;
                                    return `<div class="ex-intitule"><span class="ex-intitule-ic"><i class="fas fa-calendar-days"></i></span><div>${$('<div>').text(data || '').html()}<div class="ex-periode">${row.cloturer ? 'Clôturé' : 'Ouvert à la saisie'}</div></div></div>`;
                                }
                            },
                            {
                                data: 'date_debut',
                                render: function(data, type, row) {
                                    // 'display' : jj/mm/aaaa ; tri/filtre : la chaîne ISO brute
                                    if (type === 'display' && data) {
                                        return `<span class="ex-date">${formatDate(data)}</span>`;
                                    }
                                    return data;
                                }
                            },
                            {
                                data: 'date_fin',
                                render: function(data, type, row) {
                                    if (type === 'display' && data) {
                                        return `<span class="ex-date">${formatDate(data)}</span>`;
                                    }
                                    return data;
                                }
                            },
                            {
                                data: 'is_active',
                                className: 'text-center',
                                render: function(data, type, row) {
                                    if (data) {
                                        return `
                                            <div class="status-active-badge mx-auto">
                                                <span class="active-dot"></span>
                                                ${row.cloturer ? 'Activé (clôturé)' : 'Activé'}
                                            </div>
                                        `;
                                    }
                                    return row.cloturer
                                        ? '<span class="ex-badge ex-badge-clos"><i class="fas fa-lock"></i> Clôturé</span>'
                                        : '<span class="ex-badge ex-badge-ouvert"><i class="fas fa-lock-open"></i> Ouvert</span>';
                                }
                            },
                            {
                                data: 'nb_mois',
                                className: 'text-center',
                                render: function(data, type, row) {
                                    if (type === 'display' && data !== null) {
                                        const n = parseFloat(data).toFixed(2).replace(/\.?0+$/, '');
                                        return `<span class="ex-date">${n} mois</span>`;
                                    }
                                    return data;
                                }
                            },
                            {
                                data: 'nombre_journaux_saisis',
                                className: 'text-center',
                                render: function(data, type) {
                                    return type === 'display' ? `<span class="ex-pill">${data ?? 0}</span>` : data;
                                }
                            },
                            @if(auth()->user()->hasPermission('exercice_comptable'))
                            {
                                data: null,
                                orderable: false,
                                className: 'text-right',
                                render: function(data, type, row) {
                                    return `
                                        <div class="d-flex gap-2 justify-content-end">
                                            ${!row.is_active ? `
                                                <button type="button"
                                                        class="w-10 h-10 flex items-center justify-center rounded-xl border border-emerald-100 text-emerald-600 hover:bg-emerald-600 hover:text-white transition shadow-sm bg-white btn-action btn-action-activate activate-btn"
                                                        data-id="${row.id}"
                                                        data-bs-toggle="tooltip"
                                                        title="Activer cet exercice">
                                                    <i class="bx bx-power-off fs-5"></i>
                                                </button>` : (row.a_proposer_a_l_equipe ? `
                                                <button type="button"
                                                        class="w-10 h-10 flex items-center justify-center rounded-xl border border-emerald-100 text-emerald-600 hover:bg-emerald-600 hover:text-white transition shadow-sm bg-white btn-action activate-btn"
                                                        data-id="${row.id}"
                                                        data-equipe="1"
                                                        data-bs-toggle="tooltip"
                                                        title="Proposer aussi cette année à l'équipe">
                                                    <i class="bx bx-group fs-5"></i>
                                                </button>` : '')
                                            }
                                            ${!row.cloturer ? `
                                                <button type="button"
                                                        class="w-10 h-10 flex items-center justify-center rounded-xl border border-red-100 text-red-600 hover:bg-red-600 hover:text-white transition shadow-sm bg-white btn-action btn-action-delete delete-btn"
                                                        data-id="${row.id}"
                                                        data-label="${row.intitule}"
                                                        data-bs-toggle="tooltip"
                                                        title="Supprimer">
                                                    <i class="bx bx-trash fs-5"></i>
                                                </button>
                                                ${!row.resultat_passe ? `
                                                <button type="button" class="w-10 h-10 flex items-center justify-center rounded-xl border border-emerald-100 text-emerald-600 hover:bg-emerald-600 hover:text-white transition shadow-sm bg-white btn-action resultat-btn"
                                                        data-id="${row.id}" data-label="${row.intitule}" data-bs-toggle="tooltip" title="Passer l’écriture de résultat">
                                                    <i class="bx bx-calculator fs-5"></i>
                                                </button>` : ''}
                                                <button type="button"
                                                        class="w-10 h-10 flex items-center justify-center rounded-xl border border-yellow-100 text-yellow-600 hover:bg-yellow-600 hover:text-white transition shadow-sm bg-white btn-action btn-action-cloturer cloturer-btn"
                                                        data-id="${row.id}"
                                                        data-label="${row.intitule}"
                                                        data-bs-toggle="tooltip"
                                                        title="Clôturer">
                                                    <i class="bx bx-lock-alt fs-5"></i>
                                                </button>` : `
                                                <button type="button"
                                                        class="w-10 h-10 flex items-center justify-center rounded-xl border border-blue-100 text-blue-600 hover:bg-blue-600 hover:text-white transition shadow-sm bg-white btn-action reouvrir-btn"
                                                        data-id="${row.id}"
                                                        data-label="${row.intitule}"
                                                        data-bs-toggle="tooltip"
                                                        title="Réouvrir">
                                                    <i class="bx bx-lock-open-alt fs-5"></i>
                                                </button>
                                                `
                                            }
                                        </div>
                                    `;
                                }
                            }
                            @endif
                        ],
                        language: {
                            emptyTable: 'Aucune donnée disponible dans le tableau',
                            info: 'Affichage de _START_ à _END_ sur _TOTAL_ entrées',
                            infoEmpty: 'Aucune entrée à afficher',
                            infoFiltered: '(filtré à partir de _MAX_ entrées totales)',
                            lengthMenu: 'Afficher _MENU_ entrées',
                            loadingRecords: 'Chargement...',
                            processing: 'Traitement...',
                            search: 'Rechercher :',
                            zeroRecords: 'Aucun enregistrement correspondant trouvé',
                            paginate: {
                                first: 'Premier',
                                last: 'Dernier',
                                next: 'Suivant',
                                previous: 'Précédent'
                            },
                            aria: {
                                sortAscending: ': activer pour trier la colonne par ordre croissant',
                                sortDescending: ': activer pour trier la colonne par ordre décroissant'
                            }
                        },
                        responsive: true,
                        autoWidth: false,
                        pageLength: 5,
                        order: [[1, 'desc']], // Tri par date de début par défaut
                        createdRow: function(tr, row) { if (row.is_active) tr.classList.add('ex-row-active'); },
                        dom: "<'row'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6'f>>" +
                             "<'row'<'col-sm-12'tr>>" +
                             "<'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
                        drawCallback: function() {
                            // Synthèse en tête de page
                            const lignes = this.api().rows().data().toArray();
                            const actif = lignes.find(l => l.is_active);
                            $('#exKpiActif').text(actif ? actif.intitule : 'Aucun');
                            $('#exKpiTotal').text(lignes.length);
                            $('#exKpiOuverts').text(lignes.filter(l => !l.cloturer).length);
                            $('#exKpiClos').text(lignes.filter(l => l.cloturer).length);

                            // Initialiser les tooltips après chaque dessin du tableau
                            if (window.bootstrap?.Tooltip) {
                                const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
                                tooltipTriggerList.map(function (tooltipTriggerEl) {
                                    return new bootstrap.Tooltip(tooltipTriggerEl);
                                });
                            }

                            // Initialiser les gestionnaires d'événements
                            initializeEventHandlers();
                        }
                    });

                    return dataTable;
                }

                // Découpe une date "AAAA-MM-JJ" (éventuellement suivie d'une heure)
                // sans jamais passer par new Date() : aucun décalage de fuseau possible.
                function parseIsoDate(value) {
                    if (!value) return null;
                    const match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);
                    if (!match) return null;

                    const year = parseInt(match[1], 10);
                    if (year < 1900) return null; // saisie année encore incomplète

                    return { year: year, month: parseInt(match[2], 10), day: parseInt(match[3], 10) };
                }

                // Objet Date local -> chaîne "AAAA-MM-JJ" attendue par <input type="date">
                function toIsoDate(date) {
                    const mois = String(date.getMonth() + 1).padStart(2, '0');
                    const jour = String(date.getDate()).padStart(2, '0');
                    return `${date.getFullYear()}-${mois}-${jour}`;
                }

                // Formater une date au format jj/mm/aaaa
                function formatDate(dateString) {
                    const parts = parseIsoDate(dateString);
                    if (!parts) return '';
                    return `${String(parts.day).padStart(2, '0')}/${String(parts.month).padStart(2, '0')}/${parts.year}`;
                }

                // Afficher une alerte.
                // Le message allait dans le premier « .container-xxl » de la page :
                // la barre de navigation, masquée. Le refus du serveur (exercices
                // qui se chevauchent…) ne se voyait donc pas. Il s'affiche
                // maintenant dans la fenêtre ouverte, sinon en haut du contenu.
                // `message` : texte ou liste de textes (jamais de HTML).
                function showAlert(type, message) {
                    document.querySelectorAll('[data-alerte-exercice]').forEach(a => a.remove());

                    const alerte = document.createElement('div');
                    alerte.className = `alert alert-${type} alert-dismissible fade show`;
                    alerte.setAttribute('role', 'alert');
                    alerte.setAttribute('data-alerte-exercice', '1');
                    (Array.isArray(message) ? message : [message]).forEach((ligne, i) => {
                        if (i > 0) alerte.appendChild(document.createElement('br'));
                        alerte.appendChild(document.createTextNode(String(ligne)));
                    });
                    const fermer = document.createElement('button');
                    fermer.type = 'button';
                    fermer.className = 'btn-close';
                    fermer.setAttribute('data-bs-dismiss', 'alert');
                    fermer.setAttribute('aria-label', 'Fermer');
                    alerte.appendChild(fermer);

                    const fenetre = document.querySelector('.modal.show .modal-content');
                    const container = fenetre || document.querySelector('.content-wrapper .container-xxl');
                    if (!container) return;
                    container.insertAdjacentElement('afterbegin', alerte);

                    // Une erreur reste jusqu'à ce qu'on la ferme ; un succès part seul.
                    if (type === 'success') {
                        setTimeout(() => alerte.remove(), 5000);
                    }
                }

                // Générer automatiquement l'intitulé à partir de la date de début.
                // On lit l'année directement dans la chaîne "AAAA-MM-JJ" du champ :
                // passer par new Date() interprétait la valeur en UTC et pouvait
                // afficher l'année précédente selon le fuseau du poste.
                function genererIntitule() {
                    if (!dateDebutInput || !intituleInput) return;

                    const parts = parseIsoDate(dateDebutInput.value);
                    intituleInput.value = parts ? `EXERCICE ${parts.year}` : '';
                    afficherDuree();
                }

                // Durée de l'exercice, affichée sous les dates.
                function afficherDuree() {
                    const d = parseIsoDate(dateDebutInput ? dateDebutInput.value : '');
                    const f = parseIsoDate(dateFinInput ? dateFinInput.value : '');
                    const bloc = document.getElementById('exResume');
                    if (!bloc) return;
                    if (!d || !f) { bloc.style.display = 'none'; return; }
                    const debut = new Date(d.year, d.month - 1, d.day);
                    const fin = new Date(f.year, f.month - 1, f.day);
                    if (fin <= debut) {
                        bloc.style.display = 'flex';
                        document.getElementById('exResumeDuree').textContent = 'la date de fin doit suivre la date de début';
                        return;
                    }
                    const jours = Math.round((fin - debut) / 86400000) + 1;
                    const mois = (f.year - d.year) * 12 + (f.month - d.month) + (f.day >= d.day - 1 ? 1 : 0);
                    bloc.style.display = 'flex';
                    document.getElementById('exResumeDuree').textContent = `${mois} mois (${jours} jours)`;
                }
                if (dateFinInput) dateFinInput.addEventListener('change', afficherDuree);

                // Proposer une date de fin cohérente (un an moins un jour) tant que
                // l'utilisateur n'en a pas saisi une lui-même.
                function suggererDateFin() {
                    if (!dateDebutInput || !dateFinInput) return;
                    if (dateFinInput.value && dateFinInput.dataset.autoFilled !== '1') return;

                    const parts = parseIsoDate(dateDebutInput.value);
                    if (!parts) return;

                    // Date construite en heure locale pour éviter tout décalage UTC
                    const fin = new Date(parts.year + 1, parts.month - 1, parts.day);
                    fin.setDate(fin.getDate() - 1);

                    // Le calendrier francais garde un champ jumeau visible :
                    // le renseigner directement laisserait l'affichage en arriere.
                    const isoFin = toIsoDate(fin);
                    if (dateFinInput._flatpickr) {
                        dateFinInput._flatpickr.setDate(isoFin, false);
                    } else {
                        dateFinInput.value = isoFin;
                    }
                    dateFinInput.dataset.autoFilled = '1';
                }

                // Gestion de la soumission du formulaire
                if (formExercice) {
                    formExercice.addEventListener('submit', async function(e) {
                        e.preventDefault();

                        console.log('Soumission AJAX du formulaire');
                            const submitButton = this.querySelector('button[type="submit"]');
                            const originalText = submitButton.innerHTML;

                            // Contrôle de cohérence avant envoi (comparaison de chaînes
                            // ISO : fiable et indépendante du fuseau)
                            const debut = dateDebutInput ? dateDebutInput.value : '';
                            const fin = dateFinInput ? dateFinInput.value : '';
                            if (debut && fin && fin <= debut) {
                                showAlert('danger', 'La date de fin doit être postérieure à la date de début.');
                                return;
                            }

                            // L'intitulé est recalculé au dernier moment : il reflète
                            // toujours l'année réellement saisie en date de début.
                            genererIntitule();

                            // Créer un objet FormData pour le formulaire
                            const formData = new FormData(this);

                            // Afficher les données du formulaire dans la console
                            console.log('Données du formulaire :');
                            for (let [key, value] of formData.entries()) {
                                console.log(`${key}: ${value}`);
                            }

                            try {
                                // Désactiver le bouton pendant la soumission
                                submitButton.disabled = true;
                                submitButton.innerHTML = `
                                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                    Enregistrement...
                                `;

                                // Récupérer le token CSRF
                                const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

                                // Envoyer la requête avec l'objet FormData existant
                                console.log('Envoi de la requête AJAX à', this.action);
                                const response = await fetch(this.action, {
                                    method: 'POST',
                                    headers: {
                                        'X-CSRF-TOKEN': token,
                                        'Accept': 'application/json',
                                        'X-Requested-With': 'XMLHttpRequest'
                                    },
                                    body: formData
                                });

                                console.log('Réponse reçue, statut:', response.status);
                                const responseData = await response.json();
                                console.log('Données de la réponse:', responseData);

                                if (!response.ok) {
                                    // Gestion des erreurs de validation
                                    if (response.status === 422 && responseData.errors) {
                                        // Réinitialiser les états d'erreur précédents
                                        document.querySelectorAll('.is-invalid').forEach(el => {
                                            el.classList.remove('is-invalid');
                                        });
                                        document.querySelectorAll('.invalid-feedback').forEach(el => {
                                            el.remove();
                                        });

                                        // Afficher les erreurs de validation
                                        let errorMessages = [];

                                        for (const [field, messages] of Object.entries(responseData.errors)) {
                                            const input = document.querySelector(`[name="${field}"]`);
                                            if (input) {
                                                input.classList.add('is-invalid');
                                                const errorDiv = document.createElement('div');
                                                errorDiv.className = 'invalid-feedback';
                                                errorDiv.textContent = messages[0];
                                                input.parentNode.appendChild(errorDiv);
                                                errorMessages.push(messages[0]);
                                            }
                                        }

                                        if (errorMessages.length > 0) {
                                            showAlert('danger', errorMessages);
                                        } else {
                                            showAlert('danger', 'Veuillez corriger les erreurs dans le formulaire.');
                                        }
                                    } else {
                                        throw new Error(responseData.message || 'Une erreur est survenue');
                                    }
                                    return;
                                }

                                console.log('Réponse du serveur:', responseData);

                                if (responseData.success) {
                                    // Le nouvel exercice est activé : toute la page se
                                    // recharge pour que la barre latérale montre la même
                                    // année. Le message de succès s'affiche au retour.
                                    if (modalInstance) {
                                        modalInstance.hide();
                                    }
                                    this.reset();
                                    window.location.reload();
                                } else {
                                    throw new Error(responseData.message || 'Une erreur est survenue');
                                }
                            } catch (error) {
                                console.error('Erreur:', error);
                                showAlert('danger', error.message || 'Une erreur est survenue lors de l\'enregistrement');
                            } finally {
                                // Réactiver le bouton
                                if (submitButton) {
                                    submitButton.disabled = false;
                                    submitButton.innerHTML = originalText;
                                }
                            }
                        });
                    }
                // Gestionnaire d'activation
                document.addEventListener('click', function(e) {
                    if (e.target.closest('.activate-btn')) {
                        const btn = e.target.closest('.activate-btn');
                        const id = btn.getAttribute('data-id');
                        const equipe = btn.getAttribute('data-equipe') === '1';
                        const form = document.getElementById('activateForm');
                        
                        if (id && form) {
                            Swal.fire({
                                title: equipe ? 'Proposer cette année à l\'équipe ?' : 'Activer l\'exercice ?',
                                text: equipe
                                    ? "Elle s'ouvrira pour les collègues qui n'ont pas encore choisi d'année. Les autres gardent la leur."
                                    : "Vous travaillerez sur cette année. S'il est ouvert, l'exercice s'affichera aussi pour les collègues qui n'ont pas encore choisi la leur.",
                                icon: 'question',
                                showCancelButton: true,
                                confirmButtonText: equipe ? 'Oui, proposer' : 'Oui, activer',
                                cancelButtonText: 'Annuler',
                                customClass: {
                                    confirmButton: 'btn btn-primary rounded-xl px-4 me-2',
                                    cancelButton: 'btn btn-label-secondary rounded-xl px-4'
                                },
                                buttonsStyling: false
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    form.action = exercice_comptableActivateUrl.replace('__ID__', id);
                                    form.submit();
                                }
                            });
                        }
                    }
                });

                // Gestion de la génération automatique de l'intitulé
                if (dateDebutInput) {
                    const onDateDebutChange = function() {
                        genererIntitule();
                        suggererDateFin();
                        afficherDuree();
                    };
                    dateDebutInput.addEventListener('change', onDateDebutChange);
                    dateDebutInput.addEventListener('input', onDateDebutChange);
                }

                // Dès que l'utilisateur touche à la date de fin, on cesse de la proposer
                if (dateFinInput) {
                    dateFinInput.addEventListener('input', function() {
                        this.dataset.autoFilled = '0';
                    });
                }

                // Fonction pour initialiser les gestionnaires d'événements
                function initializeEventHandlers() {
                    const deleteModalEl = document.getElementById('deleteConfirmationModal');
                    const clotureModalEl = document.getElementById('clotureConfirmationModal');

                    // Gestionnaire pour le bouton de suppression (bouton généré par DataTable)
                    document.querySelectorAll('.delete-btn').forEach(button => {
                        button.addEventListener('click', function() {
                            const id = this.getAttribute('data-id');
                            const label = this.getAttribute('data-label') || 'cet exercice';

                            const form = document.getElementById('deleteForm');
                            if (form && id) {
                                form.action = exercice_comptableDeleteUrl.replace('__ID__', id);
                            }

                            const projectToDelete = document.getElementById('projectToDelete');
                            if (projectToDelete) {
                                projectToDelete.textContent = label;
                            }

                            if (deleteModalEl) {
                                if (window.bootstrap?.Modal) {
                                    bootstrap.Modal.getOrCreateInstance(deleteModalEl).show();
                                }
                            }
                        });
                    });

                    // Passage du résultat indépendant de la clôture.
                    document.querySelectorAll('.resultat-btn').forEach(button => {
                        button.addEventListener('click', function() {
                            const id = this.getAttribute('data-id');
                            const label = this.getAttribute('data-label') || 'cet exercice';
                            if (!id || !confirm(`Passer l'écriture de résultat pour ${label} ? Cette opération ne clôturera pas l'exercice et ne pourra pas être répétée. Passez le résultat après toutes les saisies.`)) return;
                            const form = document.getElementById('passerResultatForm');
                            if (form) { form.action = exercice_comptableResultatUrl.replace('__ID__', id); form.submit(); }
                        });
                    });

                    // Gestionnaire pour le bouton de clôture (bouton généré par DataTable)
                    document.querySelectorAll('.cloturer-btn').forEach(button => {
                        button.addEventListener('click', function() {
                            const id = this.getAttribute('data-id');
                            const label = this.getAttribute('data-label') || 'cet exercice';

                            const form = document.getElementById('clotureForm');
                            if (form && id) {
                                form.action = exercice_comptableCloturerUrl.replace('__ID__', id);
                            }

                            const exerciceToCloture = document.getElementById('exerciceToCloture');
                            if (exerciceToCloture) {
                                exerciceToCloture.textContent = label;
                            }

                            if (clotureModalEl) {
                                if (window.bootstrap?.Modal) {
                                    bootstrap.Modal.getOrCreateInstance(clotureModalEl).show();
                                }
                            }
                        });
                    });

                    // Gestionnaire pour le bouton de réouverture (bouton généré par DataTable)
                    document.querySelectorAll('.reouvrir-btn').forEach(button => {
                        button.addEventListener('click', function() {
                            const id = this.getAttribute('data-id');
                            const label = this.getAttribute('data-label') || 'cet exercice';

                            const form = document.getElementById('reouvrirForm');
                            const reouvrirModalEl = document.getElementById('reouvrirConfirmationModal');

                            if (form && id) {
                                form.action = exercice_comptableReouvrirUrl.replace('__ID__', id);
                            }

                            const exerciceToReouvrir = document.getElementById('exerciceToReouvrir');
                            if (exerciceToReouvrir) {
                                exerciceToReouvrir.textContent = label;
                            }

                            if (reouvrirModalEl) {
                                if (window.bootstrap?.Modal) {
                                    bootstrap.Modal.getOrCreateInstance(reouvrirModalEl).show();
                                }
                            }
                        });
                    });

                }

                // Gestion de la fermeture du modal
                if (modalCreate) {
                    modalCreate.addEventListener('hidden.bs.modal', function() {
                        if (formExercice) {
                            formExercice.reset();
                            if (intituleInput) intituleInput.value = '';
                            if (dateFinInput) dateFinInput.dataset.autoFilled = '0';
                            // Réinitialiser les messages d'erreur
                            document.querySelectorAll('.is-invalid').forEach(el => {
                                el.classList.remove('is-invalid');
                            });
                            document.querySelectorAll('.invalid-feedback').forEach(el => {
                                el.remove();
                            });
                            modalCreate.querySelectorAll('[data-alerte-exercice]').forEach(el => el.remove());
                        }
                    });
                }

            });

</script>

@include('components.dates_francaises', ['champs' => '#date_debut, #date_fin, #filter-date-debut, #filter-date-fin'])
</body>

</html>