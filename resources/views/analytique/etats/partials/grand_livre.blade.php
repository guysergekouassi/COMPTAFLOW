{{-- Grand livre analytique : mouvements ventilés, compte par compte, avec solde progressif. --}}
<table class="ra-t">
    <thead>
        <tr>
            <th class="ra-g">Date</th><th class="ra-g">Jnl</th><th class="ra-g">Pièce</th><th class="ra-g">Libellé</th>
            @if($consolide)<th class="ra-g">Section</th>@endif
            <th>Débit</th><th>Crédit</th><th>Solde</th>
        </tr>
    </thead>
    <tbody>
    @php $nc = $consolide ? 8 : 7; @endphp
    @forelse($r['comptes'] as $c)
        <tr class="ra-groupe"><td colspan="{{ $nc }}">{{ $c['numero'] }} – {{ $c['intitule'] }}</td></tr>
        @foreach($c['mouvements'] as $m)
            <tr>
                <td class="ra-g">{{ \Carbon\Carbon::parse($m['date'])->format('d/m/Y') }}</td>
                <td class="ra-g">{{ $m['journal'] }}</td>
                <td class="ra-g">{{ $m['piece'] }}</td>
                <td class="ra-g">{{ \Illuminate\Support\Str::limit($m['libelle'], 44) }}</td>
                @if($consolide)<td class="ra-g">{{ $m['section'] }}</td>@endif
                <td>{{ $nf($m['debit']) }}</td><td>{{ $nf($m['credit']) }}</td>
                <td class="{{ round($m['solde']) < 0 ? 'ra-neg' : '' }}">{{ $nf($m['solde']) }}</td>
            </tr>
        @endforeach
        <tr class="ra-solde">
            <td class="ra-g" colspan="{{ $nc - 3 }}">Total {{ $c['numero'] }}</td>
            <td>{{ $nf($c['debit']) }}</td><td>{{ $nf($c['credit']) }}</td>
            <td>{{ $nf($c['debit'] - $c['credit']) }}</td>
        </tr>
    @empty
        <tr><td colspan="{{ $nc }}" class="ra-g ra-nv" style="text-align:center; padding:24px;">Aucune ventilation sur la période.</td></tr>
    @endforelse
        <tr class="ra-fin">
            <td class="ra-g" colspan="{{ $nc - 3 }}">Total général ventilé</td>
            <td>{{ $nf($r['total']['debit']) }}</td><td>{{ $nf($r['total']['credit']) }}</td>
            <td>{{ $nf($r['total']['debit'] - $r['total']['credit']) }}</td>
        </tr>
    </tbody>
</table>
@if($r['tronque'])
    <p class="ra-legende">Affichage limité aux {{ number_format($r['max'], 0, ',', ' ') }} premières lignes : réduisez la période ou choisissez une section.</p>
@endif
