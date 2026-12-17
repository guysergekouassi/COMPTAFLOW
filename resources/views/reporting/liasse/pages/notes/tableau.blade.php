@php
    $cols = $note['cols'];
    $ech = in_array($cols, ['ech', 'echv'], true);
    $val = in_array($cols, ['varv', 'echv', 'stock'], true);
    $w = match ($cols) {
        'ech' => [35.6, 11, 11.3, 8.1, 11.3, 11.3, 11.4],
        'echv' => [30, 10, 10, 10, 7, 11, 11, 11],
        'varv', 'stock' => [52, 13, 13, 13, 9],
        default => [59.9, 14.4, 14.6, 11.1],
    };
    $lw = $gw;
@endphp
<table class="lf-t" style="font-size:inherit">
    <colgroup>@foreach($w as $c)<col style="width:{{ round($c / array_sum($w) * $lw, 2) }}mm">@endforeach</colgroup>
    <thead><tr style="height:{{ $rh * 1.8 }}mm">
        <th>Libellés</th><th>Année N</th><th>Année N-1</th>
        @if($val)<th>{!! $cols === 'stock' ? 'Variation de stock<br>en valeur' : 'Variation en<br>valeur' !!}</th>@endif
        <th>Variation<br>en %</th>
        @if($ech)
            <th>{{ $cols === 'ech' && in_array($p['note'], ['7', '8']) ? 'Créances' : 'Dettes' }}<br>à un an<br>au plus</th>
            <th>{{ $cols === 'ech' && in_array($p['note'], ['7', '8']) ? 'Créances' : 'Dettes' }}<br>à plus d'un an et<br>à deux ans<br>au plus</th>
            <th>{{ $cols === 'ech' && in_array($p['note'], ['7', '8']) ? 'Créances' : 'Dettes' }}<br>à plus de deux<br>ans</th>
        @endif
    </tr></thead>
    @foreach($note['lignes'] as $l)
        @php $tot = in_array($l['g'], ['t', 'g'], true); $chiffre = $l['n'] !== null; @endphp
        <tr class="{{ $l['g'] === 'g' ? 'g' : ($l['g'] === 't' ? 't' : ($l['g'] === 'b' ? 'b' : '')) }}" style="height:{{ $rh }}mm">
            <td class="{{ $tot ? '' : 'r' }}" style="{{ $tot ? 'padding-left:2.6mm' : '' }}">{!! nl2br(e($l['lib'])) !!}</td>
            <td class="m {{ $l['mode'] === 'S' ? 's' : '' }}">{{ $chiffre ? $n0($l['n']) : '' }}</td>
            <td class="m {{ $l['mode'] === 'S' ? 's' : '' }}">{{ $chiffre ? $n0($l['n1']) : '' }}</td>
            @if($val)<td class="m">{{ $chiffre ? $n0($l['var']) : '' }}</td>@endif
            <td class="m">{{ $chiffre ? $pc($l['pct']) : '' }}</td>
            @if($ech)
                @for($i = 0; $i < 3; $i++)
                    <td class="m {{ $l['hach'] ? 'hach' : ($tot ? '' : 's') }}">{{ $tot && !$l['hach'] ? '0' : '' }}</td>
                @endfor
            @endif
        </tr>
    @endforeach
</table>
