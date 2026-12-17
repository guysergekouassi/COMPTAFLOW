{{-- Ouverture du corps d'une feuille : titre vert puis zone de contenu, cotes de la page de référence.
     Variables : $g (géométrie), $titre, $gauche/$largeur optionnels. --}}
@php
    $gx = ($g['x'] ?? 18.5) - 0.8;
    $gw = ($g['right'] ?? 192) - $gx + 0.8;
    $gt = $g['titre'] ?? [($g['y'] ?? 31) + 19, 9];
    $gfs = $g['fs'] ?? 7.4;
@endphp
<div class="lf-titre lf-abs" style="left:{{ $gx }}mm; width:{{ $gw }}mm; top:{{ $gt[0] - 0.4 }}mm; font-size:{{ $gt[1] }}pt; line-height:1.15;">{!! $titre !!}</div>
