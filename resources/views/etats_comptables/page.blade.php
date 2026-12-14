{{--
    Page commune des états comptables : Grand livre, Grand livre des tiers,
    Balance, Balance des tiers.

    Une seule mise en page pour les quatre écrans :
      - un bandeau (exercice, nombre de documents, dernière génération) ;
      - à gauche, le panneau des critères (période, plage, options, format)
        avec « Prévisualiser » et « Générer » ;
      - à droite, les documents déjà générés (recherche, filtre par format,
        aperçu, téléchargement, suppression).

    Variable attendue : $ec (tableau), construit par chaque vue :
      cle, titre, titre_html, intro, icone, objet ('comptes' | 'tiers'),
      champ1, champ2, options (liste de [id, numero, intitule]),
      action, apercu, suppression (adresse avec __ID__), apercu_titre,
      avec_affichage, libelle_affichage, avec_type_balance,
      documents (liste de [id, debut, fin, genere_le, format, de, a, url, nom]),
      exercice (ExerciceComptable ou null).
--}}
@php
    $exercice = $ec['exercice'] ?? null;
    $exoDebut = $exercice ? \Carbon\Carbon::parse($exercice->date_debut) : null;
    $exoFin = $exercice ? \Carbon\Carbon::parse($exercice->date_fin) : null;
    $documents = collect($ec['documents'] ?? []);
    $options = collect($ec['options'] ?? []);
    $dernier = $documents->sortByDesc('genere_le')->first();
    $parFormat = $documents->groupBy('format')->map->count();
    $objetSing = $ec['objet'] === 'tiers' ? 'tiers' : 'compte';

    // Raccourcis de période : l'exercice entier puis ses trimestres.
    $raccourcis = [];
    if ($exoDebut && $exoFin) {
        $raccourcis[] = ['Exercice', $exoDebut->format('Y-m-d'), $exoFin->format('Y-m-d')];
        for ($t = 0; $t < 4; $t++) {
            $d = $exoDebut->copy()->addMonthsNoOverflow($t * 3);
            if ($d->gt($exoFin)) break;
            $f = $d->copy()->addMonthsNoOverflow(3)->subDay();
            if ($f->gt($exoFin)) $f = $exoFin->copy();
            $raccourcis[] = ['T' . ($t + 1), $d->format('Y-m-d'), $f->format('Y-m-d')];
        }
    }
@endphp
<!DOCTYPE html>
<html lang="fr" class="layout-menu-fixed layout-compact" data-assets-path="../assets/"
    data-template="vertical-menu-template-free">

@include('components.head')

