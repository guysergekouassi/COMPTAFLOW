<!DOCTYPE html>
{{--
    Grand livre analytique — même page que le grand livre général : la liste
    des grands livres produits, « Générer Grand Livre » ouvre la sélection
    (période, axe ou tous les axes, plage de sections ou toutes), et l'aperçu
    montre les mouvements à l'écran avant d'en faire un fichier.
--}}
<html lang="fr" class="layout-menu-fixed layout-compact">

@include('components.head')

@php
    $debutEx = $exerciceActif ? \Carbon\Carbon::parse($exerciceActif->date_debut)->format('Y-m-d') : '';
    $finEx = $exerciceActif ? \Carbon\Carbon::parse($exerciceActif->date_fin)->format('Y-m-d') : '';
@endphp

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            @include('components.sidebar')

            <div class="layout-page">
                @include('components.header', ['page_title' => 'Grand Livre <span class="text-gradient">Analytique</span> <a href="' . route('analytique.etats', ['onglet' => 'grand_livre']) . '" class="inline-block px-3 py-0.5 text-xs font-bold tracking-widest text-blue-700 uppercase bg-blue-50 rounded-full ml-3" style="text-decoration:none;">États analytiques</a>'])

                <div class="content-wrapper">
                    <div class="container-fluid flex-grow-1 container-p-y">
                        <div class="text-center mb-8 -mt-4">
                            <p class="text-slate-500 font-medium max-w-xl mx-auto">
                                Le détail des mouvements de chaque section analytique, avec le solde qui court.
                            </p>
                        </div>

                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show mb-6 rounded-2xl shadow-sm border-0 bg-green-50 text-green-800" role="alert">
                                <div class="flex items-center gap-3"><i class="fas fa-check-circle text-xl"></i><span class="font-medium">{{ session('success') }}</span></div>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                            </div>
                        @endif
                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show mb-6 rounded-2xl shadow-sm border-0 bg-red-50 text-red-800" role="alert">
                                <div class="flex items-center gap-3"><i class="fas fa-exclamation-circle text-xl"></i><span class="font-medium">{{ session('error') }}</span></div>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                            </div>
                        @endif

                        <div class="flex justify-between items-center mb-8 w-full gap-4">
                            <div class="flex items-center gap-3">
                                <button type="button" onclick="document.getElementById('panneauFiltre').classList.toggle('d-none')"
                                    class="btn-action flex items-center gap-2 px-6 py-3 bg-white border border-slate-200 rounded-2xl text-slate-700 font-semibold text-sm">
                                    <i class="fas fa-filter text-blue-600"></i> Filtrer
                                </button>
                                @if ($exerciceActif)
                                    <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-blue-50 text-blue-700 text-xs font-bold">
                                        <i class="bx bx-calendar"></i>{{ $exerciceActif->intitule }}
                                    </span>
                                @endif
                            </div>
                            <div class="flex items-center justify-end gap-3">
                                <button type="button" data-bs-toggle="modal" data-bs-target="#modalCenterCreate"
                                    class="btn-action flex items-center gap-2 px-6 py-3 bg-blue-700 text-white rounded-2xl font-semibold text-sm border-0 shadow-lg shadow-blue-200">
                                    <i class="fas fa-file-export"></i> Générer Grand Livre
                                </button>
                            </div>
                        </div>

                        <div id="panneauFiltre" class="d-none mb-8">
                            <div class="glass-card p-6">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <input type="text" id="filtreTexte" placeholder="Filtrer par axe ou section…" oninput="filtrerListe()"
                                        class="w-full px-4 py-3 bg-white border border-slate-200 rounded-2xl outline-none shadow-sm">
                                    <select id="filtreFormat" onchange="filtrerListe()" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-2xl outline-none shadow-sm">
                                        <option value="">Tous les formats</option><option value="pdf">PDF</option><option value="excel">Excel</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="glass-card overflow-hidden">
                            <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center">
                                <div>
                                    <h3 class="text-lg font-bold text-slate-800 mb-0">Grand Livre Analytique</h3>
                                    <p class="text-sm text-slate-500 mb-0">Les grands livres produits, à consulter ou télécharger</p>
                                </div>
                                <span class="inline-flex px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-bold">{{ $rapports->count() }} grand(s) livre(s)</span>
                            </div>
                            <div class="scrollable-table-wrap">
                                <table class="w-full text-left table-premium" id="listeRapports">
                                    <thead>
                                        <tr>
                                            <th>Période</th><th>Date de génération</th><th>Axe</th><th>Section(s)</th><th>Mouvements</th><th>Format</th><th>Fichier</th><th class="text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-50">
                                    @forelse ($rapports as $rapport)
                                        <tr class="table-row" data-texte="{{ strtolower($rapport->axe_libelle . ' ' . $rapport->section_de_libelle . ' ' . $rapport->section_a_libelle) }}" data-format="{{ $rapport->format }}">
                                            <td class="font-medium text-slate-700">
                                                @if ($rapport->toute_periode || !$rapport->date_debut)
                                                    Tout l'exercice
                                                @else
                                                    {{ \Carbon\Carbon::parse($rapport->date_debut)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($rapport->date_fin)->format('d/m/Y') }}
                                                @endif
                                            </td>
                                            <td class="text-slate-600">{{ $rapport->created_at->format('d/m/Y H:i') }}<br><small class="text-slate-400">{{ $rapport->user?->name }}</small></td>
                                            <td><span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700">{{ $rapport->axe_libelle ?? '—' }}</span></td>
                                            <td class="text-slate-600 text-sm">@if ($rapport->toutes_sections || !$rapport->section_de_libelle) Toutes les sections @else {{ $rapport->section_de_libelle }}@if ($rapport->section_a_libelle && $rapport->section_a_libelle !== $rapport->section_de_libelle) <i class="bx bx-right-arrow-alt"></i> {{ $rapport->section_a_libelle }}@endif @endif</td>
                                            <td class="font-mono text-sm text-slate-600">{{ number_format($rapport->nb_mouvements ?? 0, 0, ',', ' ') }}</td>
                                            <td><span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 uppercase">{{ $rapport->format }}</span></td>
                                            <td>
                                                @if ($rapport->fichier)
                                                    <a href="{{ asset('rapports_analytiques/' . $rapport->fichier) }}" target="_blank" class="inline-flex items-center gap-2 text-blue-600 hover:text-blue-800 font-semibold">
                                                        <i class="fas {{ $rapport->format === 'excel' ? 'fa-file-excel' : 'fa-file-pdf' }} text-xl"></i>
                                                        <span class="text-sm underline decoration-blue-200 underline-offset-4">Télécharger</span>
                                                    </a>
                                                @endif
                                            </td>
                                            <td class="text-right">
                                                <div class="flex justify-end gap-2">
                                                    <button type="button" title="Consulter à l'écran"
                                                        class="w-8 h-8 flex items-center justify-center rounded-lg border border-blue-100 text-blue-600 hover:bg-blue-50 bg-white shadow-sm"
                                                        data-consulter="{{ json_encode($rapport->parametres()) }}">
                                                        <i class="bx bx-show"></i>
                                                    </button>
                                                    <form method="POST" action="{{ route('analytique.grand_livre.destroy', $rapport->id) }}" onsubmit="return confirm('Supprimer ce grand livre ?')">
                                                        @csrf @method('DELETE')
                                                        <button class="w-8 h-8 flex items-center justify-center rounded-lg border border-red-100 text-red-500 hover:bg-red-50 bg-white shadow-sm"><i class="bx bx-trash"></i></button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="8" class="py-12 text-center text-slate-500">
                                            <div class="flex flex-col items-center gap-3">
                                                <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center text-slate-300"><i class="bx bx-file-blank text-3xl"></i></div>
                                                <span class="font-medium">Aucun grand livre analytique généré pour le moment.</span>
                                            </div>
                                        </td></tr>
                                    @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
    </div>

    @include('components.footer')

    {{-- Fenêtre de sélection : la même que la balance générale --}}
    <div class="modal fade" id="modalCenterCreate" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl" role="document">
            <form method="POST" action="{{ route('analytique.grand_livre.generate') }}" id="formGrandLivre" class="w-100">
                @csrf
                <div class="modal-content premium-modal-content-wide" style="padding:1.5rem 2rem;max-height:88vh;display:flex;flex-direction:column;overflow:hidden">
                    <div class="text-center mb-4 position-relative">
                        <button type="button" class="btn-close position-absolute end-0 top-0" data-bs-dismiss="modal" aria-label="Fermer"></button>
                        <div class="d-inline-flex align-items-center justify-content-center mb-3" style="width:60px;height:60px;background:linear-gradient(135deg,#1e40af 0%,#3b82f6 100%);border-radius:16px;box-shadow:0 8px 16px rgba(30,64,175,.2)">
                            <i class="bx bx-git-branch" style="font-size:28px;color:#fff"></i>
                        </div>
                        <h1 class="text-slate-900" style="font-size:1.75rem;font-weight:800;margin-bottom:.4rem">Générer un <span class="text-blue-gradient-premium">Grand livre analytique</span></h1>
                        <p class="text-muted mb-0" style="font-size:.9rem">Choisissez la période, l'axe et les sections</p>
                    </div>

                    <div class="modal-body" style="flex:1;overflow-y:auto;padding:.5rem">
                        <div class="row g-4">
                            <div class="col-12"><div class="card border-0 shadow-sm bloc-param"><div class="card-body p-4">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div class="d-flex align-items-center"><div class="bloc-ic me-3"><i class="bx bx-calendar"></i></div><h6 class="mb-0" style="font-weight:700">Période</h6></div>
                                    <label class="bascule form-check form-switch"><input class="form-check-input" type="checkbox" name="toute_periode" value="1" id="toutePeriode"> Tout l'exercice</label>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6"><label class="input-label-premium" for="date_debut">Date de début</label>
                                        <input type="date" id="date_debut" name="date_debut" class="input-field-premium" value="{{ $debutEx }}" min="{{ $debutEx }}" max="{{ $finEx }}"></div>
                                    <div class="col-md-6"><label class="input-label-premium" for="date_fin">Date de fin</label>
                                        <input type="date" id="date_fin" name="date_fin" class="input-field-premium" value="{{ $finEx }}" min="{{ $debutEx }}" max="{{ $finEx }}"></div>
                                </div>
                            </div></div></div>

                            <div class="col-12"><div class="card border-0 shadow-sm bloc-param"><div class="card-body p-4">
                                <div class="d-flex align-items-center mb-3"><div class="bloc-ic me-3"><i class="bx bx-sitemap"></i></div><h6 class="mb-0" style="font-weight:700">Axe et sections</h6></div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="d-flex justify-content-between align-items-center"><label class="input-label-premium" for="axe_id">Axe analytique</label>
                                            <label class="bascule form-check form-switch mb-1"><input class="form-check-input" type="checkbox" name="tous_axes" value="1" id="tousAxes"> Tous les axes</label></div>
                                        <select id="axe_id" name="axe_id" class="input-field-premium">
                                            @foreach ($axes as $axe)
                                                <option value="{{ $axe->id }}">{{ $axe->libelle }} ({{ $axe->code }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6 d-flex align-items-end justify-content-end">
                                        <label class="bascule form-check form-switch mb-3"><input class="form-check-input" type="checkbox" name="toutes_sections" value="1" id="toutesSections" checked> Toutes les sections</label>
                                    </div>
                                    <div class="col-md-6"><label class="input-label-premium" for="section_de_id">De la section</label>
                                        <select id="section_de_id" name="section_de_id" class="input-field-premium sections-axe">
                                            @foreach ($sections as $s)
                                                <option value="{{ $s->id }}" data-axe="{{ $s->axe_id }}">{{ $s->code }} — {{ $s->libelle }}</option>
                                            @endforeach
                                        </select></div>
                                    <div class="col-md-6"><label class="input-label-premium" for="section_a_id">À la section</label>
                                        <select id="section_a_id" name="section_a_id" class="input-field-premium sections-axe" data-derniere="1">
                                            @foreach ($sections as $s)
                                                <option value="{{ $s->id }}" data-axe="{{ $s->axe_id }}">{{ $s->code }} — {{ $s->libelle }}</option>
                                            @endforeach
                                        </select></div>
                                </div>
                                @if ($axes->isEmpty())
                                    <div class="alert alert-warning mt-3 mb-0">Aucun axe analytique : créez d'abord vos axes et sections dans le plan analytique.</div>
                                @endif
                            </div></div></div>

                            <div class="col-12"><div class="card border-0 shadow-sm bloc-param"><div class="card-body p-4">
                                <div class="d-flex align-items-center mb-3"><div class="bloc-ic me-3"><i class="bx bx-cog"></i></div><h6 class="mb-0" style="font-weight:700">Options de génération</h6></div>
                                <div class="row g-3"><div class="col-md-6"><label class="input-label-premium" for="format">Format de sortie</label>
                                    <select id="format" name="format" class="input-field-premium"><option value="pdf">📄 PDF</option><option value="excel">📊 EXCEL</option></select></div></div>
                            </div></div></div>
                        </div>
                    </div>

                    <div class="d-flex gap-3 mt-3 pt-3" style="border-top:1px solid #e2e8f0">
                        <button type="button" class="btn btn-cancel-premium flex-fill" data-bs-dismiss="modal"><i class="bx bx-x me-2"></i>Annuler</button>
                        <button type="button" class="btn btn-info flex-fill" id="btnApercu" style="border-radius:12px;font-weight:700"><i class="bx bx-show me-2"></i>Prévisualiser</button>
                        <button type="submit" class="btn-save-premium flex-fill"><i class="bx bx-check me-2"></i>Générer</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @include('analytique.reports.partials.etat_commun', [
        'apercuUrl' => route('analytique.grand_livre.apercu'),
        'titreApercu' => 'Grand livre <span class="text-blue-gradient-premium">analytique</span>',
    ])

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        abLierBascule('toutePeriode', ['date_debut', 'date_fin']);
        abLierBascule('tousAxes', ['axe_id']);
        abLierBascule('toutesSections', ['section_de_id', 'section_a_id']);

        // Les sections proposées suivent l'axe choisi (toutes si « Tous les axes »).
        const axe = document.getElementById('axe_id'), tous = document.getElementById('tousAxes');
        function filtrerSections() {
            document.querySelectorAll('.sections-axe').forEach(select => {
                const visibles = Array.from(select.options).filter(o => {
                    o.hidden = !(tous.checked || o.dataset.axe === axe.value);
                    return !o.hidden;
                });
                if (visibles.length) {
                    select.value = (select.dataset.derniere ? visibles[visibles.length - 1] : visibles[0]).value;
                }
            });
        }
        axe.addEventListener('change', filtrerSections);
        tous.addEventListener('change', filtrerSections);
        filtrerSections();

        document.getElementById('btnApercu').addEventListener('click', function () {
            const form = document.getElementById('formGrandLivre');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCenterCreate')).hide();
            abOuvrirApercu(new FormData(form), form);
        });
    });

    function filtrerListe() {
        const t = document.getElementById('filtreTexte').value.toLowerCase(), f = document.getElementById('filtreFormat').value;
        document.querySelectorAll('#listeRapports tbody tr[data-texte]').forEach(l => {
            l.style.display = (!t || l.dataset.texte.includes(t)) && (!f || l.dataset.format === f) ? '' : 'none';
        });
    }
    </script>
</body>
</html>
