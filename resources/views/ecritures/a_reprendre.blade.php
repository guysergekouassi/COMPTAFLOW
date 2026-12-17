<!doctype html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">

@include('components.head')

<style>
    body, .layout-page { background: #f5f7fb !important; }
    .content-wrapper.ar-page { padding: 12px 20px 20px !important; display: block !important; }
    .ar-page .ar-top > *, .ar-page .ar-head > *, .ar-page .ar-tabs > * { width: auto !important; max-width: none !important; }
    .ar-page { --bleu: #1e40af; --bleu2: #2563eb; --bord: #e5eaf2; --gris: #64748b; --encre: #0f172a; }

    .ar-top { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; background: #fff; border: 1px solid var(--bord); border-radius: 14px; padding: 8px 10px 8px 14px; margin-bottom: 12px; }
    .ar-top p { margin: 0; color: var(--gris); font-size: 12.5px; flex: 1 1 260px; }
    .ar-tabs { display: inline-flex; background: #f1f5f9; border-radius: 10px; padding: 3px; gap: 2px; }
    .ar-tabs button { border: 0; background: transparent; padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 700; color: #475569; display: inline-flex; align-items: center; gap: 6px; }
    .ar-tabs button.on { background: #fff; color: var(--bleu); box-shadow: 0 1px 3px rgba(15, 23, 42, .12); }
    .ar-tabs .n { min-width: 20px; padding: 0 6px; border-radius: 999px; font-size: 11px; background: #e2e8f0; color: #475569; text-align: center; }
    .ar-tabs button.on .n { background: #dbeafe; color: var(--bleu); }
    .ar-tabs button[data-s="rejetees"] .n.alerte { background: #fee2e2; color: #b91c1c; }

    .ar-section { display: none; }
    .ar-section.on { display: block; }
    .ar-item { background: #fff; border: 1px solid var(--bord); border-radius: 14px; margin-bottom: 10px; overflow: hidden; }
    .ar-head { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; padding: 10px 14px; border-bottom: 1px solid #f1f5f9; }
    .ar-head .ar-titre { font-weight: 800; color: var(--encre); font-size: 13.5px; }
    .ar-meta { font-size: 12px; color: var(--gris); display: inline-flex; align-items: center; gap: 4px; }
    .ar-grow { flex: 1 1 auto; }
    .ar-tag { display: inline-block; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: 800; background: #eff6ff; color: var(--bleu); border: 1px solid #dbeafe; }
    .ar-tag.rouge { background: #fef2f2; color: #b91c1c; border-color: #fecaca; }
    .ar-tag.vert { background: #ecfdf5; color: #047857; border-color: #bbf7d0; }
    .ar-motif { margin: 10px 14px 0; padding: 8px 12px; border-left: 3px solid #f87171; background: #fef7f7; border-radius: 0 8px 8px 0; font-size: 12.5px; color: #7f1d1d; }
    .ar-motif small { display: block; color: #9ca3af; font-size: 11px; margin-top: 2px; }
    .ar-table { width: 100%; border-collapse: collapse; font-size: 12.5px; margin: 6px 0 4px; }
    .ar-table th { font-size: 10.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; color: #94a3b8; padding: 6px 14px; text-align: left; }
    .ar-table td { padding: 6px 14px; border-top: 1px solid #f1f5f9; color: #1e293b; }
    .ar-table .r { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; font-weight: 700; }
    .ar-table .sub { display: block; font-size: 10.5px; color: #94a3b8; }
    .ar-actions { display: flex; gap: 6px; }
    .ar-btn { height: 32px; display: inline-flex; align-items: center; gap: 6px; padding: 0 12px; border-radius: 9px; border: 1px solid #e2e8f0; background: #fff;
              color: #475569; font-size: 12.5px; font-weight: 700; text-decoration: none; white-space: nowrap; }
    .ar-btn:hover { border-color: #bfdbfe; color: var(--bleu); background: #f8fbff; }
    .ar-btn.primaire { background: var(--bleu); border-color: var(--bleu); color: #fff; }
    .ar-btn.primaire:hover { background: #1e3a8a; color: #fff; }
    .ar-btn.danger:hover { border-color: #fecaca; color: #dc2626; background: #fef2f2; }
    .ar-vide { text-align: center; padding: 46px 16px; background: #fff; border: 1px dashed #cbd5e1; border-radius: 14px; color: var(--gris); font-size: 13px; }
    .ar-vide i { font-size: 38px; color: #bfdbfe; display: block; margin-bottom: 6px; }
    .ar-vide strong { display: block; color: var(--encre); font-size: 14.5px; margin-bottom: 2px; }
</style>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            @include('components.sidebar')
            <div class="layout-page">
                @include('components.header', ['page_title' => 'Écritures <span class="text-gradient">à reprendre</span>'])

                <div class="content-wrapper ar-page">
                    @if(session('success') || request('success'))
                        <div class="alert alert-success alert-dismissible py-2" role="alert">
                            {{ session('success') ?: request('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible py-2" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                        </div>
                    @endif

                    <div class="ar-top">
                        <p>Pièces rejetées à corriger et saisies laissées en brouillon{{ $exercice ? ' — ' . $exercice->intitule : '' }}.</p>
                        <div class="ar-tabs" role="tablist">
                            @if($voitRejetees)
                                <button type="button" data-s="rejetees" class="{{ $section === 'rejetees' ? 'on' : '' }}" role="tab">
                                    <i class="bx bx-x-circle"></i> Rejetées <span class="n {{ $rejetees->count() ? 'alerte' : '' }}">{{ $rejetees->count() }}</span>
                                </button>
                            @endif
                            @if($voitBrouillons)
                                <button type="button" data-s="brouillons" class="{{ $section === 'brouillons' ? 'on' : '' }}" role="tab">
                                    <i class="bx bx-edit"></i> Brouillons <span class="n">{{ $brouillons->count() }}</span>
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- ── Rejetées ── --}}
                    @if($voitRejetees)
                    <div class="ar-section {{ $section === 'rejetees' ? 'on' : '' }}" id="ar-rejetees">
                        @forelse($rejetees as $nSaisie => $lignes)
                            @php
                                $first = $lignes->first();
                                $motif = $lignes->map(fn ($l) => $motifs[$l->id] ?? null)->filter()->first();
                            @endphp
                            <article class="ar-item" id="rej-{{ md5($nSaisie) }}">
                                <div class="ar-head">
                                    <span class="ar-tag rouge">Rejetée</span>
                                    <span class="ar-titre">Saisie n° {{ $nSaisie }}</span>
                                    <span class="ar-meta"><i class="bx bx-calendar"></i>{{ \Carbon\Carbon::parse($first->date)->format('d/m/Y') }}</span>
                                    <span class="ar-meta"><i class="bx bx-book-open"></i>{{ $first->codeJournal->code_journal ?? '-' }}</span>
                                    @if($first->user)<span class="ar-meta"><i class="bx bx-user"></i>{{ trim($first->user->name . ' ' . $first->user->last_name) }}</span>@endif
                                    <span class="ar-meta"><i class="bx bx-coin-stack"></i>{{ number_format((float) $lignes->sum('debit'), 2, ',', ' ') }} FCFA</span>
                                    <span class="ar-grow"></span>
                                    <div class="ar-actions">
                                        <a href="{{ route('accounting_entry_real', ['n_saisie' => $nSaisie, 'action' => 'edit_rejected']) }}" class="ar-btn primaire"><i class="bx bx-edit-alt"></i> Corriger</a>
                                        <button type="button" class="ar-btn danger" data-supprimer-saisie="{{ $nSaisie }}" data-cible="rej-{{ md5($nSaisie) }}"><i class="bx bx-trash"></i> Supprimer</button>
                                    </div>
                                </div>
                                <div class="ar-motif">
                                    <strong>Motif :</strong> {{ $motif->comment ?? 'Aucun motif précisé' }}
                                    @if($motif)<small>Par {{ $motif->handler->name ?? 'un administrateur' }} le {{ $motif->updated_at?->format('d/m/Y à H:i') }}</small>@endif
                                </div>
                                <table class="ar-table">
                                    <thead><tr><th>Compte</th><th>Libellé</th><th>Trésorerie</th><th class="r">Débit</th><th class="r">Crédit</th></tr></thead>
                                    <tbody>
                                        @foreach($lignes as $l)
                                            <tr>
                                                <td><strong>{{ $l->planComptable->numero_de_compte ?? '-' }}</strong><span class="sub">{{ $l->planComptable->intitule ?? '' }}</span></td>
                                                <td>{{ $l->description_operation }}</td>
                                                <td>{{ $l->compteTresorerie->name ?? '—' }}</td>
                                                <td class="r">{{ (float) $l->debit ? number_format($l->debit, 2, ',', ' ') : '' }}</td>
                                                <td class="r">{{ (float) $l->credit ? number_format($l->credit, 2, ',', ' ') : '' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </article>
                        @empty
                            <div class="ar-vide"><i class="bx bx-check-circle"></i><strong>Aucune écriture rejetée</strong>Toutes les pièces soumises ont été acceptées pour cet exercice.</div>
                        @endforelse
                    </div>
                    @endif

                    {{-- ── Brouillons ── --}}
                    @if($voitBrouillons)
                    <div class="ar-section {{ $section === 'brouillons' ? 'on' : '' }}" id="ar-brouillons">
                        @forelse($brouillons as $batchId => $lignes)
                            @php $first = $lignes->first(); @endphp
                            <article class="ar-item">
                                <div class="ar-head">
                                    <span class="ar-tag {{ $first->source === 'scan' ? 'vert' : '' }}">{{ $first->source === 'scan' ? 'Scan' : 'Saisie manuelle' }}</span>
                                    <span class="ar-titre">{{ $first->description_operation ?: 'Sans libellé' }}</span>
                                    <span class="ar-meta"><i class="bx bx-time"></i>Enregistré le {{ \Carbon\Carbon::parse($first->created_at)->format('d/m/Y à H:i') }}</span>
                                    @if($first->codeJournal)<span class="ar-meta"><i class="bx bx-book-open"></i>{{ $first->codeJournal->code_journal }}</span>@endif
                                    <span class="ar-meta"><i class="bx bx-list-ul"></i>{{ $lignes->count() }} ligne(s)</span>
                                    <span class="ar-grow"></span>
                                    <div class="ar-actions">
                                        <a href="{{ route($first->source === 'scan' ? 'ecriture.scan' : 'accounting_entry_real', ['batch_id' => $batchId]) }}" class="ar-btn primaire"><i class="bx bx-folder-open"></i> Reprendre</a>
                                        <form action="{{ route('brouillons.destroy', $batchId) }}" method="POST" onsubmit="return confirm('Supprimer ce brouillon ?');" class="m-0">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="ar-btn danger"><i class="bx bx-trash"></i> Supprimer</button>
                                        </form>
                                    </div>
                                </div>
                                <table class="ar-table">
                                    <thead><tr><th>Compte</th><th>Libellé</th><th class="r">Débit</th><th class="r">Crédit</th></tr></thead>
                                    <tbody>
                                        @foreach($lignes as $l)
                                            <tr>
                                                <td><strong>{{ $l->planComptable->numero_de_compte ?? '-' }}</strong><span class="sub">{{ $l->planComptable->intitule ?? '' }}</span></td>
                                                <td>{{ $l->description_operation }}</td>
                                                <td class="r">{{ (float) $l->debit ? number_format($l->debit, 2, ',', ' ') : '' }}</td>
                                                <td class="r">{{ (float) $l->credit ? number_format($l->credit, 2, ',', ' ') : '' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </article>
                        @empty
                            <div class="ar-vide"><i class="bx bx-edit"></i><strong>Aucun brouillon</strong>Les saisies et scans enregistrés en brouillon apparaîtront ici.
                                <div class="mt-3"><a href="{{ route('accounting_entry_real') }}" class="ar-btn primaire">Nouvelle saisie</a></div>
                            </div>
                        @endforelse
                    </div>
                    @endif
                </div>
                @include('components.footer')
            </div>
        </div>
    </div>

    <script>
        document.querySelectorAll('.ar-tabs button').forEach(btn => btn.addEventListener('click', () => {
            document.querySelectorAll('.ar-tabs button').forEach(b => b.classList.toggle('on', b === btn));
            document.querySelectorAll('.ar-section').forEach(s => s.classList.toggle('on', s.id === 'ar-' + btn.dataset.s));
            const url = new URL(window.location.href);
            url.searchParams.set('section', btn.dataset.s);
            url.searchParams.delete('success');
            history.replaceState(null, '', url);
        }));

        document.querySelectorAll('[data-supprimer-saisie]').forEach(btn => btn.addEventListener('click', () => {
            const n = btn.dataset.supprimerSaisie;
            if (!confirm('Supprimer définitivement la saisie rejetée n° ' + n + ' ?')) return;
            btn.disabled = true;
            fetch(`{{ url('ecritures/saisie') }}/${encodeURIComponent(n)}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' }
            })
                .then(r => r.json())
                .then(d => {
                    if (!d.success) throw new Error(d.message || 'Suppression impossible.');
                    document.getElementById(btn.dataset.cible)?.remove();
                    const compteur = document.querySelector('.ar-tabs button[data-s="rejetees"] .n');
                    if (compteur) compteur.textContent = Math.max(0, parseInt(compteur.textContent, 10) - 1);
                })
                .catch(e => { btn.disabled = false; alert(e.message); });
        }));
    </script>
</body>
</html>
