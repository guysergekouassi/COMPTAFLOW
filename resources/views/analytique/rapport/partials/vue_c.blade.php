{{--
    Vue C : tableau de bord d'un axe — une carte par section, classement par
    résultat, synthèse des soldes.
    $axe, $couleurs, $nf, $parLigne (cartes par ligne)
--}}
@php
    $parLigne = $parLigne ?? 4;
    $v = $axe['valeurs'];
    $structure = [
        ['Achats', '#2563eb', 'ra-coul-1', fn ($id) => -min(0, $v['achats'][$id] ?? 0)],
        ['Personnel', '#0d9488', 'ra-coul-2', fn ($id) => -min(0, $v['personnel'][$id] ?? 0)],
        ['Services ext.', '#d97706', 'ra-coul-3', fn ($id) => -min(0, ($v['services'][$id] ?? 0) + ($v['transports'][$id] ?? 0))],
        ['Autres', '#9333ea', 'ra-coul', null],
    ];
    $cartes = $axe['sections'];
    $rn = $axe['soldes']['rn'];
    $classement = collect($cartes)->map(fn ($s) => ['s' => $s, 'v' => $rn[$s['id']] ?? 0])->sortByDesc('v')->values();
    $maxRang = max(1, $classement->max(fn ($c) => abs($c['v'])) ?? 1);
@endphp

<table class="ra-cartes">
    @foreach(array_chunk($cartes, $parLigne) as $rang)
    <tr>
        @foreach($rang as $s)
            @php
                $id = $s['id']; $r = $rn[$id] ?? 0; $ca = $v['ca'][$id] ?? 0; $ch = $axe['charges'][$id] ?? 0;
                $parts = [];
                $reste = $ch;
                foreach ($structure as [$lib, $col, $mono, $f]) {
                    $m = $f ? max(0, $f($id)) : max(0, $reste);
                    if ($f) { $reste -= $m; }
                    $parts[] = [$lib, $col, $mono, $m];
                }
            @endphp
            <td class="ra-carte" style="width: {{ round(100 / $parLigne) }}%; border-top-color: {{ $couleurs[$id] ?? '#94a3b8' }};">
                <h4>{{ $s['libelle'] }}<small>{{ $s['code'] }}</small></h4>
                <div class="ra-gros {{ $r < 0 ? 'ra-neg' : 'ra-pos' }}">{{ $nf($r) }}</div>
                @if(abs($ca) >= 1)
                    <span class="ra-pill {{ $r < 0 ? 'ra-pill-n' : 'ra-pill-p' }}">Marge {{ number_format($r / $ca * 100, 1, ',', ' ') }} %</span>
                @endif
                <table class="ra-ligne">
                    <tr><td>Chiffre d'affaires</td><td class="ra-v">{{ $nf($ca) }}</td></tr>
                    <tr><td>Charges</td><td class="ra-v">{{ $nf($ch) }}</td></tr>
                </table>
                @if($ch >= 1)
                    <table class="ra-pile"><tr>
                        @foreach($parts as [$lib, $col, $mono, $m])
                            @if($m >= 1)<td class="{{ $mono }}" style="width: {{ round($m / $ch * 100, 1) }}%; background: {{ $col }};" title="{{ $lib }}"></td>@endif
                        @endforeach
                    </tr></table>
                    <div class="ra-cle">
                        @foreach($parts as [$lib, $col, $mono, $m])
                            @if($m >= 1)<span><span class="ra-puce {{ $mono }}" style="background: {{ $col }}; width: 8px; height: 8px;"></span>{{ $lib }}</span>@endif
                        @endforeach
                    </div>
                @endif
            </td>
        @endforeach
        @for($i = count($rang); $i < $parLigne; $i++)<td style="width: {{ round(100 / $parLigne) }}%;"></td>@endfor
    </tr>
    @endforeach
</table>

<table style="width: 100%; margin-top: 18px; border-collapse: separate; border-spacing: 0;">
<tr>
<td style="width: 46%; vertical-align: top; padding-right: 9px;">
    <div class="ra-bloc">
        <div class="ra-bloc-t"><h3>Classement par résultat</h3><p>Résultat net · {{ $axe['libelle'] }}</p></div>
        <table class="ra-rang">
            @foreach($classement as $c)
                <tr>
                    <td style="width: 32%; white-space: nowrap;"><span class="ra-puce ra-coul" style="background: {{ $couleurs[$c['s']['id']] ?? '#94a3b8' }};"></span>{{ $c['s']['libelle'] }}</td>
                    <td><div class="ra-piste"><div class="{{ $c['v'] < 0 ? 'ra-b-n' : 'ra-b-p' }}" style="float:none; border-radius: 0 4px 4px 0; width: {{ round(abs($c['v']) / $maxRang * 100, 1) }}%;"></div></div></td>
                    <td style="width: 24%; text-align: right; font-weight: 700;" class="{{ $c['v'] < 0 ? 'ra-neg' : '' }}">{{ $nf($c['v']) }}</td>
                </tr>
            @endforeach
        </table>
    </div>
</td>
<td style="width: 54%; vertical-align: top; padding-left: 9px;">
    <div class="ra-bloc">
        <div class="ra-bloc-t"><h3>Synthèse des soldes</h3><p>{{ $axe['libelle'] }}</p></div>
        <table class="ra-t">
            <tr>
                <th class="ra-g">Indicateur</th>
                @foreach($axe['sections'] as $s)<th>{{ $s['code'] }}</th>@endforeach
                <th class="ra-tot">Total</th>
            </tr>
            @foreach([['Chiffre d\'affaires', $v['ca']], ['Valeur ajoutée', $axe['soldes']['va']], ['EBE', $axe['soldes']['ebe']], ['Résultat d\'exploitation', $axe['soldes']['rex']], ['Résultat net', $rn]] as $i => [$lib, $vals])
                <tr class="{{ $i === 4 ? 'ra-fin' : '' }}">
                    <td class="ra-g">{{ $lib }}</td>
                    @foreach($axe['sections'] as $s)
                        <td class="{{ ($vals[$s['id']] ?? 0) < 0 ? 'ra-neg' : '' }}">{{ $nf($vals[$s['id']] ?? 0) }}</td>
                    @endforeach
                    <td class="ra-tot {{ $vals['total'] < 0 ? 'ra-neg' : '' }}">{{ $nf($vals['total']) }}</td>
                </tr>
            @endforeach
        </table>
    </div>
</td>
</tr>
</table>
