{{-- Sans déclaration de type, le navigateur passait en mode « quirks » : le corps de page
     devenait lui-même la zone de défilement et la page longue ne défilait plus. --}}
<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">

@include('components.head')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/boxicons/2.1.4/css/boxicons.min.css" />

<style>
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@200;300;400;500;600;700;800&display=swap');

    body {
        background-color: #f1f5f9;
        font-family: 'Plus Jakarta Sans', sans-serif;
    }

    .master-header {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        border-radius: 24px;
        padding: 3rem;
        color: white;
        margin-bottom: 2rem;
        position: relative;
        overflow: hidden;
    }

    .glass-table-card {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.5);
        border-radius: 24px;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.05);
    }

    .btn-premium {
        background: #1d4ed8;
        color: white;
        border: none;
        padding: 0.8rem 2rem;
        border-radius: 12px;
        font-weight: 700;
        transition: all 0.3s ease;
    }
    .btn-premium:hover {
        background: #1e40af;
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(29, 78, 216, 0.3);
    }

    .badge-info-gold {
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #fde68a;
        padding: 0.5rem 1rem;
        border-radius: 30px;
        font-weight: 700;
        font-size: 0.7rem;
        text-transform: uppercase;
    }

    /* Premium Modal Design */
    .premium-modal-content {
        background: rgba(255, 255, 255, 0.98);
        backdrop-filter: blur(15px);
        border: 1px solid rgba(255, 255, 255, 1);
        border-radius: 20px;
        box-shadow: 0 20px 30px -10px rgba(0, 0, 0, 0.1);
        width: 400px !important;
        max-width: 400px !important;
        margin: auto !important;
        padding: 1.25rem !important;
    }
    .premium-modal-dialog {
        width: 400px !important;
        max-width: 400px !important;
        margin: 1.75rem auto !important;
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
</style>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            @include('components.sidebar')
            <div class="layout-page">
                @include('components.header', ['page_title' => 'Modèle <span class="text-primary">Master</span> du Plan Comptable'])

                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y">

                        @include('components.messages_session')

                        <div class="master-header shadow-2xl">
                            <div class="row align-items-center">
                                <div class="col-lg-8">
                                    <span class="badge-info-gold mb-4 d-inline-block">Architecture du Groupe</span>
                                    <h1 class="text-white font-black mb-2 tracking-tighter">Modèle de Plan Comptable</h1>
                                    <p class="opacity-70 font-medium">Configurez ici le plan comptable de référence qui sera chargé par vos filiales. Toute modification ici sera disponible en "chargement" pour les comptables.</p>
                                </div>
                                <div class="col-lg-4 text-end d-flex flex-column gap-2 border-start border-white/10 ps-6">
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-premium w-100" data-bs-toggle="modal" data-bs-target="#modalCenterCreate">
                                            <i class="fa-solid fa-plus me-2"></i> Ajouter un compte général
                                        </button>
                                        <button type="button" class="btn btn-danger rounded-xl px-4 py-3" title="Annuler / Vider le plan" data-bs-toggle="modal" data-bs-target="#modalConfirmResetPlan">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </div>

                                    <div class="d-flex flex-column gap-2 mt-2">
                                        <div class="row g-2">
                                            <div class="col-6">
                                                <form action="{{ route('admin.config.load_syscohada6') }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline-light w-100 border-2 font-bold text-[9px] px-1 py-2" 
                                                        {{ ($mainCompany->account_digits != 6 && !empty($mainCompany->account_digits)) ? 'disabled' : '' }} 
                                                        title="{{ $hasAccounts ? 'Ajoute les comptes SYSCOHADA à 6 chiffres qui manquent : les comptes existants ne sont ni écrasés ni dupliqués' : 'Comptes à 6 chiffres avec padding' }}">
                                                       {{ $hasAccounts ? 'COMPLÉTER LE PLAN EXISTANT (6 CHIFFRES)' : 'COMPTES À 6 CHIFFRES' }}
                                                    </button>
                                                </form>
                                            </div>
                                            <div class="col-6">
                                                <form action="{{ route('admin.config.load_syscohada8') }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="btn btn-outline-light w-100 border-2 font-bold text-[9px] px-1 py-2" 
                                                        {{ ($mainCompany->account_digits != 8 && !empty($mainCompany->account_digits)) ? 'disabled' : '' }} 
                                                        title="{{ $hasAccounts ? 'Ajoute les comptes SYSCOHADA à 8 chiffres qui manquent : les comptes existants ne sont ni écrasés ni dupliqués' : 'Comptes à 8 chiffres avec préfixe' }}">
                                                       {{ $hasAccounts ? 'COMPLÉTER LE PLAN EXISTANT (8 CHIFFRES)' : 'COMPTES À 8 CHIFFRES' }}
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                        <button class="btn btn-outline-warning w-100 border-2 font-black rounded-xl" data-bs-toggle="modal" data-bs-target="#modalLengthConfig">
                                            <i class="fa-solid fa-gears me-2"></i> Configurer Longueur (Actuelle: {{ $mainCompany->account_digits ?? '8' }})
                                        </button>
                                    </div>

                                    <button class="btn btn-outline-light w-100 border-2 font-black rounded-xl" data-bs-toggle="modal" data-bs-target="#modalImportAccounts"
                                        title="{{ $hasAccounts ? 'Les comptes déjà présents sont conservés : seuls les nouveaux numéros sont ajoutés' : '' }}">
                                        <i class="fa-solid fa-file-import me-2"></i> {{ $hasAccounts ? 'Compléter par import (Excel/CSV)' : 'Importer Comptes (Excel/CSV)' }}
                                    </button>
                                </div>
                            </div>
                            <div class="position-absolute end-0 top-0 opacity-10" style="pointer-events: none; opacity: 0.1; transform: translate(20%, -20%) rotate(-15deg);" aria-hidden="true">
                                <i class="fa-solid fa-book-bookmark fa-10x"></i>
                            </div>
                        </div>

                        <div class="glass-table-card overflow-hidden">
                            <div class="p-8 border-b border-slate-100 d-flex justify-content-between align-items-center bg-white">
                                <div>
                                    <h4 class="font-black mb-0">Nomenclature de Référence</h4>
                                    <p class="text-slate-400 text-sm mb-0">Basé sur les normes SYSCOHADA en vigueur.</p>
                                </div>
                                <form method="POST" action="{{ route('plan_comptable.analytique.deduire') }}" class="m-0">
                                    @csrf
                                    <button type="submit" class="btn btn-sm rounded-pill font-bold" style="background:#eef2ff;color:#4338ca;border:1px solid #c7d2fe;" title="Marque « Saisie analytique » les comptes qui ont déjà été ventilés dans les écritures">
                                        <i class="fa-solid fa-chart-pie me-1"></i> Marquer les comptes déjà ventilés
                                    </button>
                                </form>
                            </div>

                            @include('components.filtre_colonnes', [
                                'corps' => '#corpsPlanComptable',
                                'nom' => 'comptes',
                                'filtres' => [
                                    ['cle' => 'compte', 'libelle' => 'Compte', 'mode' => 'debut'],
                                    ['cle' => 'intitule', 'libelle' => 'Intitulé'],
                                    ['cle' => 'classe', 'libelle' => 'Classe', 'type' => 'liste'],
                                    ['cle' => 'usage', 'libelle' => 'Utilisé par', 'type' => 'liste'],
                                ],
                            ])

                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="bg-slate-50">
                                        <tr>
                                            <th class="ps-8 py-5 text-uppercase text-xs font-black text-slate-400">Compte</th>
                                            <th class="py-5 text-uppercase text-xs font-black text-slate-400">Intitule</th>
                                            <th class="py-5 text-uppercase text-xs font-black text-slate-400 text-center">Utilisé par</th>
                                            <th class="pe-8 py-5 text-uppercase text-xs font-black text-slate-400 text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white" id="corpsPlanComptable">
                                        @foreach($plansComptables as $plan)
                                        <tr data-f-compte="{{ $plan->numero_de_compte }}" data-f-intitule="{{ $plan->intitule }}"
                                            data-f-classe="Classe {{ substr((string) $plan->numero_de_compte, 0, 1) }}" data-f-usage="Standard">
                                            <td class="ps-8 py-6">
                                                <div class="d-flex flex-column">
                                                    <div class="d-flex align-items-center gap-2 mb-1">
                                                        <i class="fa-solid fa-pen text-primary fs-small"></i>
                                                        <span class="font-black text-blue-600 fs-5">{{ $plan->numero_de_compte }}</span>
                                                    </div>
                                                    @if(!empty($plan->numero_original))
                                                        <div class="text-[10px] text-slate-400 font-medium italic d-flex align-items-center gap-1">
                                                            <i class="fa-solid fa-file-import text-[8px]"></i> Original: {{ $plan->numero_original }}
                                                        </div>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="py-6">
                                                <span class="font-bold text-slate-700">{{ $plan->intitule }}</span>
                                                <div class="text-xs text-slate-400">Synchronisation Automatique</div>
                                            </td>
                                            <td class="py-6 text-center">
                                                <span class="badge bg-slate-100 text-slate-600 rounded-pill font-bold">Standard</span>
                                                @if(!empty($plan->saisie_analytique))
                                                    <span class="badge rounded-pill font-bold" style="background:#eef2ff;color:#4338ca;" title="La ventilation s'ouvre dès que le compte est choisi en saisie"><i class="fa-solid fa-chart-pie me-1"></i>Saisie analytique</span>
                                                @endif
                                            </td>
                                            <td class="pe-8 py-6 text-end">
                                                <div class="btn-group">
                                                    <button class="btn btn-icon btn-sm btn-outline-primary border-0 rounded-circle" onclick="editAccount({{ $plan->id }}, '{{ $plan->numero_de_compte }}', '{{ addslashes($plan->intitule) }}', {{ !empty($plan->saisie_analytique) ? 'true' : 'false' }})" title="Modifier"><i class="fa-solid fa-pen-to-square"></i></button>
                                                     <button type="button" class="btn btn-icon btn-sm btn-outline-danger border-0 rounded-circle" 
                                                         title="Supprimer"
                                                         data-bs-toggle="modal" 
                                                         data-bs-target="#deleteConfirmationModal"
                                                         data-name="{{ $plan->numero_de_compte }} - {{ $plan->intitule }}"
                                                         data-url="{{ route('admin.config.delete_account', $plan->id) }}">
                                                         <i class="fa-solid fa-trash-can"></i>
                                                     </button>
                                                </div>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="p-6 bg-slate-50 text-center">
                                <p class="text-xs text-slate-400 mb-0 font-medium">Ce modèle sert de base pour toutes les entités de votre groupe.</p>
                            </div>
                        </div>

                    </div>
                    @include('components.footer')
                </div>
            </div>
        </div>
    </div>
    </div>

    <!-- Modal Length Config -->
    <div class="modal fade" id="modalLengthConfig" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-2xl rounded-3xl overflow-hidden">
                <form action="{{ route('admin.config.update_settings') }}" method="POST">
                    @csrf
                    <div class="modal-header bg-slate-900 p-6">
                        <h5 class="modal-title text-white font-black">Configuration de la Longueur</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-8">
                        <div class="row g-6">
                            <div class="col-12 text-center mb-4">
                                <p class="text-slate-500">Définissez le nombre de chiffres attendus pour vos comptes. Ce paramètre imposera une validation lors de l'importation.</p>
                            </div>
                            <div class="col-12">
                                <label class="form-label font-black text-slate-700 uppercase text-xs">Longueur des Comptes</label>
                                <select name="account_digits" class="form-select border-slate-200 py-3 rounded-xl focus:border-primary shadow-none font-bold">
                                    @foreach([6,8,10,12] as $digit)
                                        <option value="{{ $digit }}" {{ ($mainCompany->account_digits ?? 8) == $digit ? 'selected' : '' }}>{{ $digit }} chiffres</option>
                                    @endforeach
                                </select>
                            </div>
                            <input type="hidden" name="accounting_system" value="{{ $mainCompany->accounting_system ?? 'SYSCOHADA' }}">
                        </div>
                    </div>
                    <div class="modal-footer bg-slate-50 p-6 border-0">
                        <button type="button" class="btn btn-outline-secondary font-bold px-6 py-3 rounded-xl" data-bs-dismiss="modal">Fermer</button>
                        <button type="submit" class="btn btn-primary font-black px-8 py-3 rounded-xl shadow-lg shadow-primary/20">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function toggleSeqFields(value) {
            document.getElementById('seqFields').classList.toggle('d-none', value === 'non');
        }
    </script>

    <!-- Modal Create -->
    <div class="modal fade" id="modalCenterCreate" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-2xl rounded-3xl overflow-hidden">
                <form action="{{ route('admin.config.store_account') }}" method="POST">
                    @csrf
                    <div class="modal-header bg-slate-900 p-6">
                        <h5 class="modal-title text-white font-black" id="modalCenterTitle">Nouveau Compte Master</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-8">
                        <div class="row g-6">
                            <div class="col-12">
                                <label class="form-label font-black text-slate-700">Numéro de compte <span class="text-primary">({{ $mainCompany->account_digits ?? 8 }} chiffres)</span></label>
                                <input type="text" name="numero_de_compte" class="form-control border-slate-200 py-3 rounded-xl shadow-none focus:border-primary" 
                                    placeholder="Ex: {{ str_pad('601', $mainCompany->account_digits ?? 8, '0', STR_PAD_RIGHT) }}" 
                                    minlength="{{ $mainCompany->account_digits ?? 8 }}" 
                                    maxlength="{{ $mainCompany->account_digits ?? 8 }}" 
                                    pattern="\d+" 
                                    required>
                                <div class="form-text text-xs mt-2">Le numéro doit comporter exactement {{ $mainCompany->account_digits ?? 8 }} chiffres.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label font-black text-slate-700">Intitulé du compte</label>
                                <input type="text" name="intitule" class="form-control border-slate-200 py-3 rounded-xl shadow-none focus:border-primary" placeholder="Ex: ACHATS DE MARCHANDISES" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-slate-50 p-6 border-0">
                        <button type="button" class="btn btn-outline-secondary font-bold px-6 py-3 rounded-xl" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary font-black px-8 py-3 rounded-xl shadow-lg shadow-primary/20">Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Import -->
    <div class="modal fade" id="modalImportAccounts" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-2xl rounded-3xl overflow-hidden">
                <form action="{{ route('admin.import.upload') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="type" value="initial">
                    <input type="hidden" name="source" value="auto">
                    <div class="modal-header bg-slate-900 p-6">
                        <h5 class="modal-title text-white font-black">Importer des Comptes</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-8">
                        <div class="bg-blue-50 p-6 rounded-2xl mb-6">
                            <h6 class="font-black text-blue-800 mb-2"><i class="fa-solid fa-circle-info me-2"></i> Format Requis</h6>
                            <p class="text-sm text-blue-600 mb-0">Votre fichier doit contenir les colonnes : <strong>numero_de_compte</strong> et <strong>intitule</strong>.</p>
                        </div>
                        <div class="col-12">
                            <label class="form-label font-black text-slate-700">Sélectionner le fichier (Excel/CSV)</label>
                            <input type="file" name="file" class="form-control border-slate-200 py-3 rounded-xl" required>
                        </div>
                    </div>
                    <div class="modal-footer bg-slate-50 p-6 border-0 justify-content-between">
                        <button type="button" class="btn btn-warning font-bold px-6 py-3 rounded-xl" data-bs-toggle="modal" data-bs-target="#modalImportInstructions">
                            <i class="fa-solid fa-graduation-cap me-2"></i> Instructions
                        </button>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-secondary font-bold px-6 py-3 rounded-xl" data-bs-dismiss="modal">Fermer</button>
                            <button type="submit" class="btn btn-primary font-black px-8 py-3 rounded-xl shadow-lg shadow-primary/20">Lancer l'importation</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Account -->
    <div class="modal fade" id="modalEditAccount" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-2xl rounded-3xl overflow-hidden">
                <form id="editAccountForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-header bg-slate-900 p-6">
                        <h5 class="modal-title text-white font-black">Modifier Compte Master</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-8">
                        <div class="row g-6">
                            <div class="col-12">
                                <label class="form-label font-black text-slate-700">Numéro de compte <span class="text-primary">({{ $mainCompany->account_digits ?? 8 }} chiffres)</span></label>
                                <input type="text" name="numero_de_compte" id="edit_numero_de_compte" class="form-control border-slate-200 py-3 rounded-xl shadow-none focus:border-primary" 
                                    minlength="{{ $mainCompany->account_digits ?? 8 }}" 
                                    maxlength="{{ $mainCompany->account_digits ?? 8 }}" 
                                    pattern="\d+" 
                                    required>
                            </div>
                            <div class="col-12">
                                <label class="form-label font-black text-slate-700">Intitulé du compte</label>
                                <input type="text" name="intitule" id="edit_intitule" class="form-control border-slate-200 py-3 rounded-xl shadow-none focus:border-primary" required>
                            </div>
                            @if(\App\Services\Analytique\ComptesAnalytiques::colonnePresente())
                            <div class="col-12">
                                <label class="form-label font-black text-slate-700">Saisie analytique</label>
                                <select name="saisie_analytique" id="edit_saisie_analytique" class="form-select border-slate-200 py-3 rounded-xl shadow-none">
                                    <option value="non">Non : ventilation libre</option>
                                    <option value="oui">Oui : la ventilation s'ouvre dès que le compte est choisi en saisie</option>
                                </select>
                            </div>
                            @endif
                        </div>
                    </div>
                    <div class="modal-footer bg-slate-50 p-6 border-0">
                        <button type="button" class="btn btn-outline-secondary font-bold px-6 py-3 rounded-xl" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary font-black px-8 py-3 rounded-xl shadow-lg shadow-primary/20">Mettre à jour</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de confirmation de réinitialisation (Vider) -->
    <div class="modal fade" id="modalConfirmResetPlan" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content premium-modal-content">
                <!-- Header -->
                <div class="text-center mb-6 position-relative">
                    <button type="button" class="btn-close position-absolute end-0 top-0" data-bs-dismiss="modal" aria-label="Fermer"></button>
                    <div class="w-12 h-12 bg-red-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                    </div>
                    <h1 class="text-xl font-extrabold tracking-tight text-slate-900">
                        Vider le <span class="text-red-600">Plan Comptable</span>
                    </h1>
                </div>

                <div class="text-center space-y-3 mb-8">
                    <p class="text-slate-500 text-sm font-medium leading-relaxed">
                        Êtes-vous sûr de vouloir vider tout le plan comptable master ? Les comptes liés à des écritures comptables seront conservés pour préserver l'intégrité de vos données.
                    </p>
                </div>

                <!-- Actions -->
                <div class="grid grid-cols-2 gap-4">
                    <button type="button" class="btn-cancel-premium" data-bs-dismiss="modal">
                        Annuler
                    </button>
                    <form action="{{ route('admin.config.reset_plan') }}" method="POST" class="w-full">
                        @csrf
                        <button type="submit" class="btn-save-premium !bg-red-600 hover:!bg-red-700 shadow-red-200">
                            Vider tout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de confirmation de suppression -->
    <div class="modal fade" id="deleteConfirmationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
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
                        Êtes-vous sûr de vouloir supprimer ce compte ? Cette action est irréversible.
                    </p>
                    <div id="accountToDeleteName" class="text-slate-900 font-bold"></div>
                </div>

                <!-- Actions -->
                <div class="grid grid-cols-2 gap-4">
                    <button type="button" class="btn-cancel-premium" data-bs-dismiss="modal">
                        Annuler
                    </button>
                    <form id="deleteAccountForm" method="POST" action="" class="w-full">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-save-premium !bg-red-600 hover:!bg-red-700 shadow-red-200">
                            Supprimer
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Gestion de la modale de suppression
        document.addEventListener('DOMContentLoaded', function() {
            const deleteModal = document.getElementById('deleteConfirmationModal');
            if (deleteModal) {
                deleteModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    const name = button.getAttribute('data-name');
                    const url = button.getAttribute('data-url');
                    
                    const modalName = deleteModal.querySelector('#accountToDeleteName');
                    const modalForm = deleteModal.querySelector('#deleteAccountForm');
                    
                    modalName.textContent = name;
                    modalForm.action = url;
                });
            }
        });

        // Fonction pour éditer un compte
        function editAccount(id, numero, intitule, analytique) {
            const form = document.getElementById('editAccountForm');
            form.action = `/admin/config/update-account/${id}`;
            
            document.getElementById('edit_numero_de_compte').value = numero;
            document.getElementById('edit_intitule').value = intitule;
            const ana = document.getElementById('edit_saisie_analytique');
            if (ana) ana.value = analytique ? 'oui' : 'non';
            
            new bootstrap.Modal(document.getElementById('modalEditAccount')).show();
        }
    </script>
    @include('components.import_instructions_plan')
</body>
</html>
