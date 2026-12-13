@php
    $b = $note['blocs'];
    $num = fn ($x) => (float) str_replace([' ', "\u{00a0}", ','], ['', '', '.'], (string) $x);
    $titres = ['reintegrer' => '2 : A REINTEGRER (1)', 'deduire' => '3 : A  DEDUIRE (1)', 'deficits' => '5 : DEFICITS  ANTERIEURS A L\'EXERCICE (1)', 'differes' => '6 : AMORTISSEMENTS REGULIEREMENT DIFFERES (1)', 'a_differer' => '7 : AMORTISSEMENTS DE L\'EXERCICE A DIFFERER (1)'];
    $wc = [80, 20]; $tw = 100;
    $ligne = fn ($lib, $v, $cls = 'b') => '<tr class="' . $cls . '" style="height:' . $rh . 'mm"><td>' . e($lib) . '</td><td class="m">' . $v . '</td></tr>';
@endphp
<table class="lf-t" style="font-size:{{ $gfs * 0.92 }}pt">
    <colgroup><col style="width:{{ $gw * .8 }}mm"><col style="width:{{ $gw * .2 }}mm"></colgroup>
    <thead><tr><th>Libellés</th><th>Montant</th></tr></thead>
    {!! $ligne('1 : RESULTAT NET COMPTABLE DE L\'EXERCICE', $n0($note['rn'])) !!}
    @foreach($titres as $k => $t)
        @if($k === 'deficits') {!! $ligne('4 : RESULTAT IMPOSABLE AVANT DEDUCTION DES DEFICITS ( 4 = 1+2-3)', $n0($note['avant'])) !!} @endif
        {!! $ligne($t, $n0($b[$k]['total'])) !!}
        @foreach($b[$k]['lignes'] as $l)
            <tr style="height:{{ $rh }}mm"><td style="padding-left:4mm">{{ trim($l['lib'] ?? '') !== '' ? $l['lib'] : '……………..' }}</td><td class="m s">{{ ($l['montant'] ?? '') !== '' ? $n0($num($l['montant'])) : '' }}</td></tr>
        @endforeach
    @endforeach
    {!! $ligne('8 : RESULTAT FISCAL DE L\'EXERCICE (8= 4-5-6+7)', $n0($note['fiscal'])) !!}
    {!! $ligne('IMPOT MINIMUM FORFATAIRE', $note['imf'] !== null && $note['imf'] !== '' ? $n0($num($note['imf'])) : '') !!}
    {!! $ligne('9: IMPOTS SUR LE RESULTAT AU TAUX DE :', number_format($note['taux'], 2, ',', ' ') . '%') !!}
</table>
<div class="lf-pied">(1) A détailler<br>(2) insérer ici la déclaration de l'impôt sur le résultat</div>
