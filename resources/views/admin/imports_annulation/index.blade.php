<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact">
@include('components.head')
<style>
    .annul-table thead th {
        background: #f8fafc;
        text-transform: uppercase;
        font-size: 0.72rem;
        letter-spacing: 0.05em;
        font-weight: 700;
        color: #64748b;
        border-top: none;
    }
    .annul-row:hover { background-color: rgba(239, 68, 68, 0.02) !important; }
    .annul-row.choisi { background-color: rgba(239, 68, 68, 0.05) !important; }
    .annul-badge {
        padding: 0.35rem 0.7rem;
        border-radius: 8px;
        font-size: 0.68rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }
    .bg-valide { background: #ecfdf5; color: #059669; }
    .bg-annule { background: #f1f5f9; color: #64748b; }
    .bg-ensemble { background: #fef3c7; color: #b45309; }
    .barre-choix {
        position: sticky; bottom: 1rem; z-index: 10;
        background: #0f172a; color: #fff; border-radius: 16px;
        padding: 0.9rem 1.25rem; box-shadow: 0 10px 30px rgba(15, 23, 42, 0.25);
    }
</style>
<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            @include('components.sidebar')
            <div class="layout-page">
                @include('components.header', ['page_title' => 'Annulation <span class="text-danger">d\'imports</span>'])
                <div class="content-wrapper">
                    <div class="container-xxl flex-grow-1 container-p-y">

                        @if(session('success'))
                            <div class="alert alert-success rounded-4 mb-4"><i class="fa-solid fa-circle-check me-2"></i>{{ session('success') }}</div>
                        @endif
                        @if(session('error'))
                            <div class="alert alert-danger rounded-4 mb-4"><i class="fa-solid fa-triangle-exclamation me-2"></i>{{ session('error') }}</div>
                        @endif

                        {{-- En-tête --}}
                        <div class="bg-white p-6 rounded-[24px] shadow-sm border border-slate-100 mb-6">
                            <h4 class="font-black mb-1 text-slate-800">Annulation d'imports</h4>
                            <p class="text-slate-500 mb-0">
                                Un import d'écritures validé par erreur dans
                                <strong>{{ $company->company_name ?? 'cette comptabilité' }}</strong> se retire ici, avec ses ventilations analytiques.
                                Les écritures enregistrées avant lui — les reports à nouveau notamment — ne sont jamais touchées.
                                Cochez plusieurs imports pour les annuler ensemble.
                            </p>
                        </div>

                        <form id="formAnnulation" method="POST" action="{{ route('admin.imports.annulation.annuler') }}">
                            @csrf
                            <div class="bg-white rounded-[24px] shadow-sm border border-slate-100 overflow-hidden mb-4">
                                <div class="table-responsive">
                                    <table class="table annul-table mb-0">
                                        <thead>
                                            <tr>
                                                <th class="ps-6" style="width:40px;"></th>
                                                <th>Import</th>
                                                <th>Validé le</th>
                                                <th>Par</th>
                                                <th>Fichier</th>
                                                <th class="text-end">Écritures</th>
                                                <th>État</th>
                                                <th class="text-end pe-6">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($imports as $import)
                                                @php
                                                    $annonce = \App\Services\Import\AnnulationImport::annonce($import);
                                                    $valide = $import->status === 'committed';
                                                    $ensemble = $avec[$import->id] ?? [];
                                                @endphp
                                                <tr class="annul-row" data-id="{{ $import->id }}">
                                                    <td class="ps-6 py-4">
                                                        @if($valide)
                                                            <input type="checkbox" class="form-check-input choix-import" name="imports[]" value="{{ $import->id }}">
                                                        @endif
                                                    </td>
                                                    <td><span class="font-black text-slate-800">n° {{ $import->id }}</span></td>
                                                    <td>
                                                        <div class="font-bold text-slate-800">{{ optional($import->updated_at)->format('d/m/Y') }}</div>
                                                        <div class="text-xs text-slate-400">{{ optional($import->updated_at)->format('H:i:s') }}</div>
                                                    </td>
                                                    <td class="text-sm font-bold">{{ $import->user->name ?? '—' }} {{ $import->user->last_name ?? '' }}</td>
                                                    <td class="text-sm text-slate-700" style="max-width:280px;">{{ $import->file_name }}</td>
                                                    <td class="text-end font-bold">{{ number_format($annonce, 0, ',', ' ') }}</td>
                                                    <td>
                                                        @if($valide)
                                                            <span class="annul-badge bg-valide"><i class="fa-solid fa-check"></i> Validé</span>
                                                            @if($ensemble)
                                                                <div class="mt-1">
                                                                    <span class="annul-badge bg-ensemble" title="Validés en même temps : leurs écritures s'annulent ensemble">
                                                                        <i class="fa-solid fa-layer-group"></i> avec n° {{ implode(', ', $ensemble) }}
                                                                    </span>
                                                                </div>
                                                            @endif
                                                        @else
                                                            <span class="annul-badge bg-annule"><i class="fa-solid fa-rotate-left"></i> Annulé</span>
                                                            @if($le = data_get($import->metadata, 'annulation.le'))
                                                                <div class="text-xs text-slate-400 mt-1">le {{ \Illuminate\Support\Carbon::parse($le)->format('d/m/Y H:i') }}</div>
                                                            @endif
                                                        @endif
                                                    </td>
                                                    <td class="text-end pe-6">
                                                        @if($valide)
                                                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill"
                                                                    onclick="annulerSeul({{ $import->id }}, @json($ensemble))">
                                                                <i class="fa-solid fa-rotate-left me-1"></i>Annuler
                                                            </button>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="8" class="text-center py-5">
                                                        <i class="fa-solid fa-file-import fa-2x text-slate-300 mb-3 d-block"></i>
                                                        <span class="text-slate-400">Aucun import d'écritures validé pour cette comptabilité.</span>
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                @if($imports->hasPages())
                                    <div class="p-6 border-top border-slate-100">{{ $imports->links() }}</div>
                                @endif
                            </div>

                            <div id="barreChoix" class="d-none"><div class="barre-choix d-flex flex-wrap align-items-center justify-content-between gap-3">
                                <span><strong id="nbChoisis">0</strong> import(s) coché(s)</span>
                                <button type="button" class="btn btn-danger rounded-pill px-4" onclick="ouvrirApercu()">
                                    <i class="fa-solid fa-rotate-left me-1"></i>Annuler la sélection
                                </button>
                            </div></div>
                        </form>

                    </div>
                    @include('components.footer')
                </div>
            </div>
        </div>
    </div>

    {{-- Ce que l'annulation retirerait --}}
    <div class="modal fade" id="modalAnnulation" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content" style="border:0; border-radius:18px; overflow:hidden;">
                <div class="modal-header border-0" style="background:linear-gradient(135deg,#991b1b,#ef4444); color:#fff;">
                    <h5 class="modal-title fw-bold text-white"><i class="fa-solid fa-rotate-left me-2"></i>Annuler l'import</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body p-4" id="apercuCorps"></div>
                <div class="modal-footer border-0 px-4 pb-4 pt-0">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Ne rien faire</button>
                    <button type="button" id="btnConfirmer" class="btn btn-danger rounded-pill px-4" disabled onclick="confirmer()">
                        <i class="fa-solid fa-trash me-1"></i>Retirer ces écritures
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        const cases = () => Array.from(document.querySelectorAll('.choix-import'));
        const choisis = () => cases().filter(c => c.checked).map(c => parseInt(c.value, 10));
        const fr = n => new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 }).format(n);

        function majBarre() {
            const n = choisis().length;
            document.getElementById('nbChoisis').textContent = n;
            document.getElementById('barreChoix').classList.toggle('d-none', n === 0);
            cases().forEach(c => c.closest('tr').classList.toggle('choisi', c.checked));
        }
        cases().forEach(c => c.addEventListener('change', majBarre));

        // « Annuler » sur une ligne : cet import seul, ou avec ceux validés en même temps.
        function annulerSeul(id, ensemble) {
            cases().forEach(c => { c.checked = [id, ...ensemble].includes(parseInt(c.value, 10)); });
            majBarre();
            ouvrirApercu();
        }

        function ouvrirApercu() {
            const ids = choisis();
            if (!ids.length) return;
            const corps = document.getElementById('apercuCorps');
            const bouton = document.getElementById('btnConfirmer');
            bouton.disabled = true;
            corps.innerHTML = '<span class="text-muted">Recherche des écritures de l\'import…</span>';
            new bootstrap.Modal(document.getElementById('modalAnnulation')).show();

            fetch('{{ route('admin.imports.annulation.apercu') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ imports: ids }),
            })
                .then(r => r.json())
                .then(a => {
                    const lignes = a.journaux.map(j =>
                        '<tr><td class="fw-bold">' + j.journal + '</td><td class="text-end">' + fr(j.ecritures) +
                        '</td><td class="text-end">' + fr(j.debit) + '</td><td class="text-end">' + fr(j.credit) + '</td></tr>'
                    ).join('');
                    corps.innerHTML =
                        '<div class="mb-3">Import n° <strong>' + a.imports.join(', ') + '</strong></div>' +
                        '<div class="row g-3 mb-3">' +
                            '<div class="col-4"><div class="text-muted small text-uppercase fw-bold">Créées par l\'import</div><div class="fs-4 fw-black">' + fr(a.annonce) + '</div></div>' +
                            '<div class="col-4"><div class="text-muted small text-uppercase fw-bold">Retrouvées</div><div class="fs-4 fw-black">' + fr(a.trouvees) + '</div></div>' +
                            '<div class="col-4"><div class="text-muted small text-uppercase fw-bold">Ventilations</div><div class="fs-4 fw-black">' + fr(a.ventilations) + '</div></div>' +
                        '</div>' +
                        (lignes ? '<table class="table table-sm mb-3" style="font-size:0.8rem;"><thead><tr><th>Journal</th><th class="text-end">Écritures</th><th class="text-end">Débit</th><th class="text-end">Crédit</th></tr></thead><tbody>' + lignes + '</tbody></table>' : '') +
                        (a.possible
                            ? '<div class="alert alert-warning mb-0"><i class="fa-solid fa-triangle-exclamation me-2"></i>Ces écritures seront retirées définitivement. Les écritures enregistrées avant l\'import restent.</div>'
                            : '<div class="alert alert-danger mb-0"><i class="fa-solid fa-ban me-2"></i>' + (a.motif || 'Annulation impossible.') + '</div>');
                    bouton.disabled = !a.possible;
                })
                .catch(() => { corps.innerHTML = '<span class="text-danger">Impossible de préparer l\'annulation.</span>'; });
        }

        function confirmer() {
            const bouton = document.getElementById('btnConfirmer');
            bouton.disabled = true;
            bouton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Annulation…';
            document.getElementById('formAnnulation').submit();
        }
    </script>
</body>
</html>
