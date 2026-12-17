{{-- Fiche R2 : cotes relevées sur le modèle (px à 150 dpi / 5.906). --}}
@php
    $id = $d['ident'];
    $k = 5.906;
    $mm = fn ($px) => round($px / $k, 2);
    $code = fn ($c, $y) => '<div class="lf-abs" style="left:' . $mm(88) . 'mm;top:' . $mm($y - 13) . 'mm;width:' . $mm(45) . 'mm;height:' . $mm(28) . 'mm;background:#d9d9d9;border:0.25mm solid #808080;border-right-width:.45mm;border-bottom-width:.45mm;text-align:center;font-weight:bold;font-size:6.4pt;line-height:' . $mm(26) . 'mm">' . $c . '</div>';
    $txt = fn ($v, $x, $y, $opt = '') => '<div class="lf-abs" style="left:' . $mm($x) . 'mm;top:' . $mm($y - 10) . 'mm;font-size:7.6pt;white-space:nowrap;line-height:' . $mm(23) . 'mm;' . $opt . '">' . $v . '</div>';
    $box = fn ($v, $x1, $x2, $y, $align = 'left') => '<div class="lf-abs" style="left:' . $mm($x1) . 'mm;top:' . $mm($y - 14) . 'mm;width:' . $mm($x2 - $x1) . 'mm;height:' . $mm(30) . 'mm;line-height:' . $mm(28) . 'mm;border-left:0.25mm solid #808080;border-bottom:0.25mm solid #808080;border-right:0.45mm solid #808080;font-weight:bold;font-size:7.6pt;padding:0 1mm;text-align:' . $align . '">' . e($v) . '</div>';
    $acts = array_values($d['activites']);
    $tot = array_sum(array_map(fn ($a) => (float) str_replace([' ', ','], ['', '.'], (string) ($a['montant'] ?? 0)), $acts));
    $n0 = fn ($v) => number_format(round((float) $v), 0, ',', ' ');
    $pc = fn ($v) => number_format($tot ? (float) $v / $tot * 100 : 0, 2, ',', ' ') . '%';
    $lignes = array_pad(array_slice($acts, 0, 11), 11, []);
    $ctrl = $id['type_controle'] ?? '';
@endphp
@include('reporting.liasse.pages._corps', ['titre' => 'FICHE&nbsp; R2 : FICHE D\'IDENTIFICATION ET RENSEIGNEMENTS DIVERS 2'])
<div class="lf-abs" style="left:{{ $mm(87) }}mm; top:{{ $mm(293) }}mm; width:{{ $mm(1077) }}mm; height:{{ $mm(314) }}mm; border:0.25mm solid #808080;"></div>
<div class="lf-abs" style="left:{{ $mm(717) }}mm; top:{{ $mm(293) }}mm; width:{{ $mm(447) }}mm; height:{{ $mm(314) }}mm; border-left:0.25mm solid #808080;"></div>
<div class="lf-abs" style="left:{{ $mm(717) }}mm; top:{{ $mm(324) }}mm; width:{{ $mm(447) }}mm; border-top:0.25mm solid #808080;"></div>
<div class="lf-abs" style="left:{{ $mm(717) }}mm; top:{{ $mm(298) }}mm; width:{{ $mm(447) }}mm; text-align:center; font-size:7.6pt;">Contrôle de l'Entité</div>
<div class="lf-abs lf-cal" style="left:{{ $mm(717) }}mm; top:{{ $mm(334) }}mm; width:{{ $mm(447) }}mm; text-align:center; font-size:7pt;">Veuillez sélectionner le type de contrôle dans la liste :</div>
<div class="lf-abs lf-cal" style="left:{{ $mm(743) }}mm; top:{{ $mm(367) }}mm; width:{{ $mm(398) }}mm; height:{{ $mm(30) }}mm; border:0.3mm solid #000; text-align:center; font-size:9pt; line-height:{{ $mm(28) }}mm">{{ $ed('ident.type_controle', $ctrl, '', ['type' => 'choix:' . implode('|', \App\Services\Liasse\IdentificationEntreprise::CONTROLES)]) }}</div>
@foreach([['ZX', 340, 'Forme juridique (<sup>1</sup>) :', $ed('ident.forme_juridique', $id['forme_juridique']), 637], ['ZY', 380, 'Régime fiscal (<sup>1</sup>) :', $ed('ident.regime_fiscal', $id['regime_fiscal']), 611], ['ZZ1', 422, 'Pays du siège social (<sup>1</sup>) :', $ed('ident.pays_siege', $id['pays_siege']), 637],
          ['ZZ2', 464, 'Nombre d\'établissements dans le pays :', $ed('ident.nb_etab_pays', $id['nb_etab_pays'] ?? '', '1', ['type' => 'nombre']), 637], ['ZZ3', 506, 'Nombre d\'établissements hors du pays pour<br>lesquels une comptabilité distincte est tenue :', $ed('ident.nb_etab_hors', $id['nb_etab_hors'] ?? '', '0', ['type' => 'nombre']), 637],
          ['ZZ4', 571, 'Première année d\'exercice dans le pays :', $ed('ident.premiere_annee', $id['premiere_annee'] ?? '', '', ['type' => 'nombre']), 690]] as [$c, $y, $l, $v, $x2])
    {!! $code($c, $y) !!}
    {!! $txt($l, 149, $y + 2, str_contains($l, '<br>') ? 'line-height:' . $mm(23) . 'mm' : '') !!}
    {!! $box($v, 585, $x2, $y, in_array($c, ['ZX', 'ZZ1'], true) ? 'left' : 'right') !!}
