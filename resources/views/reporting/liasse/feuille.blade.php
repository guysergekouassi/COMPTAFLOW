{{-- Une feuille A4 de la liasse. Variables : $p (définition de page, avec sa géométrie), $d (dossier), $nf,
     $idFeuille (facultatif : identifiant d'une seconde copie, ex. dans le volet des saisies).
     La géométrie (mm / pt) reprend celle de la page correspondante de la liasse de référence. --}}
@php
    $id = $d['ident'];
    $g = $p['geo'] ?? [];
    $cadre = $p['cadre'] ?? null;
    $tiret = fn ($v) => ($v === null || trim((string) $v) === '') ? '-' : $v;
    // Zone à renseigner : modifiable sur la feuille à l'écran, texte simple dans le PDF.
    $ed = \App\Services\Liasse\ChampsLiasse::editeur(!empty($pdf));
    $nccLib = str_starts_with($p['code'], 'NOTE_') && !in_array($p['code'], ['NOTE_1', 'NOTE_2', 'NOTE_11', 'NOTE_21', 'NOTE_22', 'NOTE_31', 'NOTE_34', 'NOTE_37'], true) && $d['regime'] !== 'smt' ? 'N° d\'identification fiscale :' : 'N° de compte contribuable (NCC) :';
    if (!empty($p['modele']) && $p['modele'] !== 'COMP_TVA_2') {
        $nccLib = trim((string) (\App\Services\Liasse\ClasseurModele::modele($p['modele'])['cells']['A5'][0] ?? $nccLib));
    }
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
<div class="lf-feuille" id="{{ $idFeuille ?? 'feuille-' . $p['code'] }}" data-code="{{ $p['code'] }}">
    @if($p['numero'] && isset($g['num']))
        <div class="lf-num" style="top:{{ $g['num'] - 0.3 }}mm; font-size:{{ min(9, max(6.5, $fs)) }}pt;">- {{ $p['numero_imprime'] ?? 0 }} -</div>
    @elseif($p['numero'] && !empty($p['num_top']))
        <div class="lf-num" style="top:{{ $p['num_top'] }}mm">- {{ $p['numero_imprime'] ?? 0 }} -</div>
    @endif
    @if($cadre && $g)
        @php
            $c = $g['cadre'] ?? [$droite - 25, $y0 - 7, $droite - 5, $y0 - 4.5];
            $cfs = max(4, ($g['cadre_fs'] ?? 5.3) * 1.22);
            $centre = ($c[0] + $c[2]) / 2;
            $bw = max(2 * ($droite - $centre), $c[2] - $c[0] + 6);
            $bl = $centre - $bw / 2;
            $bh = ($c[3] - $c[1]) + 3.6 * $fs / 8.2;
            $bt = ($c[1] + $c[3]) / 2 - $bh / 2;
        @endphp
        <div class="lf-cadre" style="left:{{ round($bl, 2) }}mm; right:auto; top:{{ round($bt, 2) }}mm; width:{{ round($bw, 2) }}mm; height:{{ round($bh, 2) }}mm; padding:{{ round(1.2 * $cfs / 5.3, 2) }}mm 0 0; font-size:{{ $cfs }}pt;">@foreach($cadre as $l){{ $l }}@if(!$loop->last)<br>@endif @endforeach</div>
        <div class="lf-ident" style="left:0; top:0; width:210mm; height:{{ $y0 + 4 * $ls }}mm; font-size:{{ $fs }}pt;">
            {!! $lib($x, $y0, 'Dénomination sociale de l\'entité :') !!}
            {!! $champ($vx, $y0, $droite - $vx, $ed('ident.denomination', $id['denomination'])) !!}
            {!! $lib($x, $y0 + $ls, 'Adresse :') !!}
            {!! $champ($ax, $y0 + $ls, $sx - 1 - $ax, $ed('ident.adresse', $id['adresse'], '-')) !!}
            {!! $lib($sx, $y0 + $ls, 'Sigle usuel :') !!}
            {!! $champ($svx, $y0 + $ls, $droite - $svx, $ed('ident.sigle', $id['sigle'], '-'), 'center') !!}
            {!! $lib($x, $y0 + 2 * $ls, $nccLib) !!}
            {!! $champ($vx, $y0 + 2 * $ls, $ex - 1 - $vx, $ed('ident.ncc', $id['ncc'], '-', ['type' => 'ncc'])) !!}
            {!! $lib($ex, $y0 + 2 * $ls, 'Exercice clos le :') !!}
            {!! $champ($evx, $y0 + 2 * $ls, $dx - 1 - $evx, $id['fin']->format('d/m/Y'), 'center') !!}
            {!! $lib($dx, $y0 + 2 * $ls, 'Durée (en mois) :') !!}
            {!! $champ($dvx, $y0 + 2 * $ls, $droite - $dvx, $id['duree'], 'center') !!}
            {!! $lib($x, $y0 + 3 * $ls, 'N° de télédéclarant (NTD) :') !!}
            {!! $champ($vx, $y0 + 3 * $ls, $droite - $vx, $ed('ident.ntd', $id['ntd'], '-')) !!}
        </div>
    @endif
    @include('reporting.liasse.pages.' . $p['vue'], ['g' => $g])
</div>
