{{-- Fiche R4 : récapitulatif des notes, A ou N/A coché automatiquement (note imprimée = A). --}}
@php
    $smt = $d['regime'] === 'smt';
    $k = 3.15;
    $mm = fn ($px) => round($px / $k, 2);
    $x0 = $smt ? 23 : 103; $x1 = $smt ? 619 : 548;
    $w = $x1 - $x0;
    $rows = $d['r4'];
    $top = $smt ? 155 : 111;
    $rh = $smt ? 24.6 : 13.2;
    $fs = $smt ? 7.2 : 5.7;
    $case = fn ($on) => '<span style="font-family:\'DejaVu Sans\',sans-serif;font-size:' . ($fs * 1.25) . 'pt;line-height:1">' . ($on ? '☑' : '☐') . '</span>';
@endphp
@include('reporting.liasse.pages._corps', ['titre' => 'FICHE R4 : FICHE RECAPITULATIVE DES NOTES ANNEXES PRESENTEES <sup style="font-size:60%">(1)</sup>'])
<table class="lf-t lf-abs lf-cal" style="left:{{ $mm($x0) }}mm; top:{{ $mm($top) }}mm; width:{{ $mm($w) }}mm; font-size:{{ $fs }}pt;">
    <colgroup><col style="width:{{ $mm($w * .117) }}mm"><col style="width:{{ $mm($w * .76) }}mm"><col style="width:{{ $mm($w * .0615) }}mm"><col style="width:{{ $mm($w * .0615) }}mm"></colgroup>
    <thead><tr style="height:{{ $mm($rh * 0.95) }}mm"><th>NOTES</th><th>INTITULES</th><th>A</th><th>N/A</th></tr></thead>
    @foreach($rows as [$n, $lib, $a])
        <tr style="height:{{ $mm($rh) }}mm"><td class="b" style="font-weight:bold">{{ $n === 'DGI' ? 'NOTES DGI & INS' : 'NOTE ' . $n }}</td><td style="font-weight:bold">{{ $lib }}</td>
            @php $clic = empty($pdf) && in_array((string) $n, $d['choixNotes'], true); @endphp
            <td class="c {{ $clic ? 'lf-case' : '' }}" @if($clic) data-champ="choix.note.{{ $n }}" data-valeur="A" title="Imprimer la note {{ $n }}" @endif>{!! $case($a) !!}</td><td class="c {{ $clic ? 'lf-case' : '' }}" @if($clic) data-champ="choix.note.{{ $n }}" data-valeur="NA" title="Ne pas imprimer la note {{ $n }}" @endif>{!! $case(!$a) !!}</td></tr>
    @endforeach
</table>
<div class="lf-abs lf-pied" style="left:{{ $mm($x0) }}mm; width:{{ $mm($w) }}mm; top:{{ $mm($top + $rh * (count($rows) + 1) + 3) }}mm; font-size:{{ $smt ? 6.4 : 4.5 }}pt;">
    (1) les Notes non documentées ne doivent pas être jointes aux états financiers. Leur contenu peut être amélioré par les entités Par ailleurs, dans une note, les lignes non chiffrées doivent être supprimées. Par exemple, dans la note 24 Services Extérieurs, lorsque la ligne sous-traitance générale n'est pas chiffrée, elle ne doit pas figurer dans les notes.<br><br>
    (2) A : Applicable &nbsp;&nbsp; A/N : Non applicable.<br>Par exemple pour une entité qui n'a pas de stocks et en-cours, elle doit cocher à l'intersection ('ligne NOTE 6' &amp; 'colonne N/A')
</div>
