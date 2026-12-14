{{-- Feuille reprise du classeur Excel du modèle DGI (notes et états supplémentaires) :
     colonnes, hauteurs, fusions, bordures, polices et formats de la feuille, mis à l'échelle de la page
     comme l'ajustement à la page d'Excel. À l'écran, les cellules de saisie sont modifiables.
     Variables : $p (avec modele, tranche, suite, suites), $d, $g. --}}
@php
    use App\Services\Liasse\ClasseurModele as CM;
    $cle = $p['modele'];
    $m = CM::modele($cle);
    $f = $d['modeles'][$cle];
    $pdfMode = !empty($pdf);
    [$r1, $r2] = $p['tranche'];
    [$gx, $gw, $top] = \App\Services\Liasse\DossierLiasse::zoneModele($g, (string) ($m['cells']['A7'][0] ?? ''));
    $s = CM::echelle($m, $gw);
    $larg = array_map(fn ($w) => round(CM::largeurColonne($w) * $s, 2), $m['cols']);
    $nbCol = count($larg);
    $tw = array_sum($larg);
    $gauche = $gx + max(0, ($gw - $tw) / 2);

    // Fusions : cellule de départ => [colonnes, lignes] ; cellules couvertes.
    $fus = [];
    $couv = [];
    foreach ($m['merges'] as [$c, $cs, $rs]) {
        [$lc, $lr] = CM::decouper($c);
        $ci = CM::colonne($lc);
        $fus[$c] = [$cs, $rs];
        for ($r = $lr; $r < $lr + $rs; $r++) {
            for ($k = $ci; $k < $ci + $cs; $k++) {
                if ($r !== $lr || $k !== $ci) {
                    $couv[CM::lettre($k) . $r] = true;
                }
            }
        }
    }

    $police = fn ($n) => match (true) {
        str_contains($n, 'Calibri') => 'Carlito, Calibri, sans-serif',
        str_contains($n, 'Times') => '\'Times New Roman\', Times, serif',
        default => 'Helvetica, Arial, sans-serif',
    };
    $bord = fn ($b) => $b ? max(0.1, $b[0]) . 'mm ' . ($b[1] === 'dashed' ? 'dashed' : 'solid') . ' #' . $b[2] : '0';

    $milliers = fn ($v, $dec) => ($v < 0 ? '-' : '') . number_format(abs($v), $dec, ',', ' ');
    $format = function ($v, string $nf) use ($milliers) {
        if ($v === null || $v === '') {
            return '';
        }
        if (is_bool($v)) {
            return $v ? 'VRAI' : 'FAUX';
        }
        if (!is_int($v) && !is_float($v)) {
            return (string) $v;
        }
        $sections = explode(';', $nf);
        if ($v == 0 && count($sections) >= 3 && !str_contains($sections[2], '0')) {
            return '-';
        }
        return match (true) {
            str_contains($nf, '%') => number_format($v * 100, substr_count(explode('%', $nf)[0], '0') > 1 ? 2 : 0, ',', ' ') . ' %',
            $nf === 'mm-dd-yy' => $v > 0 ? date('d/m/Y', (int) round(($v - 25569) * 86400)) : '',
            str_contains($nf, '0.00') => $milliers($v, 2),
            str_contains($nf, '0.0') => $milliers($v, 1),
            str_contains($nf, '#,##0') => $milliers(round($v), 0),
            $nf === '0' => (string) round($v),
            default => (string) (floor($v) == $v ? (int) $v : round($v, 6)),
        };
    };
