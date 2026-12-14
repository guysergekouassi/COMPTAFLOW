{{-- Tableau des flux de trésorerie (cotes du modèle, px à 80 dpi / 3.15). FF à FQ modifiables à l'écran. --}}
@php
    $T = $d['tft']['lignes']; $T1 = $d['tftN1']['lignes'] ?? null; $src = $d['tft']['source'];
    $mm = fn ($px) => round($px / 3.15, 2);
    $cell = function ($x, $st = '') {
        $r = round((float) $x);
        $sg = $r < 0 ? '-' : '';
        $s = $r == 0 ? '-' : number_format(abs($r), 0, ',', ' ');

        return '<td style="border-right:0;padding:0 0 0 .5mm;' . $st . '">' . $sg . '</td><td class="m" style="border-left:0;' . $st . '">' . $s . '</td>';
    };
    $L = [
        ['ZA', 'Trésorerie nette au 1er janvier<br>(Trésorerie actif N-1 - Trésorerie passif N-1)', 'A', 'g', 26],
        ['', 'Flux de trésorerie provenant des activités opérationnelles', '', 'h'],
        ['FA', '<b>Capacité d\'Autofinancement Globale (CAFG)</b>'], ['FB', '- Variation d\'actif circulant HAO (1)'], ['FC', '- Variation des stocks'], ['FD', '-  Variation des créances'], ['FE', '+ Variation du passif circulant (1)'],
        ['', '<b>Variation du BF lié aux activités opérationnelles<br><br>FB+FC+FD+FE :</b>', '', 'bf', 33],
        ['ZB', 'Flux de trésorerie provenant des activités opérationnelles  (Somme FA à FE)', 'B', 'g'],
        ['', 'Flux de trésorerie provenant des activités d\'investissements', '', 'h'],
        ['FF', '- Décaissements liés aux acquisitions d\'immobilisations incorporelles'], ['FG', '- Décaissements liés aux acquisitions d\'immobilisations corporelles'], ['FH', '- Décaissements liés aux acquisitions d\'immobilisations financières'],
        ['FI', '+ Encaissements liés aux cessions d\'immobilisations incorporelles et corporelles'], ['FJ', '+ Encaissements liés aux cessions d\'immobilisations financières'],
        ['ZC', 'Flux de trésorerie provenant des activités d\'investissement (somme FF à FJ)', 'C', 'g'],
        ['', 'Flux de trésorerie provenant du financement par les capitaux propres', '', 'h'],
        ['FK', '+ Augmentations de capital par apports nouveaux'], ['FL', '+ Subventions d\'investissement reçues'], ['FM', '- Prélèvements sur le capital'], ['FN', '- Dividendes versés'],
        ['ZD', 'Flux de trésorerie provenant des capitaux propres (somme FK à FN)', 'D', 'g'],
        ['', 'Trésorerie provenant du financement par les capitaux étrangers', '', 'h'],
        ['FO', '+ Emprunts (2)'], ['FP', '+ Autres dettes financières diverses (3)'], ['FQ', '- Remboursements des emprunts et autres dettes financières'],
        ['ZE', 'Flux de trésorerie provenant des capitaux étrangers (somme FO à FQ)', 'E', 'g'], ['ZF', 'Flux de trésorerie provenant des activités de financement (D+E)', 'F', 'g'],
        ['ZG', 'VARIATION DE LA TRÉSORERIE NETTE DE LA PÉRIODE (B+C+F)', 'G', 'g'],
        ['ZH', 'Trésorerie nette au 31 Décembre (G+A)', 'H', 'g', 18],
        ['CTRL', '<span style="font-weight:normal">Contrôle : Trésorerie actif N - Trésorerie passif N</span>', '', 'g', 15],
    ];
    $bfN = ($T['FB'] ?? 0) + ($T['FC'] ?? 0) + ($T['FD'] ?? 0) + ($T['FE'] ?? 0);
    $bfN1 = $T1 ? ($T1['FB'] ?? 0) + ($T1['FC'] ?? 0) + ($T1['FD'] ?? 0) + ($T1['FE'] ?? 0) : 0;
    $nfmt = fn ($x) => (round($x) < 0 ? '-' : '') . number_format(abs(round($x)), 0, ',', ' ');
@endphp
@include('reporting.liasse.pages._corps', ['titre' => 'TABLEAU DES FLUX DE TRESORERIE'])
<table class="lf-t lf-abs" style="left:{{ $mm(28) }}mm; top:{{ $mm(149) }}mm; width:{{ $mm(605) }}mm; font-size:7.8pt;">
    <colgroup>@foreach([22, 373, 15, 33, 7, 74, 7, 74] as $w)<col style="width:{{ $mm($w) }}mm">@endforeach</colgroup>
    <tr style="height:{{ $mm(15) }}mm"><th class="h" rowspan="2">REF</th><th class="h" rowspan="2" colspan="2">LIBELLES</th><th class="h" rowspan="2">NOTE</th><th class="h" colspan="2">EXERCICE</th><th class="h" colspan="2">EXERCICE</th></tr>
    <tr style="height:{{ $mm(15) }}mm"><th class="h" colspan="2">N</th><th class="h" colspan="2">N-1</th></tr>
    @foreach($L as $l)
        @php $t = $l[3] ?? ''; $st = $t === 'g' ? 'background:#d9d9d9;font-weight:bold;' : ($t === 'h' ? 'background:#f2f2f2;font-weight:bold;' : ''); $h = $l[4] ?? 16.8; @endphp
        <tr style="height:{{ $mm($h) }}mm">
            <td class="c" style="{{ $st }}">{{ $l[0] === 'CTRL' ? '' : $l[0] }}</td>
            @if($t === 'bf')
                <td style="padding-left:2.6mm; border-right:0">{!! $l[1] !!}</td><td style="border-left:0"></td><td></td>
                <td colspan="2" class="m" style="vertical-align:bottom">{{ $nfmt($bfN) }}</td><td colspan="2" class="m" style="vertical-align:bottom">{{ $T1 ? $nfmt($bfN1) : '' }}</td>
            @else
                <td style="padding-left:2.6mm; {{ $st }}">{!! $l[1] !!}</td><td class="c" style="font-weight:bold; {{ $st }}">{{ $l[2] ?? '' }}</td><td style="{{ $st }}"></td>
                @if($l[0] === 'CTRL')
                    {!! $cell($T['ZH'] ?? 0, 'font-weight:normal;') !!}
                @elseif($l[0] !== '' && in_array($l[0], \App\Services\Liasse\LiasseSyscohada::TFT_SAISIES, true) && empty($pdf))
                    <td colspan="2" class="m"><input type="text" class="lf-input m" data-tft="{{ $l[0] }}" value="{{ ($src[$l[0]] ?? '') === 'saisie' ? round($T[$l[0]]) : '' }}" placeholder="{{ round($T[$l[0]] ?? 0) ? $nfmt($T[$l[0]]) : '-' }}" title="Calcul proposé. Saisissez un montant pour le remplacer, videz la case pour revenir au calcul."></td>
                @elseif($l[0] !== '')
                    {!! $cell($T[$l[0]] ?? 0, $st) !!}
                @else
                    <td colspan="2" style="{{ $st }}"></td>
                @endif
                @if($l[0] !== '' && $T1)
                    {!! $cell($T1[$l[0] === 'CTRL' ? 'ZH' : $l[0]] ?? 0, $l[0] === 'CTRL' ? 'font-weight:normal;' : $st) !!}
                @else
                    <td colspan="2" style="{{ $st }}"></td>
                @endif
            @endif
        </tr>
    @endforeach
</table>
<div class="lf-abs lf-cal" style="left:{{ $mm(36) }}mm; top:{{ $mm(732) }}mm; width:{{ $mm(590) }}mm; font-size:8.4pt; line-height:1.3;">
    <div style="padding-left:{{ $mm(17) }}mm">A l’exclusion des variations des créances et dettes liées aux activités d’investissement</div>
    <div>(1)&nbsp;&nbsp;&nbsp;(variation des&nbsp; créances sur cession d’immobilisation et des dettes sur acquisition ou production d’immobilisation) et de financement (par exemple variation des créances sur subventions d’investissements reçues).</div>
    <div style="font-family:Helvetica; font-size:6.3pt; margin-top:1mm">(2)&nbsp;&nbsp;&nbsp;&nbsp; Comptes 161,&nbsp; 162, 1661, 1662</div>
    <div style="font-family:Helvetica; font-size:6.3pt; margin-top:1mm">(3)&nbsp;&nbsp;&nbsp;&nbsp; Comptes 16 sauf Comptes (161,&nbsp; 162, 1661, 1662) et comptes 18</div>
</div>
