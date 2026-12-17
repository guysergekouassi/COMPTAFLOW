<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Grand livre analytique</title>
    {{-- Même présentation que le grand livre général (grand_livre.blade.php) : un bloc par section. --}}
    <style>
        @page { margin: 110px 20px 35px 20px; }
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 9.5px; margin: 0; color: #000; background: #fff; }

        #header-box { position: fixed; top: -95px; left: 0; right: 0; height: 75px; border: 1px solid #000; padding: 5px; }
        .header-top-row { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        .header-top-row td { border: none !important; vertical-align: top; padding: 2px 5px; }
        .header-bottom-bar { border-top: 1px solid #ccc; padding-top: 3px; font-size: 8.5px; color: #333; }
        .header-bottom-row { width: 100%; border-collapse: collapse; }
        .header-bottom-row td { border: none !important; padding: 0 5px; }
        .company-name { font-weight: bold; font-size: 11px; text-transform: lowercase; }
        .title-large { font-size: 16px; font-weight: bold; text-transform: uppercase; text-align: center; }
        .title-sub { font-size: 9px; text-align: center; }
        .info-right { text-align: right; font-size: 9px; }
        .subtitle-range { text-align: center; font-weight: bold; font-size: 9.5px; margin-top: 2px; }

        .account-box { margin-bottom: 20px; }
        .account-box-header { background-color: #f3f4f6; padding: 6px 10px; border: 1px solid #000; font-weight: bold; font-size: 10px; margin-bottom: -1px; }
        .account-box-header .axe { font-weight: normal; font-size: 9px; margin-left: 10px; }
        table.data-table { width: 100%; border-collapse: collapse; border: 1px solid #000; table-layout: fixed; }
        table.data-table th { background-color: #f9fafb; border: 1px solid #000; padding: 5px; font-weight: bold; text-align: center; font-size: 9px; }
        table.data-table td { padding: 4px 6px; border: 1px solid #000; font-size: 9px; vertical-align: middle; }
        .account-total-row { font-weight: bold; background-color: #fff; }
        .amount { text-align: right; white-space: nowrap; }
        .center { text-align: center; }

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
        $debut = $date_debut ?? $exercice?->date_debut;
        $fin = $date_fin ?? $exercice?->date_fin;
        $parSection = collect($results)->groupBy('section_id');
        $grandDebit = 0;
        $grandCredit = 0;
        $fmt = fn ($n) => $n != 0 ? number_format($n, 0, ',', ' ') : '';
    @endphp

    <div id="header-box">
        <table class="header-top-row">
            <tr>
                <td style="width: 30%;">
                    <div class="company-name">{{ $company_name }}</div>
                    <div style="font-size: 9px;">Impression définitive</div>
                </td>
                <td style="width: 40%;">
                    <div class="title-large">Grand livre analytique</div>
                    <div class="title-sub">{{ $axe_libelle }}</div>
                    @if($section_libelle)
                        <div class="subtitle-range">{{ $section_libelle }}</div>
                    @endif
                </td>
                <td style="width: 30%;" class="info-right">
                    @if($debut && $fin)
                        Période du {{ \Carbon\Carbon::parse($debut)->format('d/m/y') }}<br>
                        au {{ \Carbon\Carbon::parse($fin)->format('d/m/y') }}<br>
                    @endif
                    Tenue de compte : FCFA
                </td>
            </tr>
        </table>
        <div class="header-bottom-bar">
            <table class="header-bottom-row">
                <tr>
                    <td style="width: 33%; text-align: left;">© ComptaFlow - Logiciel de comptabilité</td>
                    <td style="width: 34%; text-align: center;">Date de tirage : {{ now()->format('d/m/y à H:i:s') }}</td>
                    <td style="width: 33%; text-align: right; color: transparent;">Page : 000</td>
                </tr>
            </table>
        </div>
    </div>

    @forelse ($parSection as $mouvements)
        @php
            $premier = $mouvements->first();
            $solde = 0;
            $totDebit = 0;
            $totCredit = 0;
        @endphp
        <div class="account-box">
            <div class="account-box-header">
                Section {{ $premier->section_code }} - {{ $premier->section_libelle }}
                <span class="axe">(Axe {{ $premier->axe_code }} — {{ $premier->axe_libelle }})</span>
            </div>
            <table class="data-table">
                <colgroup>
                    <col style="width: 7%;"><col style="width: 9%;"><col style="width: 5%;">
                    <col style="width: 8%;"><col style="width: 8%;"><col style="width: 26%;">
                    <col style="width: 5%;"><col style="width: 11%;"><col style="width: 11%;"><col style="width: 10%;">
                </colgroup>
                <tbody>
                    <tr style="background-color: #f3f4f6;">
                        <th>Date</th>
                        <th>Compte</th>
                        <th>C.J</th>
                        <th>N° pièce</th>
                        <th>N° saisie</th>
                        <th>Libellé écriture</th>
                        <th>% vent.</th>
                        <th>Mouvement débit</th>
                        <th>Mouvement crédit</th>
                        <th>Solde progressif</th>
                    </tr>
                    @foreach ($mouvements as $m)
                        @php
                            $d = (float) $m->mouvement_debit;
                            $c = (float) $m->mouvement_credit;
                            $solde += $d - $c;
                            $totDebit += $d;
                            $totCredit += $c;
                        @endphp
                        <tr>
                            <td class="center">{{ \Carbon\Carbon::parse($m->date)->format('d/m/y') }}</td>
                            <td style="font-size: 8px;">{{ $m->numero_de_compte }}</td>
                            <td class="center">{{ $m->code_journal }}</td>
                            <td class="center">{{ $m->reference_piece }}</td>
                            <td class="center">{{ $m->n_saisie }}</td>
                            <td>{{ $m->description_operation }}</td>
                            <td class="center">{{ $m->pourcentage !== null ? rtrim(rtrim(number_format((float) $m->pourcentage, 2, ',', ''), '0'), ',') . ' %' : '' }}</td>
                            <td class="amount">{{ $fmt($d) }}</td>
                            <td class="amount">{{ $fmt($c) }}</td>
                            <td class="amount">{{ number_format($solde, 0, ',', ' ') }}</td>
                        </tr>
                    @endforeach
                    @php $grandDebit += $totDebit; $grandCredit += $totCredit; @endphp
                    <tr class="account-total-row">
                        <td colspan="7" style="text-align: right; padding-right: 20px;">Total section {{ $premier->section_code }}</td>
                        <td class="amount">{{ number_format($totDebit, 0, ',', ' ') }}</td>
                        <td class="amount">{{ number_format($totCredit, 0, ',', ' ') }}</td>
                        <td class="amount">{{ number_format($totDebit - $totCredit, 0, ',', ' ') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    @empty
        <div style="border: 1px solid #000; padding: 12px; text-align: center;">Aucune ventilation analytique sur la période.</div>
    @endforelse

    @if($grandDebit > 0 || $grandCredit > 0)
        <div style="margin-top: 20px; border: 1px solid #333; padding: 10px;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr style="font-weight: bold; font-size: 11px;">
                    <td style="width: 70%; text-align: right; padding-right: 20px;">TOTAUX GÉNÉRAUX</td>
                    <td class="amount" style="width: 10%;">{{ number_format($grandDebit, 0, ',', ' ') }}</td>
                    <td class="amount" style="width: 10%;">{{ number_format($grandCredit, 0, ',', ' ') }}</td>
                    <td class="amount" style="width: 10%;">{{ number_format($grandDebit - $grandCredit, 0, ',', ' ') }}</td>
                </tr>
            </table>
        </div>
    @endif

    <script type="text/php">
    if (isset($pdf)) {
        $font = $fontMetrics->get_font("helvetica", "normal");
        $size = 7;
        $w = $pdf->get_width();
        $h = $pdf->get_height();
        $y = $h - 25;

        $text = "Page {PAGE_NUM} / {PAGE_COUNT}";
        $textWidth = $fontMetrics->get_text_width($text, $font, $size);
        $pdf->page_text(($w - $textWidth) / 2, $y, $text, $font, $size, [0,0,0]);

        $leftText = "© ComptaFlow | Impression générée par " . base64_decode('{{ base64_encode((string) $user_name) }}');
        $pdf->page_text(20, $y, $leftText, $font, 7, [0,0,0]);

        $dateText = "tirage le {{ now()->format('d/m/Y H:i') }}";
        $dateTextWidth = $fontMetrics->get_text_width($dateText, $font, 7);
        $pdf->page_text($w - $dateTextWidth - 20, $y, $dateText, $font, 7, [0,0,0]);

        $headerPageText = "Page : {PAGE_NUM} / {PAGE_COUNT}";
        $headerPageTextWidth = $fontMetrics->get_text_width($headerPageText, $font, 8.5);
        $pdf->page_text($w - 85, 51, $headerPageText, $font, 8.5, [0,0,0]);
    }
    </script>
</body>
</html>
