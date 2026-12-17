{{-- Balance analytique : comptes ventilés sur la section (ou par section en consolidé). --}}
<table class="ra-t">
    <thead>
        <tr>
            <th class="ra-g">Compte</th>
            <th class="ra-g">Intitulé</th>
            <th>Débit</th><th>Crédit</th><th>Solde débiteur</th><th>Solde créditeur</th>
        </tr>
    </thead>
    <tbody>
    @forelse($r['groupes'] as $g)
        @if($g['titre'])<tr class="ra-groupe"><td colspan="6">{{ $g['titre'] }}</td></tr>@endif
        @foreach($g['lignes'] as $l)
            <tr class="ra-rub">
                <td class="ra-g">{{ $l['numero'] }}</td>
                <td class="ra-g">{{ \Illuminate\Support\Str::limit($l['intitule'], 48) }}</td>
                <td>{{ $nf($l['debit']) }}</td><td>{{ $nf($l['credit']) }}</td>
                <td>{{ $nf($l['sd']) }}</td><td>{{ $nf($l['sc']) }}</td>
            </tr>
        @endforeach
        @if($g['titre'])
            <tr class="ra-solde">
                <td class="ra-g" colspan="2">Total {{ $g['titre'] }}</td>
                <td>{{ $nf($g['total']['debit']) }}</td><td>{{ $nf($g['total']['credit']) }}</td>
                <td>{{ $nf($g['total']['sd']) }}</td><td>{{ $nf($g['total']['sc']) }}</td>
            </tr>
        @endif
    @empty
        <tr><td colspan="6" class="ra-g ra-nv" style="text-align:center; padding:24px;">Aucune ventilation sur la période.</td></tr>
    @endforelse
        <tr class="ra-fin">
            <td class="ra-g" colspan="2">Total ventilé</td>
            <td>{{ $nf($r['total']['debit']) }}</td><td>{{ $nf($r['total']['credit']) }}</td>
            <td>{{ $nf($r['total']['sd']) }}</td><td>{{ $nf($r['total']['sc']) }}</td>
        </tr>
        <tr>
            <td class="ra-g ra-nv" colspan="2">Non ventilé sur l'axe (comptes de gestion, classes 6 à 8)</td>
            <td class="ra-nv">{{ $nf($r['non_ventile']['debit']) }}</td><td class="ra-nv">{{ $nf($r['non_ventile']['credit']) }}</td>
            <td class="ra-nv"></td><td class="ra-nv"></td>
        </tr>
    </tbody>
</table>
