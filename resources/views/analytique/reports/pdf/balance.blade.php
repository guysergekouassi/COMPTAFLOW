<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Balance analytique</title>
    {{-- Même présentation que la balance générale (balance.blade.php), lue par section. --}}
    <style>
        @page { margin: 15px 20px 40px 20px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; margin: 0; padding: 0; }

        .header-container { border: 1px solid #000; padding: 8px; margin-bottom: 5px; }
        .header-row { display: table; width: 100%; margin-bottom: 3px; }
        .header-left { display: table-cell; width: 30%; vertical-align: top; font-size: 9px; }
        .header-center { display: table-cell; width: 40%; text-align: center; vertical-align: top; }
        .header-right { display: table-cell; width: 30%; text-align: right; vertical-align: top; font-size: 8px; }
        .main-title { font-size: 14px; font-weight: bold; margin-bottom: 2px; }
        .sub-title { font-size: 10px; margin-bottom: 5px; }
        .meta-info { font-size: 8px; margin-top: 3px; border-top: 1px solid #ccc; padding-top: 3px; }

        table.balance-table { width: 100%; border-collapse: collapse; margin-top: 5px; font-size: 8px; }
        table.balance-table th { border: 1px solid #000; padding: 4px 3px; background-color: #e8e8e8; font-weight: bold; text-align: center; font-size: 8px; }
        table.balance-table td { border: 1px solid #000; padding: 2px 3px; font-size: 8px; }
        .col-compte { width: 10%; text-align: left; }
        .col-intitule { width: 35%; text-align: left; }
        .col-montant { width: 13.75%; text-align: right; }
        .axe-row td { background-color: #d9d9d9; font-weight: bold; font-size: 8.5px; text-transform: uppercase; }
        .section-row td { background-color: #f3f3f3; font-weight: bold; }
        .total-row { background-color: #f0f0f0; font-weight: bold; }
        .total-label { text-align: center; font-weight: bold; }
        .mvt-row td { font-size: 7px; font-style: italic; color: #333; border-top: 1px dotted #999; border-bottom: 1px dotted #999; padding: 1px 3px; }
        .mvt-row td.mvt-date { padding-left: 10px; }

        .watermark {
            position: fixed; top: 35%; left: 0; width: 100%; text-align: center;
            opacity: 0.08; transform: rotate(-45deg); font-size: 110px; font-weight: bold;
            color: #000; z-index: -1000; text-transform: uppercase;
        }
    </style>
</head>

<body>
    <div class="watermark">COMPTAFLOW</div>

    @php
        $fmt = fn ($n) => $n > 0 ? number_format($n, 0, ',', ' ') : '';
        $debut = $date_debut ?? $exercice?->date_debut;
        $fin = $date_fin ?? $exercice?->date_fin;

        // Les sections, rangées par axe
        $parAxe = collect($results)->groupBy(fn ($s) => ($s->axe_code ?? '') . '|' . ($s->axe_libelle ?? 'Sans axe'));

        $tot = ['md' => 0, 'mc' => 0, 'sd' => 0, 'sc' => 0];
        $charges = ['md' => 0, 'mc' => 0];
        $produits = ['md' => 0, 'mc' => 0];
    @endphp

    <div class="header-container">
        <div class="header-row">
            <div class="header-left">
                <strong>{{ $company_name }}</strong><br>
                <span style="font-size: 8px;">Impression définitive</span>
            </div>
            <div class="header-center">
                <div class="main-title">Balance analytique</div>
                <div class="sub-title">{{ $axe_libelle }}@if($section_libelle) — {{ $section_libelle }}@endif</div>
            </div>
            <div class="header-right">
                @if($debut && $fin)
                    Période du {{ \Carbon\Carbon::parse($debut)->format('d/m/y') }}<br>
                    au {{ \Carbon\Carbon::parse($fin)->format('d/m/y') }}<br>
                @endif
                Tenue de compte : FCFA
            </div>
        </div>
        <div class="meta-info">
            <div class="header-row">
                <div class="header-left">© ComptaFlow - Logiciel de comptabilité</div>
                <div class="header-center">Date de tirage : {{ now()->format('d/m/y') }} à {{ now()->format('H:i:s') }}</div>
                <div class="header-right">{{ $exercice?->intitule }}</div>
            </div>
        </div>
    </div>

    <table class="balance-table">
        <thead>
            <tr>
                <th rowspan="2" class="col-compte">Numéro<br>de<br>compte</th>
                <th rowspan="2" class="col-intitule">Intitulé des comptes</th>
                <th colspan="2">Mouvements</th>
                <th colspan="2">Soldes</th>
            </tr>
            <tr>
                <th class="col-montant">Débit</th>
                <th class="col-montant">Crédit</th>
                <th class="col-montant">Débit</th>
                <th class="col-montant">Crédit</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($parAxe as $cleAxe => $sections)
                @php
                    [$axeCode, $axeNom] = explode('|', $cleAxe, 2);
                    $totAxe = ['md' => 0, 'mc' => 0, 'sd' => 0, 'sc' => 0];
                @endphp
                <tr class="axe-row"><td colspan="6">Axe {{ $axeCode }} — {{ $axeNom }}</td></tr>

                @foreach ($sections as $section)
                    @php $totSection = ['md' => 0, 'mc' => 0, 'sd' => 0, 'sc' => 0]; @endphp
                    <tr class="section-row"><td colspan="6">Section {{ $section->section_code }} — {{ $section->section_libelle }}</td></tr>

                    @foreach ($section->lignes as $ligne)
                        @php
                            $md = (float) $ligne->total_debit;
                            $mc = (float) $ligne->total_credit;
                            $solde = $md - $mc;
                            $sd = $solde > 0 ? $solde : 0;
                            $sc = $solde < 0 ? -$solde : 0;
                            foreach (['md' => $md, 'mc' => $mc, 'sd' => $sd, 'sc' => $sc] as $k => $v) {
                                $totSection[$k] += $v;
                            }
                            $classe = substr((string) $ligne->numero_de_compte, 0, 1);
                            if ($classe === '6') { $charges['md'] += $md; $charges['mc'] += $mc; }
                            if ($classe === '7') { $produits['md'] += $md; $produits['mc'] += $mc; }
                        @endphp
                        <tr>
                            <td class="col-compte">{{ $ligne->numero_de_compte }}</td>
                            <td class="col-intitule">{{ $ligne->compte_libelle }}</td>
                            <td class="col-montant">{{ $fmt($md) }}</td>
                            <td class="col-montant">{{ $fmt($mc) }}</td>
                            <td class="col-montant">{{ $fmt($sd) }}</td>
                            <td class="col-montant">{{ $fmt($sc) }}</td>
                        </tr>
                        @if(!empty($detail))
                            @foreach ($ligne->mouvements ?? [] as $m)
                                <tr class="mvt-row">
                                    <td class="mvt-date">{{ \Carbon\Carbon::parse($m->date)->format('d/m/y') }}</td>
                                    <td>{{ $m->code_journal }} · {{ $m->reference_piece ?: $m->n_saisie }} · {{ \Illuminate\Support\Str::limit($m->description_operation, 60) }}</td>
                                    <td class="col-montant">{{ $fmt((float) $m->debit) }}</td>
                                    <td class="col-montant">{{ $fmt((float) $m->credit) }}</td>
                                    <td></td><td></td>
                                </tr>
                            @endforeach
                        @endif
                    @endforeach

                    @php
                        $diff = $totSection['md'] - $totSection['mc'];
                        foreach ($totSection as $k => $v) { $totAxe[$k] += $v; }
                    @endphp
                    <tr class="total-row">
                        <td colspan="2" class="total-label">Total section {{ $section->section_code }}</td>
                        <td class="col-montant">{{ number_format($totSection['md'], 0, ',', ' ') }}</td>
                        <td class="col-montant">{{ number_format($totSection['mc'], 0, ',', ' ') }}</td>
                        <td class="col-montant">{{ $fmt($diff) }}</td>
                        <td class="col-montant">{{ $fmt(-$diff) }}</td>
                    </tr>
                @endforeach

                @php
                    $diff = $totAxe['md'] - $totAxe['mc'];
                    foreach ($totAxe as $k => $v) { $tot[$k] += $v; }
                @endphp
                <tr class="total-row">
                    <td colspan="2" class="total-label">Total axe {{ $axeNom }}</td>
                    <td class="col-montant">{{ number_format($totAxe['md'], 0, ',', ' ') }}</td>
                    <td class="col-montant">{{ number_format($totAxe['mc'], 0, ',', ' ') }}</td>
                    <td class="col-montant">{{ $fmt($diff) }}</td>
                    <td class="col-montant">{{ $fmt(-$diff) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center; padding: 12px;">Aucune ventilation analytique sur la période.</td></tr>
            @endforelse

            @php
                $dCharges = $charges['md'] - $charges['mc'];
                $dProduits = $produits['md'] - $produits['mc'];
                $diff = $tot['md'] - $tot['mc'];
            @endphp
            <tr class="total-row">
                <td colspan="2" class="total-label">Totaux comptes de charges (classe 6)</td>
                <td class="col-montant">{{ number_format($charges['md'], 0, ',', ' ') }}</td>
                <td class="col-montant">{{ number_format($charges['mc'], 0, ',', ' ') }}</td>
                <td class="col-montant">{{ $fmt($dCharges) }}</td>
                <td class="col-montant">{{ $fmt(-$dCharges) }}</td>
            </tr>
            <tr class="total-row">
                <td colspan="2" class="total-label">Totaux comptes de produits (classe 7)</td>
                <td class="col-montant">{{ number_format($produits['md'], 0, ',', ' ') }}</td>
                <td class="col-montant">{{ number_format($produits['mc'], 0, ',', ' ') }}</td>
                <td class="col-montant">{{ $fmt($dProduits) }}</td>
                <td class="col-montant">{{ $fmt(-$dProduits) }}</td>
            </tr>
            <tr class="total-row">
                <td colspan="2" class="total-label">Totaux de la balance analytique</td>
                <td class="col-montant">{{ number_format($tot['md'], 0, ',', ' ') }}</td>
                <td class="col-montant">{{ number_format($tot['mc'], 0, ',', ' ') }}</td>
                <td class="col-montant">{{ $fmt($diff) }}</td>
                <td class="col-montant">{{ $fmt(-$diff) }}</td>
            </tr>
        </tbody>
    </table>

    <script type="text/php">
    if (isset($pdf)) {
        $font = $fontMetrics->get_font("helvetica", "normal");
        $size = 7;
        $w = $pdf->get_width();
        $h = $pdf->get_height();
        $y = $h - 25;

        $text = "Page {PAGE_NUM} / {PAGE_COUNT}";
        $textWidth = $fontMetrics->get_text_width($text, $font, $size);
        $pdf->page_text($w - $textWidth - 20, $y, $text, $font, $size, [0,0,0]);

        $leftText = "© ComptaFlow | Impression générée par " . base64_decode('{{ base64_encode((string) $user_name) }}') . " le {{ now()->format('d/m/Y à H:i') }}";
        $pdf->page_text(20, $y, $leftText, $font, 7, [0,0,0]);
    }
    </script>
</body>
</html>