@endforeach
<div class="lf-abs" style="left:{{ $mm(87) }}mm; width:{{ $mm(1077) }}mm; top:{{ $mm(619) }}mm; text-align:center; font-weight:bold; font-size:8.4pt;">ACTIVITE DE L'ENTITE (2)</div>
<table class="lf-t lf-abs" style="left:{{ $mm(87) }}mm; top:{{ $mm(652) }}mm; width:{{ $mm(1077) }}mm; font-size:7.6pt;">
    <colgroup><col style="width:{{ $mm(485) }}mm"><col style="width:{{ $mm(210) }}mm"><col style="width:{{ $mm(254) }}mm"><col style="width:{{ $mm(128) }}mm"></colgroup>
    <tr style="height:{{ $mm(83) }}mm"><td class="c" style="font-size:7.4pt">Désignation de l'activité (3) (4)</td><td class="c" style="font-size:7.4pt">Code nomenclature<br>d'activité (5)</td><td></td><td class="c" style="font-size:7.4pt">% activité<br>dans le CA<br>HT ou la VA</td></tr>
    @foreach($lignes as $i => $a)
        <tr style="height:{{ $mm(53.2) }}mm"><td>{{ $ed('saisie.activites.' . $i . '.designation', $a['designation'] ?? '') }}</td><td class="b">{{ $ed('saisie.activites.' . $i . '.code', $a['code'] ?? '') }}</td><td class="c b">{{ $ed('saisie.activites.' . $i . '.montant', $a['montant'] ?? '', '', ['type' => 'montant', 'affiche' => isset($a['montant']) && $a['montant'] !== '' ? $n0(str_replace([' ', ','], ['', '.'], $a['montant'])) : '']) }}</td><td class="c b">{{ $pc(str_replace([' ', ','], ['', '.'], (string) ($a['montant'] ?? 0))) }}</td></tr>
    @endforeach
    <tr style="height:{{ $mm(53.2) }}mm"><td>Divers</td><td style="background:#d9d9d9"></td><td></td><td class="c b">0,00%</td></tr>
    <tr style="height:{{ $mm(55) }}mm"><td style="border-bottom:0; border-left:0.2mm solid #808080"></td><td style="text-align:right; font-weight:bold; font-size:8.4pt; padding-right:2.4mm">TOTAL</td><td class="c b">{{ $n0($tot) }}</td><td class="c b">{{ $tot ? '100,00%' : '0,00%' }}</td></tr>
</table>
@foreach([[1442, 1, 'Note 36 (TABLE DES CODES)'], [1470, 2, 'Pour la 3e colonne, choisir CA HT ou VA dans l\'en-tête du tableau - En Côte d\'Ivoire, pour les besoins de l\'INS, on préfèrera le chiffre d\'affaires.'],
          [1498, 3, 'Lister de manière précise les activités dans l\'ordre décroissant du C.A.HT ou de la valeur ajoutée (V.A).'], [1525, 4, 'Indiquer dans la note annexe n°21 "Chiffre d\'affaires et autres produits", la liste détaillée des activités classées dans la rubrique "Divers"'],
          [1553, 5, 'Note 36 Suite (Nomenclature)']] as [$y, $n, $t])
    <div class="lf-abs" style="left:{{ $mm(89) }}mm; top:{{ $mm($y - 10) }}mm; font-size:7.2pt; white-space:nowrap;">(<sup>{{ $n }}</sup>) {{ $t }}</div>
@endforeach
