@php
    $A = $d['bilan']['actif']; $A1 = $d['bilanN1']['actif'] ?? null;
    $P = $d['bilan']['passif']; $P1 = $d['bilanN1']['passif'] ?? null;
    $grises = \App\Services\Liasse\LiasseSyscohada::GRISES;
    $ra = array_values($A); $rp = array_values($P);
    $n = max(count($ra), count($rp));
@endphp
<div class="lf-titre">BILAN</div>
<table class="lf-t lf-t-compact">
    <thead><tr>
        <th>REF</th><th>ACTIF</th><th>NOTE</th><th>BRUT</th><th>AMORT. DÉPRÉC.</th><th>NET</th><th>NET N-1</th>
        <th>REF</th><th>PASSIF</th><th>NOTE</th><th>NET</th><th>NET N-1</th>
    </tr></thead>
    @for($i = 0; $i < $n; $i++)
        @php $a = $ra[$i] ?? null; $p = $rp[$i] ?? null; @endphp
        <tr>
            @if($a)
                @php $g = in_array($a['ref'], $grises, true) ? 'background:#d9d9d9;font-weight:bold;' : ''; @endphp
                <td class="ref" style="{{ $g }}">{{ $a['ref'] }}</td><td style="{{ $g }}">{{ $a['libelle'] }}</td><td class="note" style="{{ $g }}">{{ $a['note'] }}</td>
                <td class="m" style="{{ $g }}">{{ $nf($a['brut']) }}</td><td class="m" style="{{ $g }}">{{ $nf($a['amort']) }}</td><td class="m" style="{{ $g }}">{{ $nf($a['net']) }}</td><td class="m" style="{{ $g }}">{{ $A1 ? $nf($A1[$a['ref']]['net']) : '' }}</td>
            @else
                <td colspan="7"></td>
            @endif
            @if($p)
                @php $g = in_array($p['ref'], $grises, true) ? 'background:#d9d9d9;font-weight:bold;' : ''; @endphp
                <td class="ref" style="{{ $g }}">{{ $p['ref'] }}</td><td style="{{ $g }}">{{ $p['libelle'] }}</td><td class="note" style="{{ $g }}">{{ $p['note'] }}</td>
                <td class="m" style="{{ $g }}">{{ $nf($p['net']) }}</td><td class="m" style="{{ $g }}">{{ $P1 ? $nf($P1[$p['ref']]['net']) : '' }}</td>
            @else
                <td colspan="5"></td>
            @endif
        </tr>
    @endfor
</table>