<style>
    body, .layout-page { background: #f5f7fb !important; }
    .content-wrapper.ec-page { padding: 10px 20px 18px !important; min-height: 0 !important; display: block !important; }
    /* Le header impose width:100% aux enfants de .content-wrapper : on rend
       leur largeur naturelle aux éléments en ligne de cette page. */
    .ec-page .ec-top > *, .ec-page .ec-kpis > *, .ec-page .ec-chips > *, .ec-page .ec-seg > *,
    .ec-page .ec-actions > *, .ec-page .ec-tools > *, .ec-page .ec-row > *, .ec-page .ec-flash > * { width: auto !important; max-width: none !important; }

    .ec-page { --bleu: #1e40af; --bleu2: #2563eb; --bord: #e5eaf2; --gris: #64748b; --encre: #0f172a; }

    /* ── Bandeau ── */
    .ec-top { display: flex; gap: 10px; align-items: stretch; flex-wrap: wrap; margin-bottom: 12px; }
    .ec-intro { flex: 1 1 320px; min-width: 260px; background: #fff; border: 1px solid var(--bord); border-radius: 14px;
                padding: 10px 14px; display: flex; flex-direction: column; justify-content: center; gap: 6px; }
    .ec-intro p { margin: 0; font-size: 12.5px; color: var(--gris); line-height: 1.4; }
    .ec-chips { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
    .ec-exo { display: inline-flex; align-items: center; gap: 7px; padding: 3px 10px 3px 4px; border-radius: 999px;
              background: #eff6ff; border: 1px solid #dbeafe; color: var(--bleu); font-size: 12px; font-weight: 800; white-space: nowrap; }
    .ec-exo i { width: 22px; height: 22px; border-radius: 50%; background: var(--bleu2); color: #fff; display: grid; place-items: center; font-size: 13px; }
    .ec-exo small { font-weight: 500; color: var(--gris); font-size: 11px; }
    .ec-exo.none { background: #fff7ed; border-color: #fed7aa; color: #c2410c; }
    .ec-exo.none i { background: #f97316; }
    .ec-kpis { flex: 2 1 540px; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
    .ec-kpi { background: #fff; border: 1px solid var(--bord); border-radius: 14px; padding: 10px 14px; display: flex; align-items: center; gap: 11px; min-width: 0; }
    .ec-kpi > div { min-width: 0; }
    .ec-kpi label { display: block; margin: 0; font-size: 10.5px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #94a3b8; }
    .ec-kpi strong { display: block; font-size: 17px; font-weight: 800; color: var(--encre); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.25; font-variant-numeric: tabular-nums; }
    .ec-kpi span { display: block; font-size: 11px; color: var(--gris); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .ec-kpi-ico { flex: 0 0 34px; width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; font-size: 18px; background: #eff6ff; color: var(--bleu2); }
    .ec-kpi-ico.v { background: #ecfdf5; color: #059669; }
    .ec-kpi-ico.i { background: #eef2ff; color: #4f46e5; }

    .ec-flash { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; border-radius: 12px; padding: 9px 14px; margin-bottom: 12px; font-size: 13px; font-weight: 600; }
    .ec-flash.ok { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; }
    .ec-flash.err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
    .ec-flash a { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 8px; background: #fff; border: 1px solid #a7f3d0; color: #047857; font-weight: 700; text-decoration: none; }
    .ec-flash .ec-x { margin-left: auto; border: 0; background: transparent; color: inherit; font-size: 18px; line-height: 1; opacity: .6; }

    /* ── Grille principale ── */
    .ec-grid { display: grid; grid-template-columns: minmax(340px, 400px) minmax(0, 1fr); gap: 12px; align-items: start; }
    .ec-card { background: #fff; border: 1px solid var(--bord); border-radius: 14px; box-shadow: 0 10px 30px -24px rgba(15, 23, 42, .45); min-width: 0; }
    .ec-card-h { display: flex; align-items: center; gap: 10px; padding: 12px 16px; border-bottom: 1px solid #eef2f7; }
    .ec-card-h .ico { width: 34px; height: 34px; border-radius: 10px; background: linear-gradient(135deg, #1e40af, #3b82f6); color: #fff; display: grid; place-items: center; font-size: 18px; flex: 0 0 34px; }
    .ec-page .ec-card-h h3 { margin: 0 !important; font-size: 15px !important; font-weight: 800 !important; color: var(--encre) !important; line-height: 1.3 !important; letter-spacing: 0 !important; }
    .ec-card-h p { margin: 0; font-size: 11.5px; color: var(--gris); }

    /* ── Panneau des critères ── */
    .ec-panel { position: sticky; top: 12px; }
    .ec-sec { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; }
    .ec-sec:last-of-type { border-bottom: 0; }
    .ec-sec-t { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 8px; }
    .ec-sec-t span { font-size: 10.5px; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; color: #94a3b8; display: inline-flex; align-items: center; gap: 6px; }
    .ec-sec-t span i { font-size: 14px; color: var(--bleu2); }
    .ec-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    .ec-lbl { display: block; font-size: 11.5px; font-weight: 700; color: #475569; margin: 0 0 4px; }
    .ec-in { width: 100%; height: 38px; border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; padding: 0 10px; font-size: 13px; color: var(--encre); outline: none; transition: border-color .15s, background .15s; }
    .ec-in:focus { border-color: #93c5fd; background: #fff; box-shadow: 0 0 0 3px rgba(37, 99, 235, .1); }
    .ec-in.is-invalid { border-color: #fca5a5; background: #fff7f7; }
    .ec-raccourcis { display: flex; gap: 4px; flex-wrap: wrap; margin-top: 8px; }
    .ec-raccourcis button { border: 1px solid #e2e8f0; background: #fff; color: #475569; border-radius: 999px; font-size: 11.5px; font-weight: 700; padding: 3px 10px; }
    .ec-raccourcis button:hover { border-color: #bfdbfe; color: var(--bleu); }
    .ec-raccourcis button.on { background: #eff6ff; border-color: #bfdbfe; color: var(--bleu); }
    .ec-field + .ec-field { margin-top: 8px; }
    .ec-hint { font-size: 11px; color: #94a3b8; margin-top: 6px; line-height: 1.35; }
    .ec-switch { display: inline-flex; align-items: center; gap: 6px; font-size: 11.5px; font-weight: 700; color: #475569; cursor: pointer; user-select: none; margin: 0; }
    .ec-switch input { appearance: none; -webkit-appearance: none; width: 30px; height: 17px; border-radius: 999px; background: #cbd5e1; position: relative; cursor: pointer; transition: background .15s; margin: 0; flex: 0 0 30px; }
    .ec-switch input::after { content: ''; position: absolute; top: 2px; left: 2px; width: 13px; height: 13px; border-radius: 50%; background: #fff; transition: transform .15s; box-shadow: 0 1px 2px rgba(0,0,0,.2); }
    .ec-switch input:checked { background: var(--bleu2); }
    .ec-switch input:checked::after { transform: translateX(13px); }
    .ec-seg { display: flex; background: #f1f5f9; border-radius: 10px; padding: 3px; gap: 2px; }
    .ec-seg label { flex: 1 1 0; margin: 0; text-align: center; cursor: pointer; }
    .ec-seg input { position: absolute; opacity: 0; pointer-events: none; }
    .ec-seg label span { display: flex; align-items: center; justify-content: center; gap: 5px; padding: 6px 8px; border-radius: 8px; font-size: 12px; font-weight: 700; color: #475569; white-space: nowrap; transition: background .12s, color .12s; }
    .ec-seg input:checked + span { background: #fff; color: var(--bleu); box-shadow: 0 1px 3px rgba(15, 23, 42, .12); }
    .ec-seg input:focus-visible + span { outline: 2px solid #93c5fd; }
    .ec-actions { display: flex; gap: 8px; padding: 12px 16px; border-top: 1px solid #eef2f7; background: #fbfcfe; border-radius: 0 0 14px 14px; }
    .ec-btn { height: 40px; border-radius: 10px; font-size: 13px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; gap: 7px; padding: 0 14px; border: 1px solid transparent; transition: background .15s, transform .15s, box-shadow .15s; white-space: nowrap; }
    .ec-actions .ec-btn { flex: 1 1 0; }
    .ec-btn.sec { background: #fff; border-color: #bfdbfe; color: var(--bleu); }
    .ec-btn.sec:hover { background: #eff6ff; }
    .ec-btn.pri { background: var(--bleu); color: #fff; box-shadow: 0 6px 14px -6px rgba(30, 64, 175, .55); }
    .ec-btn.pri:hover { background: #1e3a8a; transform: translateY(-1px); }
    .ec-btn[disabled] { opacity: .65; pointer-events: none; }
    .ec-btn .spinner-border { width: 14px; height: 14px; border-width: 2px; }

    /* select2 aux couleurs de la page */
    .ec-page .select2-container--bootstrap4 .select2-selection { min-height: 38px; border-radius: 10px !important; border-color: #e2e8f0 !important; background: #f8fafc; font-size: 13px; }
    .ec-page .select2-container--bootstrap4.select2-container--disabled .select2-selection { background: #f1f5f9; opacity: .75; }
    .ec-page .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered { line-height: 36px; padding-left: 10px; color: var(--encre); }
    .ec-page .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow { height: 36px; top: 0; right: 6px; position: absolute; }
    .select2-container--bootstrap4 .select2-dropdown { border-radius: 10px; border-color: #e2e8f0; box-shadow: 0 12px 24px -10px rgba(15, 23, 42, .25); font-size: 12.5px; }

    /* ── Documents générés ── */
    .ec-tools { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; padding: 10px 16px; border-bottom: 1px solid #eef2f7; }
    .ec-search { position: relative; flex: 1 1 200px; }
    .ec-search i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 15px; pointer-events: none; }
    .ec-search input { padding-left: 31px; height: 36px; }
    .ec-filt { display: inline-flex; background: #f1f5f9; border-radius: 10px; padding: 3px; gap: 2px; }
    .ec-filt button { border: 0; background: transparent; padding: 5px 10px; border-radius: 8px; font-size: 12px; font-weight: 700; color: #475569; white-space: nowrap; }
    .ec-filt button small { color: #94a3b8; font-weight: 700; margin-left: 2px; }
    .ec-filt button.on { background: #fff; color: var(--bleu); box-shadow: 0 1px 3px rgba(15, 23, 42, .12); }
    .ec-scroll { overflow: auto; max-height: calc(100vh - 300px); min-height: 200px; }
    .ec-scroll::-webkit-scrollbar { width: 10px; height: 10px; }
    .ec-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 6px; border: 2px solid #fff; }
    table.ec-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 12.5px; }
    .ec-table thead th { position: sticky; top: 0; z-index: 2; background: #f8fafc; color: #64748b; font-size: 10.5px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; padding: 9px 12px; border-bottom: 1px solid #e2e8f0; white-space: nowrap; text-align: left; }
    .ec-table thead th.r { text-align: right; }
    .ec-table td { padding: 9px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; color: #1e293b; }
    .ec-table tbody tr:hover td { background: #f6f9ff; }
    .ec-per { font-weight: 700; color: var(--encre); white-space: nowrap; }
    .ec-per small { display: block; font-weight: 500; color: #94a3b8; font-size: 11px; }
    .ec-plage { display: inline-flex; align-items: center; gap: 6px; font-variant-numeric: tabular-nums; font-weight: 700; color: #334155; white-space: nowrap; }
    .ec-plage i { color: #94a3b8; }
    .ec-fmt { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 6px; font-size: 10.5px; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; border: 1px solid; }
    .ec-fmt.pdf { background: #eff6ff; color: #1d4ed8; border-color: #dbeafe; }
    .ec-fmt.excel { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
    .ec-fmt.csv { background: #f8fafc; color: #475569; border-color: #e2e8f0; }
    .ec-date { white-space: nowrap; color: #475569; }
    .ec-date small { color: #94a3b8; margin-left: 4px; }
    .ec-acts { display: flex; justify-content: flex-end; gap: 2px; }
    .ec-act { width: 30px; height: 30px; border-radius: 8px; border: 0; background: transparent; color: #64748b; display: inline-grid; place-items: center; font-size: 17px; padding: 0; text-decoration: none; }
    .ec-act:hover { background: #eff6ff; color: var(--bleu); }
    .ec-act.del:hover { background: #fef2f2; color: #dc2626; }
    .ec-vide { text-align: center; padding: 46px 16px !important; color: var(--gris); }
    .ec-vide i { display: block; font-size: 38px; color: #bfdbfe; margin-bottom: 6px; }
    .ec-vide strong { display: block; color: var(--encre); font-size: 14px; }
    .ec-vide span { font-size: 12.5px; }
    .ec-foot { padding: 8px 16px; border-top: 1px solid var(--bord); background: #fbfcfe; font-size: 12px; color: var(--gris); border-radius: 0 0 14px 14px; }
    .ec-foot strong { color: var(--encre); }

    /* Fenêtre de suppression */
    .ec-modal { border-radius: 16px; border: 1px solid var(--bord); padding: 20px; max-width: 400px; margin: auto; }
    .ec-modal .ico { width: 46px; height: 46px; border-radius: 14px; background: #fef2f2; color: #dc2626; display: grid; place-items: center; font-size: 20px; margin: 0 auto 10px; }

    @media (max-width: 1100px) { .ec-grid { grid-template-columns: 1fr; } .ec-panel { position: static; } }
    @media (max-width: 760px) { .ec-kpis { grid-template-columns: 1fr; } .ec-row { grid-template-columns: 1fr; } }
</style>

<body>
    <div class="layout-wrapper layout-content-navbar">
        <div class="layout-container">
            @include('components.sidebar')
            <div class="layout-page">
                @include('components.header', ['page_title' => $ec['titre_html']])

                <div class="content-wrapper ec-page" id="ecPage" data-cle="{{ $ec['cle'] }}">

                    {{-- Bandeau --}}
                    <div class="ec-top">
                        <div class="ec-intro">
                            <p>{{ $ec['intro'] }}</p>
                            <div class="ec-chips">
                                @if ($exercice)
                                    <span class="ec-exo"><i class="bx bx-calendar"></i>{{ $exercice->intitule ?? ('Exercice ' . $exoDebut->format('Y')) }}
                                        <small>{{ $exoDebut->format('d/m/Y') }} – {{ $exoFin->format('d/m/Y') }}</small></span>
                                @else
                                    <span class="ec-exo none"><i class="bx bx-error"></i>Aucun exercice ouvert</span>
                                @endif
                            </div>
                        </div>
                        <div class="ec-kpis">
                            <div class="ec-kpi">
                                <div class="ec-kpi-ico"><i class="bx {{ $ec['icone'] }}"></i></div>
                                <div>
                                    <label>Documents générés</label>
                                    <strong>{{ $documents->count() }}</strong>
                                    <span>@if($exercice) sur l'exercice @else au total @endif</span>
                                </div>
                            </div>
                            <div class="ec-kpi">
                                <div class="ec-kpi-ico v"><i class="bx bx-time-five"></i></div>
                                <div>
                                    <label>Dernière génération</label>
                                    <strong>{{ $dernier ? \Carbon\Carbon::parse($dernier['genere_le'])->format('d/m/Y') : '—' }}</strong>
                                    <span>{{ $dernier ? 'à ' . \Carbon\Carbon::parse($dernier['genere_le'])->format('H:i') . ' · ' . strtoupper($dernier['format']) : 'Aucun document' }}</span>
                                </div>
                            </div>
                            <div class="ec-kpi">
                                <div class="ec-kpi-ico i"><i class="bx {{ $ec['objet'] === 'tiers' ? 'bx-group' : 'bx-list-ol' }}"></i></div>
                                <div>
                                    <label>{{ $ec['objet'] === 'tiers' ? 'Tiers disponibles' : 'Comptes disponibles' }}</label>
                                    <strong>{{ number_format($options->count(), 0, ',', ' ') }}</strong>
                                    <span>{{ $ec['objet'] === 'tiers' ? 'plan des tiers' : 'plan comptable' }} de l'entreprise</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if (session('success'))
                        <div class="ec-flash ok" role="alert">
                            <i class="bx bx-check-circle fs-5"></i>
                            <span>{{ session('success') }}</span>
                            @if (session('generated_file'))
                                <a href="{{ session('generated_file') }}" target="_blank" rel="noopener"><i class="bx bx-download"></i> Télécharger maintenant</a>
                            @endif
                            <button type="button" class="ec-x" onclick="this.parentElement.remove()" aria-label="Fermer">&times;</button>
                        </div>
                    @endif
                    @if (session('error'))
                        <div class="ec-flash err" role="alert">
                            <i class="bx bx-error-circle fs-5"></i>
                            <span>{{ session('error') }}</span>
                            <button type="button" class="ec-x" onclick="this.parentElement.remove()" aria-label="Fermer">&times;</button>
                        </div>
                    @endif
                    @if ($errors->any())
                        <div class="ec-flash err" role="alert">
                            <i class="bx bx-error-circle fs-5"></i>
                            <span>{{ $errors->first() }}</span>
                            <button type="button" class="ec-x" onclick="this.parentElement.remove()" aria-label="Fermer">&times;</button>
                        </div>
                    @endif

                    <div class="ec-grid">
                        {{-- ── Panneau des critères ── --}}
                        <form method="POST" action="{{ $ec['action'] }}" id="ecForm" class="ec-card ec-panel" novalidate>
                            @csrf
                            <div class="ec-card-h">
                                <div class="ico"><i class="bx bx-slider-alt"></i></div>
                                <div>
                                    <h3>Critères de l'état</h3>
                                    <p>Choisissez la période, la plage et le format.</p>
                                </div>
                            </div>

                            {{-- Période --}}
                            <div class="ec-sec">
                                <div class="ec-sec-t"><span><i class="bx bx-calendar"></i>Période</span></div>
                                <div class="ec-row">
                                    <div>
                                        <label class="ec-lbl" for="ec_date_debut">Du</label>
                                        <input type="date" id="ec_date_debut" name="date_debut" class="ec-in" required
                                            value="{{ old('date_debut', $exoDebut?->format('Y-m-d')) }}"
                                            @if($exoDebut) min="{{ $exoDebut->format('Y-m-d') }}" max="{{ $exoFin->format('Y-m-d') }}" @endif>
                                    </div>
                                    <div>
                                        <label class="ec-lbl" for="ec_date_fin">Au</label>
                                        <input type="date" id="ec_date_fin" name="date_fin" class="ec-in" required
                                            value="{{ old('date_fin', $exoFin?->format('Y-m-d')) }}"
                                            @if($exoDebut) min="{{ $exoDebut->format('Y-m-d') }}" max="{{ $exoFin->format('Y-m-d') }}" @endif>
                                    </div>
                                </div>
                                @if (count($raccourcis))
                                    <div class="ec-raccourcis" id="ecRaccourcis">
                                        @foreach ($raccourcis as [$lib, $d, $f])
                                            <button type="button" data-debut="{{ $d }}" data-fin="{{ $f }}">{{ $lib }}</button>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            {{-- Plage --}}
                            <div class="ec-sec">
                                <div class="ec-sec-t">
                                    <span><i class="bx {{ $ec['objet'] === 'tiers' ? 'bx-user-circle' : 'bx-list-ul' }}"></i>Plage de {{ $ec['objet'] }}</span>
                                    <label class="ec-switch" for="ecTous"><input type="checkbox" id="ecTous"> Tous les {{ $ec['objet'] }}</label>
                                </div>
                                <div class="ec-field">
                                    <label class="ec-lbl" for="ec_borne1">{{ $ec['objet'] === 'tiers' ? 'Du tiers' : 'Du compte' }}</label>
                                    <select id="ec_borne1" name="{{ $ec['champ1'] }}" class="ec-in ec-select2" required>
                                        <option value="">Sélectionner un {{ $objetSing }}…</option>
                                        @foreach ($options as $o)
                                            <option value="{{ $o['id'] }}" @selected(old($ec['champ1']) == $o['id'])>{{ $o['numero'] }} - {{ trim($o['intitule']) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="ec-field">
                                    <label class="ec-lbl" for="ec_borne2">{{ $ec['objet'] === 'tiers' ? 'Au tiers' : 'Au compte' }}</label>
                                    <select id="ec_borne2" name="{{ $ec['champ2'] }}" class="ec-in ec-select2" required>
                                        <option value="">Sélectionner un {{ $objetSing }}…</option>
                                        @foreach ($options as $o)
                                            <option value="{{ $o['id'] }}" @selected(old($ec['champ2']) == $o['id'])>{{ $o['numero'] }} - {{ trim($o['intitule']) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                @if ($options->isEmpty())
                                    <div class="ec-hint" style="color:#c2410c">Aucun {{ $objetSing }} dans le {{ $ec['objet'] === 'tiers' ? 'plan des tiers' : 'plan comptable' }} de cette entreprise : créez-en ou importez-en avant de générer cet état.</div>
                                @endif
                                <div class="ec-hint">Saisissez un numéro pour filtrer par début de numéro, ou un mot de l'intitulé. L'ordre des bornes est rétabli automatiquement.</div>
                            </div>

                            {{-- Options --}}
                            <div class="ec-sec">
                                <div class="ec-sec-t"><span><i class="bx bx-cog"></i>Options</span></div>
                                @if (!empty($ec['avec_type_balance']))
                                    <div class="ec-field">
                                        <span class="ec-lbl">Présentation de la balance</span>
                                        <div class="ec-seg" role="radiogroup" aria-label="Type de balance">
                                            @foreach (['4' => '4 colonnes', '6' => '6 colonnes', '8' => '8 colonnes'] as $v => $lib)
                                                <label><input type="radio" name="type" value="{{ $v }}" @checked(old('type', '4') == $v)><span>{{ $lib }}</span></label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                                @if (!empty($ec['avec_affichage']))
                                    <div class="ec-field">
                                        <span class="ec-lbl">{{ $ec['libelle_affichage'] ?? 'Numéros affichés' }}</span>
                                        <div class="ec-seg" role="radiogroup" aria-label="Numéros affichés">
                                            @foreach (['origine' => "D'origine", 'comptaflow' => 'ComptaFlow', 'both' => 'Les deux'] as $v => $lib)
                                                <label title="{{ ['origine' => 'Numéros importés d\'origine', 'comptaflow' => 'Numéros standardisés ComptaFlow', 'both' => 'ComptaFlow, avec l\'origine en dessous'][$v] }}"><input type="radio" name="display_mode" value="{{ $v }}" @checked(old('display_mode', 'origine') === $v)><span>{{ $lib }}</span></label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                                <div class="ec-field">
                                    <span class="ec-lbl">Format du fichier</span>
                                    <div class="ec-seg" role="radiogroup" aria-label="Format du fichier">
                                        <label><input type="radio" name="format_fichier" value="pdf" @checked(old('format_fichier', 'pdf') === 'pdf')><span><i class="bx bxs-file-pdf"></i>PDF</span></label>
                                        <label><input type="radio" name="format_fichier" value="excel" @checked(old('format_fichier') === 'excel')><span><i class="bx bx-spreadsheet"></i>Excel</span></label>
                                        <label><input type="radio" name="format_fichier" value="csv" @checked(old('format_fichier') === 'csv')><span><i class="bx bx-file"></i>CSV</span></label>
                                    </div>
                                </div>
                            </div>

                            <div class="ec-actions">
                                <button type="button" class="ec-btn sec" id="ecApercu">
                                    <span class="spinner-border d-none" role="status" aria-hidden="true"></span>
                                    <i class="bx bx-show"></i><span class="lib">Prévisualiser</span>
                                </button>
                                <button type="submit" class="ec-btn pri" id="ecGenerer">
                                    <span class="spinner-border d-none" role="status" aria-hidden="true"></span>
                                    <i class="bx bx-check"></i><span class="lib">Générer</span>
                                </button>
                            </div>
                        </form>

                        {{-- ── Documents générés ── --}}
                        <section class="ec-card">
                            <div class="ec-card-h">
                                <div class="ico"><i class="bx bx-folder-open"></i></div>
                                <div>
                                    <h3>{{ $ec['titre'] }} — documents générés</h3>
                                    <p>Chaque génération est conservée ici : aperçu, téléchargement ou suppression.</p>
                                </div>
                            </div>
                            <div class="ec-tools">
                                <div class="ec-search">
                                    <i class="bx bx-search"></i>
                                    <input type="search" class="ec-in" id="ecRecherche" placeholder="Rechercher une période, un {{ $objetSing }}…">
                                </div>
                                <div class="ec-filt" id="ecFiltreFormat" role="group" aria-label="Filtrer par format">
                                    <button type="button" data-format="" class="on">Tous<small>{{ $documents->count() }}</small></button>
                                    @foreach (['pdf' => 'PDF', 'excel' => 'Excel', 'csv' => 'CSV'] as $f => $lib)
                                        <button type="button" data-format="{{ $f }}">{{ $lib }}<small>{{ $parFormat[$f] ?? 0 }}</small></button>
                                    @endforeach
                                </div>
                            </div>
                            <div class="ec-scroll">
                                <table class="ec-table">
                                    <thead>
                                        <tr>
                                            <th>Période</th>
                                            <th>Plage de {{ $ec['objet'] }}</th>
                                            <th>Format</th>
                                            <th>Généré le</th>
                                            <th class="r">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="ecDocuments">
                                        @forelse ($documents as $doc)
                                            @php
                                                $d = \Carbon\Carbon::parse($doc['debut']);
                                                $f = \Carbon\Carbon::parse($doc['fin']);
                                                $g = \Carbon\Carbon::parse($doc['genere_le']);
                                                $fmt = strtolower($doc['format'] ?: 'pdf');
                                            @endphp
                                            <tr data-format="{{ $fmt }}">
                                                <td class="ec-per">{{ $d->format('d/m/Y') }} – {{ $f->format('d/m/Y') }}
                                                    <small>{{ $d->diffInDays($f) + 1 }} jours</small></td>
                                                <td><span class="ec-plage">{{ $doc['de'] ?: '—' }} <i class="bx bx-right-arrow-alt"></i> {{ $doc['a'] ?: '—' }}</span></td>
                                                <td><span class="ec-fmt {{ $fmt }}">{{ $fmt }}</span></td>
                                                <td class="ec-date">{{ $g->format('d/m/Y') }}<small>{{ $g->format('H:i') }}</small></td>
                                                <td>
                                                    <div class="ec-acts">
                                                        @if ($fmt === 'pdf')
                                                            <button type="button" class="ec-act ec-voir" title="Aperçu" data-url="{{ $doc['url'] }}"><i class="bx bx-show"></i></button>
                                                        @endif
                                                        <a class="ec-act" title="Télécharger" href="{{ $doc['url'] }}" download target="_blank" rel="noopener"><i class="bx bx-download"></i></a>
                                                        <button type="button" class="ec-act del" title="Supprimer"
                                                            data-bs-toggle="modal" data-bs-target="#ecSuppression"
                                                            data-id="{{ $doc['id'] }}" data-nom="{{ $doc['nom'] }}"><i class="bx bx-trash"></i></button>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr class="ec-vide-ligne">
                                                <td colspan="5" class="ec-vide">
                                                    <i class="bx {{ $ec['icone'] }}"></i>
                                                    <strong>Aucun document pour le moment</strong>
                                                    <span>Renseignez les critères à gauche puis cliquez sur « Générer ».</span>
                                                </td>
                                            </tr>
                                        @endforelse
                                        <tr class="ec-aucun" style="display:none">
                                            <td colspan="5" class="ec-vide">
                                                <i class="bx bx-search-alt"></i>
                                                <strong>Aucun document ne correspond</strong>
                                                <span>Modifiez la recherche ou le filtre de format.</span>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="ec-foot"><strong id="ecCompte">{{ $documents->count() }}</strong> document(s) affiché(s)</div>
                        </section>
                    </div>
                </div>
            </div>
        </div>
        <div class="layout-overlay layout-menu-toggle"></div>
    </div>

    @include('components.footer')

    @include('components.apercu_pdf', ['id' => 'modalPreviewPDF', 'frame' => 'pdfPreviewFrame', 'titre' => $ec['apercu_titre']])
    @include('components.apercu_pdf', ['id' => 'pdfPreviewModal', 'frame' => 'pdfViewer', 'titre' => 'Visualisation du document'])

    <div class="modal fade" id="ecSuppression" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content ec-modal">
                <div class="ico"><i class="bx bx-trash"></i></div>
                <h5 class="text-center fw-bold mb-1" style="color:#0f172a">Supprimer ce document ?</h5>
                <p class="text-center mb-1" style="font-size:13px;color:#64748b">Le fichier sera définitivement supprimé.</p>
                <p class="text-center fw-semibold mb-3" style="font-size:12px;color:#0f172a;word-break:break-all" id="ecSuppressionNom"></p>
                <form method="POST" id="ecSuppressionForm" class="d-flex gap-2">
                    @csrf
                    @method('DELETE')
                    <button type="button" class="ec-btn sec flex-fill" data-bs-dismiss="modal" style="border-color:#e2e8f0;color:#475569">Annuler</button>
                    <button type="submit" class="ec-btn flex-fill" style="background:#dc2626;color:#fff">Supprimer</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        window.EtatComptable = {
            apercuUrl: @json($ec['apercu']),
            suppressionUrl: @json($ec['suppression']),
            objet: @json($ec['objet']),
        };
    </script>
    <script src="{{ asset('js/etats_comptables.js') }}?v={{ @filemtime(public_path('js/etats_comptables.js')) }}"></script>
</body>
</html>
