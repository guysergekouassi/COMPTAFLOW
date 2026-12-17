@php
    $s = $note['saisie'];
    $c6 = ['nm', 'nf', 'rm', 'rf', 'hm', 'hf'];
    $v = fn ($b, $q, $c) => (float) ($s[$b][$q][$c] ?? 0);
    $q4 = \App\Services\Liasse\NotesLiasse::QUALIFICATIONS;
    $codes = ['a' => 'YA', 'b' => 'YB', 'c' => 'YC', 'd' => 'YD'];
    $codesExt = ['a' => 'YH', 'b' => 'YI', 'c' => 'YJ', 'd' => 'YK'];
    $wc = array_merge([4, 18], array_fill(0, 7, 4.6), array_fill(0, 7, 6.4));
    $tw = array_sum($wc);
    $sum = fn ($b, $q) => array_sum(array_map(fn ($c) => $v($b, $q, $c), $c6));
@endphp
<table class="lf-t" style="font-size:{{ $gfs * 0.82 }}pt">
    <colgroup>@foreach($wc as $c)<col style="width:{{ round($c / $tw * $gw, 2) }}mm">@endforeach</colgroup>
    <thead>
        <tr><th colspan="2" rowspan="2">EFFECTIF ET MASSE SALARIALE</th><th colspan="7">EFFECTIFS</th><th colspan="7">MASSE SALARIALE</th></tr>
        <tr><th colspan="2">Nationaux</th><th colspan="2">Autres Etats de la Région (3)</th><th colspan="2">Hors Région (3)</th><th rowspan="2">TOTAL</th>
            <th colspan="2">Nationaux</th><th colspan="2">Autres Etats de la Région (3)</th><th colspan="2">Hors Région (3)</th><th rowspan="2">TOTAL</th></tr>
        <tr><th colspan="2">QUALIFICATIONS</th>@for($i = 0; $i < 3; $i++)<th>M</th><th>F</th>@endfor @for($i = 0; $i < 3; $i++)<th>M</th><th>F</th>@endfor</tr>
    </thead>
    @foreach($q4 as $q => [$lib])
        <tr style="height:{{ $rh * 1.4 }}mm"><td class="c b">{{ $codes[$q] }}</td><td>{{ $lib }}</td>
            @foreach($c6 as $c)<td class="m s">{{ $ed("saisie.effectifs.eff.$q.$c", $v('eff', $q, $c) ?: '', '', ['type' => 'nombre']) }}</td>@endforeach<td class="m">{{ $sum('eff', $q) }}</td>
            @foreach($c6 as $c)<td class="m s">{{ $ed("saisie.effectifs.mas.$q.$c", $v('mas', $q, $c) ?: '', '', ['type' => 'montant', 'affiche' => $v('mas', $q, $c) ? $n0($v('mas', $q, $c)) : '']) }}</td>@endforeach<td class="m">{{ $n0($sum('mas', $q)) }}</td></tr>
    @endforeach
    <tr class="t" style="height:{{ $rh }}mm"><td class="c">YE</td><td>TOTAL (1) (A)</td>
        @foreach($c6 as $c)<td class="m">{{ $note['totEff'][$c] }}</td>@endforeach<td class="m">{{ array_sum($note['totEff']) }}</td>
        @foreach($c6 as $c)<td class="m">{{ $n0($note['totMas'][$c]) }}</td>@endforeach<td class="m">{{ $n0(array_sum($note['totMas'])) }}</td></tr>
    <tr style="height:{{ $rh }}mm"><td class="c b">YF</td><td>Permanents</td><td colspan="6" class="s"></td><td class="m">{{ $ed('saisie.effectifs.permanents', $s['permanents'] ?? '', '0', ['type' => 'nombre']) }}</td><td colspan="7" class="vide"></td></tr>
    <tr style="height:{{ $rh }}mm"><td class="c b">YG</td><td>Saisonniers</td><td colspan="6" class="s"></td><td class="m">{{ $ed('saisie.effectifs.saisonniers', $s['saisonniers'] ?? '', '0', ['type' => 'nombre']) }}</td><td colspan="7" class="vide"></td></tr>
    <tr><th colspan="2">2. Personnel extérieur</th><th colspan="7">Facturation à l'entité</th><th colspan="5">Note n°/référence aux autres parties des états financiers</th><th colspan="2"></th></tr>
    @foreach($q4 as $q => [$lib])
        <tr style="height:{{ $rh * 1.4 }}mm"><td class="c b">{{ $codesExt[$q] }}</td><td>{{ $lib }}</td>
            @foreach($c6 as $c)<td class="m s">{{ $ed("saisie.effectifs.ext.$q.$c", $v('ext', $q, $c) ?: '', '', ['type' => 'nombre']) }}</td>@endforeach<td class="m">{{ $sum('ext', $q) }}</td>
            @if($loop->first)<td colspan="5" rowspan="4" style="vertical-align:top; font-size:{{ $gfs * 0.75 }}pt">B - Montants comptabilisés non rapportés dans l'état 301 (2)<br><br>C - Montants des avantages en nature et en espèces comptabilisés en comptes de charges de personnel<br><br>Total frais de personnel ligne RK ( A + B + C)</td>
                <td colspan="2" rowspan="4" class="m" style="vertical-align:bottom"><b>{{ $n0($note['rk']) }}</b></td>@endif</tr>
    @endforeach
    <tr class="t" style="height:{{ $rh }}mm"><td class="c">YL</td><td>TOTAL (2)</td>@foreach($c6 as $c)<td class="m">{{ $note['totExt'][$c] }}</td>@endforeach<td class="m">{{ array_sum($note['totExt']) }}</td><td colspan="7" class="vide"></td></tr>
    <tr class="g" style="height:{{ $rh }}mm"><td class="c">YO</td><td>TOTAL (1 + 2)</td>@foreach($c6 as $c)<td class="m">{{ $note['totEff'][$c] + $note['totExt'][$c] }}</td>@endforeach<td class="m">{{ array_sum($note['totEff']) + array_sum($note['totExt']) }}</td><td colspan="7" class="vide"></td></tr>
</table>
<div class="lf-pied" style="font-size:{{ $gfs * 0.75 }}pt">(1): Montants indiqués dans l'état 301 hors avantages en nature et en espèces &nbsp; (2): dont provisions pour congés payés<br>(3): "Région" indique la zone UEMOA pour les pays UEMOA, la zone CEMAC pour les pays CEMAC, autre zone pour les autres pays OHADA. &nbsp; M : Masculin F: Féminin</div>
