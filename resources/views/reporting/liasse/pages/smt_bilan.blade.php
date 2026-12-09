@php
    $S = $d['smt']; $S1 = $d['smtN1'];
    $ra = array_keys($S['actif']); $rp = array_keys($S['passif']);
    $n = max(count($ra), count($rp));
@endphp
<div class="lf-titre">BILAN</div>
<table class="lf-t">
    <thead><tr><th>REF</th><th>ACTIF</th><th>NOTE</th><th>NET N</th><th>NET N-1</th><th>REF</th><th>PASSIF</th><th>NOTE</th><th>NET N</th><th>NET N-1</th></tr></thead>
    @for($i = 0; $i < $n; $i++)
        @php $ka = $ra[$i] ?? null; $kp = $rp[$i] ?? null; @endphp
        <tr>
            @if($ka)
                @php [$lib, $note, $val] = $S['actif'][$ka]; $g = $ka === 'GZ' ? 'background:#bfbfbf;font-weight:bold;' : ''; @endphp
                <td class="ref" style="{{ $g }}">{{ $ka }}</td><td style="{{ $g }}">{{ $lib }}</td><td class="note" style="{{ $g }}">{{ $note }}</td><td class="m" style="{{ $g }}">{{ $nf($val) }}</td><td class="m" style="{{ $g }}">{{ $S1 ? $nf($S1['actif'][$ka][2]) : '' }}</td>
            @else <td colspan="5"></td> @endif
            @if($kp)
                @php [$lib, $note, $val] = $S['passif'][$kp]; $g = $kp === 'HZ' ? 'background:#bfbfbf;font-weight:bold;' : ''; @endphp
                <td class="ref" style="{{ $g }}">{{ $kp }}</td><td style="{{ $g }}">{{ $lib }}</td><td class="note" style="{{ $g }}">{{ $note }}</td><td class="m" style="{{ $g }}">{{ $nf($val) }}</td><td class="m" style="{{ $g }}">{{ $S1 ? $nf($S1['passif'][$kp][2]) : '' }}</td>
            @else <td colspan="5"></td> @endif
        </tr>
    @endfor
</table>
