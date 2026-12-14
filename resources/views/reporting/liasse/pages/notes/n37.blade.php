@php
    $b = $note['blocs'];
    $num = fn ($x) => (float) str_replace([' ', "\u{00a0}", ','], ['', '', '.'], (string) $x);
    $titres = ['reintegrer' => '2 : A REINTEGRER (1)', 'deduire' => '3 : A  DEDUIRE (1)', 'deficits' => '5 : DEFICITS  ANTERIEURS A L\'EXERCICE (1)', 'differes' => '6 : AMORTISSEMENTS REGULIEREMENT DIFFERES (1)', 'a_differer' => '7 : AMORTISSEMENTS DE L\'EXERCICE A DIFFERER (1)'];
    $gris = 'background:#d9d9d9;';
    $ligne = fn ($lib, $v, $h = 1) => '<tr style="height:' . round($rh * $h, 2) . 'mm"><td style="' . $gris . 'padding-left:3mm">' . $lib . '</td><td class="m" style="' . $gris . 'font-weight:bold">' . $v . '</td></tr>';
    $vide = fn ($h = 1.7) => '<tr style="height:' . round($rh * $h, 2) . 'mm"><td></td><td></td></tr>';
    $sup = fn ($t) => str_replace('(1)', '(<sup>1</sup>)', e($t));
    $imf = $note['imf'] !== null && $note['imf'] !== '' ? $n0($num($note['imf'])) : '';
@endphp
<table class="lf-t" style="font-size:{{ $gfs * 0.92 }}pt">
    <colgroup><col style="width:{{ round($gw * .828, 2) }}mm"><col style="width:{{ round($gw * .172, 2) }}mm"></colgroup>
    <thead><tr style="height:{{ round($rh * 1.1, 2) }}mm"><th>Libellés</th><th>Montant</th></tr></thead>
    {!! $ligne('1 : RESULTAT NET COMPTABLE DE L\'EXERCICE', $n0($note['rn'])) !!}
    {!! $vide() !!}
    @foreach($titres as $k => $t)
        @if($k === 'deficits')
            {!! $ligne('4 : RESULTAT IMPOSABLE AVANT DEDUCTION DES DEFICITS ( 4 = 1+2-3)', $n0($note['avant'])) !!}
            {!! $vide() !!}
        @endif
        {!! $ligne($sup($t), $n0($b[$k]['total'])) !!}
        @foreach($b[$k]['lignes'] as $i => $l)
            <tr style="height:{{ $k === 'a_differer' ? round($rh * 1.7, 2) : $rh }}mm"><td style="padding-left:7mm">{{ $ed("saisie.n37_$k.$i.lib", $l['lib'] ?? '', '……………..') }}</td><td class="m s">{{ $ed("saisie.n37_$k.$i.montant", $l['montant'] ?? '', '', ['type' => 'montant', 'affiche' => ($l['montant'] ?? '') !== '' ? $n0($num($l['montant'])) : '']) }}</td></tr>
        @endforeach
    @endforeach
    {!! $ligne('8 : RESULTAT FISCAL DE L\'EXERCICE (8= 4-5-6+7)', $n0($note['fiscal']), 1.7) !!}
    <tr style="height:{{ $rh }}mm"><td style="padding-left:3mm">{{ $imf !== '' ? 'IMPOT MINIMUM FORFAITAIRE' : '' }}</td><td class="m">{{ $ed('saisie.n37_imf', $note['imf'] ?? '', '', ['type' => 'montant', 'affiche' => $imf]) }}</td></tr>
    <tr style="height:{{ $rh }}mm"><td style="{{ $gris }}padding:0 0 0 3mm"><table style="border-collapse:collapse; width:100%"><tr><td style="border:0; width:36%">9: IMPOTS SUR LE RESULTAT AU TAUX DE :</td><td style="border:0.2mm solid #808080; width:7%; text-align:center; font-weight:bold; background:#fff">{{ $ed('saisie.n37_taux', $d['saisies']['n37_taux'] ?? '', '', ['type' => 'nombre', 'affiche' => number_format($note['taux'], 2, ',', ' ')]) }}%</td><td style="border:0"></td></tr></table></td><td style="{{ $gris }}"></td></tr>
    {!! $vide(1) !!}
</table>
<div class="lf-pied">(1) A détailler<br>(2) insérer ici la déclaration de l'impôt sur le résultat</div>
