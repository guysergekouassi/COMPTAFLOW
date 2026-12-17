@php
    // Somme limitée aux mois réellement affichés (filtre de période).
    $sumVisible = fn ($arr) => array_sum(array_intersect_key((array) ($arr ?? []), $visibleMonths));

    // Une rubrique restée à zéro sur toute la période demandée n'apprend rien
    // et allonge le document : on ne l'imprime pas.
    $aDesMontants = function ($arr) use ($visibleMonths) {
        foreach (array_intersect_key((array) ($arr ?? []), $visibleMonths) as $v) {
            if (round((float) $v, 2) != 0.0) return true;
        }
        return false;
    };
@endphp
    <table>
        <thead>
            <tr class="header-row">
                <th class="label-col">Rubrique</th>
                @foreach($visibleMonths as $month)
                    <th>{{ $month['name'] }}</th>
                @endforeach
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <!-- PRODUITS -->
            <tr class="section-header">
                <td colspan="{{ count($visibleMonths) + 2 }}" class="label-col text-success">PRODUITS / CHIFFRE D'AFFAIRES</td>
            </tr>
            
            @foreach($data['data']['produits'] as $key => $row)
                @if($key !== 'total' && $aDesMontants($row['data']))
                    <tr>
                        <td class="label-col">{{ $row['label'] }}</td>
                        @foreach($visibleMonths as $i => $m)
                            <td>{{ number_format($row['data'][$i], 2, ',', ' ') }}</td>
                        @endforeach
                        <td>{{ number_format($sumVisible($row['data']), 2, ',', ' ') }}</td>
                    </tr>
                    @if(isset($detailed) && $detailed && !empty($row['details']))
                        @foreach($row['details'] as $compte)
                        <tr class="detail-row">
                            <td class="label-col" style="padding-left: 20px;">{{ $compte['numero'] }} - {{ $compte['intitule'] }}</td>
                            @foreach($visibleMonths as $i => $m)
                                <td>{{ isset($compte['data'][$i]) ? number_format($compte['data'][$i], 2, ',', ' ') : '-' }}</td>
                            @endforeach
                            <td>{{ number_format($sumVisible($compte['data']), 2, ',', ' ') }}</td>
                        </tr>
                        @endforeach
                    @endif
                @endif
            @endforeach

            <tr class="total-row">
                <td class="label-col">TOTAL PRODUITS</td>
                @foreach($visibleMonths as $i => $m)
                    <td>{{ number_format($data['data']['produits']['total'][$i], 2, ',', ' ') }}</td>
                @endforeach
                <td>{{ number_format($sumVisible($data['data']['produits']['total']), 2, ',', ' ') }}</td>
            </tr>

            <!-- CHARGES -->
            <tr class="section-header">
                <td colspan="{{ count($visibleMonths) + 2 }}" class="label-col text-danger" style="border-top: 2px solid #000;">CHARGES / DÉPENSES</td>
            </tr>
            
            @foreach($data['data']['charges'] as $key => $row)
                @if($key !== 'total' && $aDesMontants($row['data']))
                    <tr>
                        <td class="label-col">{{ $row['label'] }}</td>
                        @foreach($visibleMonths as $i => $m)
                            <td>{{ number_format($row['data'][$i], 2, ',', ' ') }}</td>
                        @endforeach
                        <td>{{ number_format($sumVisible($row['data']), 2, ',', ' ') }}</td>
                    </tr>
                    @if(isset($detailed) && $detailed && !empty($row['details']))
                        @foreach($row['details'] as $compte)
                        <tr class="detail-row">
                            <td class="label-col" style="padding-left: 20px;">{{ $compte['numero'] }} - {{ $compte['intitule'] }}</td>
                            @foreach($visibleMonths as $i => $m)
                                <td>{{ isset($compte['data'][$i]) ? number_format($compte['data'][$i], 2, ',', ' ') : '-' }}</td>
                            @endforeach
                            <td>{{ number_format($sumVisible($compte['data']), 2, ',', ' ') }}</td>
                        </tr>
                        @endforeach
                    @endif
                @endif
            @endforeach

            <tr class="total-row">
                <td class="label-col">TOTAL CHARGES</td>
                @foreach($visibleMonths as $i => $m)
                    <td>{{ number_format($data['data']['charges']['total'][$i], 2, ',', ' ') }}</td>
                @endforeach
                <td>{{ number_format($sumVisible($data['data']['charges']['total']), 2, ',', ' ') }}</td>
            </tr>

            <!-- RÉSULTAT -->
            <tr class="main-total">
                <td class="label-col">RÉSULTAT D'EXPLOITATION</td>
                @foreach($visibleMonths as $i => $m)
                    <td>{{ number_format($data['data']['resultat'][$i], 2, ',', ' ') }}</td>
                @endforeach
                <td>{{ number_format($sumVisible($data['data']['resultat']), 2, ',', ' ') }}</td>
            </tr>

        </tbody>
    </table>
