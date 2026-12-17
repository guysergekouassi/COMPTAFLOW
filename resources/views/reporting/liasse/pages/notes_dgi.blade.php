{{-- Fiche récapitulative des états supplémentaires DGI & INS (A / N/A cochés automatiquement). --}}
@php
    $k = 3.15;
    $mm = fn ($px) => round($px / $k, 2);
    $x0 = 43; $x1 = 619; $w = $x1 - $x0;
    $rows = $d['dgi'];
    $case = fn ($on) => '<span style="font-family:\'DejaVu Sans\',sans-serif;font-size:9pt;line-height:1">' . ($on ? '☑' : '☐') . '</span>';
    $vides = 8;
@endphp
@include('reporting.liasse.pages._corps', ['titre' => 'FICHE RECAPITULATIVE DES ETATS SUPPLEMENTAIRES&nbsp; DGI &amp; INS&nbsp; PRESENTES (1)'])
<table class="lf-t lf-abs lf-cal" style="left:{{ $mm($x0) }}mm; top:{{ $mm(144) }}mm; width:{{ $mm($w) }}mm; font-size:7.1pt;">
    <colgroup><col style="width:{{ $mm(76) }}mm"><col style="width:{{ $mm(425) }}mm"><col style="width:{{ $mm(38) }}mm"><col style="width:{{ $mm(37) }}mm"></colgroup>
    <thead><tr style="height:{{ $mm(19) }}mm"><th style="font-family:Helvetica,Arial,sans-serif; font-size:7.4pt">NOTES</th><th style="font-family:Helvetica,Arial,sans-serif; font-size:7.4pt">INTITULES</th><th style="font-family:Helvetica,Arial,sans-serif; font-size:7.4pt">A</th><th style="font-family:Helvetica,Arial,sans-serif; font-size:7.4pt">N/A</th></tr></thead>
    @foreach($rows as [$n, $lib, $a])
        <tr style="height:{{ $mm(19.7) }}mm"><td style="font-weight:bold">{{ $n }}</td><td style="font-weight:bold; white-space:nowrap">{{ $lib }}</td>@php $clic = empty($pdf) && in_array((string) $n, $d['choixDgi'], true); @endphp<td class="c s {{ $clic ? 'lf-case' : '' }}" @if($clic) data-champ="choix.dgi.{{ $n }}" data-valeur="A" title="Joindre cet état" @endif>{!! $case($a) !!}</td><td class="c s {{ $clic ? 'lf-case' : '' }}" @if($clic) data-champ="choix.dgi.{{ $n }}" data-valeur="NA" title="Ne pas joindre cet état" @endif>{!! $case(!$a) !!}</td></tr>
    @endforeach
    @for($i = 0; $i < $vides; $i++)
        <tr style="height:{{ $mm(13.4) }}mm"><td></td><td></td><td class="s"></td><td class="s"></td></tr>
    @endfor
</table>
<div class="lf-abs lf-cal" style="left:{{ $mm($x0) }}mm; top:{{ $mm(607) }}mm; font-size:6.6pt; line-height:1.35;">
    (1) les Notes non documentées ne doivent pas être jointes aux états financiers. Leur contenu peut être amélioré par les entités<br>
    A : Applicable &nbsp;&nbsp;&nbsp;&nbsp; N/A : Non applicable.<br>
    Par exemple pour une entité qui n'a pas d'activité agricole, elle doit cocher à l'intersection (ligne "BA" &amp; colonne "N/A")<br>
    (2): Le contribuable peut insérer autant de déclarations fiscales supplémentaires qu'il le souhaite.
</div>
