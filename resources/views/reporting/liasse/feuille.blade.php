{{-- Une feuille A4 de la liasse. Variables : $p (définition de page, avec sa géométrie), $d (dossier), $nf.
     La géométrie (mm / pt) reprend celle de la page correspondante de la liasse de référence. --}}
@php
    $id = $d['ident'];
    $g = $p['geo'] ?? [];
    $cadre = $p['cadre'] ?? null;
    $tiret = fn ($v) => ($v === null || trim((string) $v) === '') ? '-' : $v;
    $nccLib = str_starts_with($p['code'], 'NOTE_') && !in_array($p['code'], ['NOTE_37'], true) && $d['regime'] !== 'smt' ? 'N° d\'identification fiscale :' : 'N° de compte contribuable (NCC) :';
    $fs = $g['fs'] ?? 7.4;
    $k = $fs * 0.3528;              // largeur (mm) d'un caractère de chasse 1
    $x = $g['x'] ?? 18.5;
    $vx = $g['vx'] ?? 68.9;
    $droite = max(($g['right'] ?? 192), ($g['cadre'][2] ?? 0) + 1);
    $ls = $g['ls'] ?? 4.36;
    $y0 = ($g['y'] ?? 31) - $ls * 0.2;
    $h = $ls * 0.95;
    $sx = $g['sx'] ?? 150; $ex = $g['ex'] ?? 99; $dx = $g['dx'] ?? 156;
    $ax = $x + ($vx - $x) * 0.4;
    $svx = $sx + 5.45 * $k + 1.5;
    $evx = $ex + 7.5 * $k + 1.5;
    $dvx = $dx + 7.72 * $k + 1.5;
    if ($dx <= $sx + 1) { $dvx = $svx; }
    $champ = fn ($l, $t, $w, $txt, $align = 'left') => '<div class="v" style="left:' . round($l, 2) . 'mm;top:' . round($t, 2) . 'mm;width:' . round(max($w, 4), 2) . 'mm;height:' . round($h, 2) . 'mm;line-height:' . round($h, 2) . 'mm;text-align:' . $align . ';padding-left:.5mm">' . e($txt) . '</div>';
    $lib = fn ($l, $t, $txt) => '<div style="left:' . round($l, 2) . 'mm;top:' . round($t, 2) . 'mm;height:' . round($h, 2) . 'mm;line-height:' . round($h, 2) . 'mm">' . e($txt) . '</div>';
@endphp
<div class="lf-feuille" id="feuille-{{ $p['code'] }}" data-code="{{ $p['code'] }}">
    @if($p['numero'] && isset($g['num']))
        <div class="lf-num" style="top:{{ $g['num'] - 0.3 }}mm; font-size:{{ min(9, max(6.5, $fs)) }}pt;">- {{ $p['numero_imprime'] ?? 0 }} -</div>
    @elseif($p['numero'] && !empty($p['num_top']))
        <div class="lf-num" style="top:{{ $p['num_top'] }}mm">- {{ $p['numero_imprime'] ?? 0 }} -</div>
    @endif
    @if($cadre && $g)
        @php
            $c = $g['cadre'] ?? [$droite - 25, $y0 - 7, $droite - 5, $y0 - 4.5];
            $cfs = max(3.5, $g['cadre_fs'] ?? 5.3);
            $tw = $c[2] - $c[0];
            $bw = max($tw + 6 * $cfs / 5.3, 30.5 * $fs / 7.4);
            $bl = min(($c[0] + $c[2]) / 2 - $bw / 2, 209 - $bw);
            $nbl = count($cadre);
            $bh = $nbl * $cfs * 0.3528 * 1.25 + 2.4 * $cfs / 5.3;
            $bt = ($c[1] + $c[3]) / 2 - $bh / 2;
        @endphp
        <div class="lf-cadre" style="left:{{ round($bl, 2) }}mm; right:auto; top:{{ round($bt, 2) }}mm; width:{{ round($bw, 2) }}mm; height:{{ round($bh, 2) }}mm; padding:{{ round(1.2 * $cfs / 5.3, 2) }}mm 0 0; font-size:{{ $cfs }}pt;">@foreach($cadre as $l){{ $l }}@if(!$loop->last)<br>@endif @endforeach</div>
        <div class="lf-ident" style="left:0; top:0; width:210mm; height:{{ $y0 + 4 * $ls }}mm; font-size:{{ $fs }}pt;">
            {!! $lib($x, $y0, 'Dénomination sociale de l\'entité :') !!}
            {!! $champ($vx, $y0, $droite - $vx, $id['denomination']) !!}
            {!! $lib($x, $y0 + $ls, 'Adresse :') !!}
            {!! $champ($ax, $y0 + $ls, $sx - 1 - $ax, $tiret($id['adresse'])) !!}
            {!! $lib($sx, $y0 + $ls, 'Sigle usuel :') !!}
            {!! $champ($svx, $y0 + $ls, $droite - $svx, $tiret($id['sigle']), 'center') !!}
            {!! $lib($x, $y0 + 2 * $ls, $nccLib) !!}
            {!! $champ($vx, $y0 + 2 * $ls, $ex - 1 - $vx, $tiret($id['ncc'])) !!}
            {!! $lib($ex, $y0 + 2 * $ls, 'Exercice clos le :') !!}
            {!! $champ($evx, $y0 + 2 * $ls, $dx - 1 - $evx, $id['fin']->format('d/m/Y'), 'center') !!}
            {!! $lib($dx, $y0 + 2 * $ls, 'Durée (en mois) :') !!}
            {!! $champ($dvx, $y0 + 2 * $ls, $droite - $dvx, $id['duree'], 'center') !!}
            {!! $lib($x, $y0 + 3 * $ls, 'N° de télédéclarant (NTD) :') !!}
            {!! $champ($vx, $y0 + 3 * $ls, $droite - $vx, $tiret($id['ntd'])) !!}
        </div>
    @endif
    @if(in_array($p['vue'], ['bilan', 'bilan_actif', 'bilan_passif', 'resultat', 'tft', 'smt_bilan', 'smt_actif', 'smt_passif', 'smt_resultat', 'smt_note_7'], true))
        <div class="lf-abs lf-ancien" style="left:{{ $x - 0.8 }}mm; top:{{ ($g['titre'][0] ?? 40) - 0.5 }}mm; width:{{ $droite - $x + 1.6 }}mm; font-size:{{ $fs * 0.9 }}pt;">
            @include('reporting.liasse.pages.' . $p['vue'], ['g' => $g])
        </div>
    @else
        @include('reporting.liasse.pages.' . $p['vue'], ['g' => $g])
    @endif
</div>