@endphp
@include('reporting.liasse.pages._corps', ['titre' => nl2br(e(trim((string) ($f['valeurs']['A7'] ?? '')))) . (($p['suite'] ?? 1) > 1 ? ' (suite)' : '')])
<table class="lf-m lf-abs" style="left:{{ round($gauche, 2) }}mm; top:{{ round($top, 2) }}mm; width:{{ round($tw, 2) }}mm;">
    <colgroup>@foreach($larg as $w)<col style="width:{{ $w }}mm">@endforeach</colgroup>
    @for($r = $r1; $r <= $r2; $r++)
        <tr style="height:{{ round(($m['rows'][$r - 1] ?? 15) * 0.3528 * $s, 2) }}mm">
            @for($c = 1; $c <= $nbCol; $c++)
                @php
                    $co = CM::lettre($c) . $r;
                    if (isset($couv[$co])) { continue; }
                    $cell = $m['cells'][$co] ?? null;
                    [$cs, $rs] = $fus[$co] ?? [1, 1];
                    $rs = min($rs, $r2 - $r + 1);
                    $st = $cell ? $m['styles'][$cell[1]] : null;
                    $css = '';
                    $txt = '';
                    $saisie = $f['saisies'][$co] ?? null;
                    if ($st) {
                        $v = $f['valeurs'][$co] ?? $cell[0];
                        $num = is_int($v) || is_float($v);
                        // Comme Excel, un texte non renvoyé à la ligne déborde sur les cellules vides de droite.
                        if (!$num && !$st['w'] && $cs === 1 && $rs === 1 && in_array($st['h'], [null, 'left', 'general'], true) && trim((string) $v) !== '') {
                            while ($c + $cs <= $nbCol) {
                                $nx = CM::lettre($c + $cs) . $r;
                                $nc = $m['cells'][$nx] ?? null;
                                if (isset($couv[$nx]) || isset($fus[$nx]) || isset($f['saisies'][$nx]) || ($nc && (($f['valeurs'][$nx] ?? $nc[0]) !== null && ($f['valeurs'][$nx] ?? $nc[0]) !== '' || $m['styles'][$nc[1]]['bg'] || $m['styles'][$nc[1]]['bl']))) {
                                    break;
                                }
                                $couv[$nx] = true;
                                $cs++;
                            }
                        }
                        $fin = $m['cells'][CM::lettre($c + $cs - 1) . $r][1] ?? $cell[1];
                        $bas = $m['cells'][CM::lettre($c) . ($r + $rs - 1)][1] ?? $cell[1];
                        $h = $st['h'] ?: ($num ? 'right' : 'left');
                        $h = match ($h) { 'centerContinuous', 'center' => 'center', 'right' => 'right', 'justify' => 'justify', default => 'left' };
                        $css = 'font-family:' . $police($st['f']) . ';font-size:' . round($st['s'] * $s, 2) . 'pt;'
                            . ($st['b'] ? 'font-weight:bold;' : '') . ($st['i'] ? 'font-style:italic;' : '') . ($st['u'] ? 'text-decoration:underline;' : '')
                            . ($st['c'] && $st['c'] !== '000000' ? 'color:#' . $st['c'] . ';' : '') . ($st['bg'] ? 'background:#' . $st['bg'] . ';' : '')
                            . 'text-align:' . $h . ';vertical-align:' . ($st['v'] === 'top' ? 'top' : ($st['v'] === 'center' ? 'middle' : 'bottom')) . ';'
                            . ($num ? 'white-space:nowrap;' : 'white-space:normal;') . ($st['ind'] ? 'padding-left:' . round($st['ind'] * 2.6 * $s, 2) . 'mm;' : '')
                            . 'border-left:' . $bord($st['bl']) . ';border-top:' . $bord($st['bt']) . ';border-right:' . $bord($m['styles'][$fin]['br']) . ';border-bottom:' . $bord($m['styles'][$bas]['bb']) . ';';
                        $txt = $format($v, (string) $st['nf']);
                    }
                @endphp
                <td @if($cs > 1) colspan="{{ $cs }}" @endif @if($rs > 1) rowspan="{{ $rs }}" @endif @if($css) style="{{ $css }}" @endif>@if($saisie && !$pdfMode)<textarea class="lf-input lf-msaisie" rows="1" data-cle="{{ $saisie }}" title="Saisie : {{ $co }}">{{ $d['saisies'][$saisie] ?? '' }}</textarea>@else{!! nl2br(e($txt)) !!}@endif</td>
            @endfor
        </tr>
    @endfor
</table>
