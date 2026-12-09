<div class="lf-titre">FICHE R4 : FICHE RÉCAPITULATIVE DES NOTES ANNEXES</div>
<table class="lf-t">
    <thead><tr><th style="width:50px">NOTES</th><th>INTITULÉS</th><th style="width:50px">A</th><th style="width:50px">N/A</th></tr></thead>
    @foreach($d['r4'] as [$note, $lib, $applicable])
        <tr>
            <td class="ref">NOTE {{ $note }}</td>
            <td>{{ $lib }}</td>
            <td style="text-align:center"><span class="lf-coche">{{ $applicable ? 'X' : '' }}</span></td>
            <td style="text-align:center"><span class="lf-coche">{{ $applicable ? '' : 'X' }}</span></td>
        </tr>
    @endforeach
    <tr><td class="ref">DGI-INS</td><td>Notes DGI et INS (états supplémentaires)</td><td style="text-align:center"><span class="lf-coche">X</span></td><td style="text-align:center"><span class="lf-coche"></span></td></tr>
</table>
<p class="lf-pied">A : applicable — N/A : non applicable. Une note est cochée A lorsqu'elle porte des montants dans la comptabilité de l'exercice.</p>
