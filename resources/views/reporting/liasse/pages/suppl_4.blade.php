{{-- État supplémentaire n°4 : tableau des amortissements et inventaire des immobilisations (module Immobilisations). --}}
@php
    $k = 3.15;
    $mm = fn ($px) => round($px / $k, 2);
    $n0 = fn ($v) => (round($v) < 0 ? '-' : '') . number_format(abs(round($v)), 0, ',', ' ');
    $x = [30, 80, 200, 225, 260, 305, 350, 395, 445, 495, 540, 585, 630];
    $rows = [];
    $compte = null;
    foreach ($d['immobilisations'] as $i) {
        if ($i['compte'] !== $compte) {
            $compte = $i['compte'];
            $libC = $compte ? (string) \Illuminate\Support\Facades\DB::table('plan_comptables')->where('company_id', $d['entreprise']->id)->where('numero_de_compte', $compte)->value('intitule') : '';
            $rows[] = ['g' => true, 'compte' => $compte, 'lib' => mb_strtoupper($libC), 'taux' => $i['taux']];
        }
        $rows[] = $i;
    }
    $nb = 106;
    $rows = array_pad(array_slice($rows, 0, $nb), $nb, null);
    $tot = ['valeur' => 0, 'anterieurs' => 0, 'dotation' => 0, 'cumul' => 0, 'vnc' => 0];
    foreach ($d['immobilisations'] as $i) { foreach ($tot as $c => $v) { $tot[$c] += $i[$c]; } }
    $rh = round((853 - 128) / ($nb + 1) / $k, 3);
@endphp
@include('reporting.liasse.pages._corps', ['titre' => 'TABLEAU DES AMORTISSEMENTS ET INVENTAIRE DES IMMOBILISATIONS'])
<table class="lf-t lf-abs" style="left:{{ $mm(30) }}mm; top:{{ $mm(105) }}mm; width:{{ $mm(600) }}mm; font-size:3.7pt;">
    <colgroup>@for($c = 0; $c < 12; $c++)<col style="width:{{ $mm($x[$c + 1] - $x[$c]) }}mm">@endfor</colgroup>
    <tr style="height:{{ $mm(9) }}mm"><th class="h" rowspan="2">NUMERO DE<br>COMPTE</th><th class="h" rowspan="2">DESIGNATION DES IMMOBILISATIONS</th><th class="h" rowspan="2">TAUX<br>AMORT. %</th><th class="h" rowspan="2">DATE MISE<br>SERVICE<br>(jj/mm/aaaa)</th><th class="h" rowspan="2">VALEUR<br>D'ACQUISITION</th>
        <th class="h" colspan="3">AMORTISSEMENTS</th><th class="h" rowspan="2">VALEUR<br>RESIDUELLE</th><th class="h" rowspan="2">PRIX CESSION</th><th class="h" rowspan="2">PLUS-VALUE</th><th class="h" rowspan="2">MOINS-VALUES</th></tr>
    <tr style="height:{{ $mm(14) }}mm"><th class="h">ANTERIEURS</th><th class="h">DE L'EXERCICE</th><th class="h">TOTAL</th></tr>
    @foreach($rows as $r)
        <tr style="height:{{ $rh }}mm">
            @if($r && !empty($r['g']))
                <td class="m" style="font-size:5pt">{{ $r['compte'] }}</td><td style="font-size:3.6pt">{{ $r['lib'] }}</td><td class="m">{{ $r['taux'] ? number_format($r['taux'], 0) . '%' : '' }}</td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td>
            @elseif($r)
                <td></td><td style="font-family:'Times New Roman',Times,serif; font-style:italic">{{ mb_strtoupper($r['libelle']) }}</td><td></td><td class="c">{{ $r['service']?->format('d/m/Y') }}</td>
                <td class="m">{{ $n0($r['valeur']) }}</td><td class="m">{{ $n0($r['anterieurs']) }}</td><td class="m">{{ $r['dotation'] ? $n0($r['dotation']) : '' }}</td><td class="m b" style="font-weight:bold">{{ $n0($r['cumul']) }}</td><td class="m">{{ $n0($r['vnc']) }}</td><td></td><td></td><td></td>
            @else
                <td></td><td></td><td></td><td></td><td></td><td></td><td></td><td class="m b" style="font-weight:bold">0</td><td class="m">0</td><td></td><td></td><td></td>
            @endif
        </tr>
    @endforeach
    <tr style="height:{{ $rh }}mm; font-weight:bold"><td colspan="4" class="m">Mode :</td><td class="m">{{ $n0($tot['valeur']) }}</td><td class="m">{{ $n0($tot['anterieurs']) }}</td><td class="m">{{ $n0($tot['dotation']) }}</td><td class="m">{{ $n0($tot['cumul']) }}</td><td class="m">{{ $n0($tot['vnc']) }}</td><td class="m">0</td><td class="m">0</td><td class="m">0</td></tr>
</table>
