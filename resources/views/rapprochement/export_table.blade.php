@php
    $s = $etat['synthese'];
    $t = $etat['totaux'];
    $n = fn ($v) => round((float) $v, 2);
    $piece = fn ($e) => $e->reference_piece ?: ($e->n_saisie_user ?: $e->n_saisie);
@endphp
<table>
    <tr><td colspan="6"><b>Rapprochement bancaire — {{ $entreprise->company_name ?? '' }}</b></td></tr>
    <tr><td colspan="6">Banque : {{ $r->codeJournal->code_journal ?? '' }} — {{ $r->codeJournal->intitule ?? '' }} (compte {{ $etat['compte']->numero_de_compte ?? '' }})</td></tr>
    <tr><td colspan="6">Période du {{ $r->date_debut->format('d/m/Y') }} au {{ $r->date_fin->format('d/m/Y') }} — relevé : {{ $r->nom_fichier_releve }}</td></tr>
    <tr><td colspan="6"></td></tr>
    <tr><th><b>Date</b></th><th><b>Libellé</b></th><th><b>Réf. / Pièce</b></th><th><b>Entrées</b></th><th><b>Sorties</b></th><th><b>Pointage</b></th></tr>

    <tr><td colspan="6"><b>Lignes rapprochées ({{ count($etat['rapproches']) }})</b></td></tr>
    @foreach($etat['rapproches'] as $x)
        <tr>
            <td>{{ $x['ligne']->date_operation->format('d/m/Y') }}</td>
            <td>{{ $x['ligne']->libelle }} / {{ $x['ecriture']->description_operation }}</td>
            <td>{{ $x['ligne']->reference }} / {{ $piece($x['ecriture']) }}</td>
            <td>{{ $n($x['ligne']->credit) }}</td>
            <td>{{ $n($x['ligne']->debit) }}</td>
            <td>{{ $x['pointage']->type_pointage === 'manuel' ? 'Manuel' : 'Automatique' }}</td>
        </tr>
    @endforeach
    <tr><td></td><td><b>Total rapproché</b></td><td></td><td><b>{{ $n($t['rapproches']['entrees']) }}</b></td><td><b>{{ $n($t['rapproches']['sorties']) }}</b></td><td></td></tr>

    <tr><td colspan="6"><b>Non rapprochées — présentes à la banque, absentes en comptabilité ({{ $etat['banque_seule']->count() }})</b></td></tr>
    @foreach($etat['banque_seule'] as $l)
        <tr><td>{{ $l->date_operation->format('d/m/Y') }}</td><td>{{ $l->libelle }}</td><td>{{ $l->reference }}</td><td>{{ $n($l->credit) }}</td><td>{{ $n($l->debit) }}</td><td></td></tr>
    @endforeach
    <tr><td></td><td><b>Total</b></td><td></td><td><b>{{ $n($t['banque_seule']['entrees']) }}</b></td><td><b>{{ $n($t['banque_seule']['sorties']) }}</b></td><td></td></tr>

    <tr><td colspan="6"><b>Non rapprochées — présentes en comptabilité, absentes à la banque ({{ $etat['compta_seule']->count() }})</b></td></tr>
    @foreach($etat['compta_seule'] as $e)
        <tr><td>{{ \Carbon\Carbon::parse($e->date)->format('d/m/Y') }}</td><td>{{ $e->description_operation }}</td><td>{{ $piece($e) }}</td><td>{{ $n($e->debit) }}</td><td>{{ $n($e->credit) }}</td><td></td></tr>
    @endforeach
    <tr><td></td><td><b>Total</b></td><td></td><td><b>{{ $n($t['compta_seule']['entrees']) }}</b></td><td><b>{{ $n($t['compta_seule']['sorties']) }}</b></td><td></td></tr>

    <tr><td colspan="6"></td></tr>
    <tr><td colspan="6"><b>État de rapprochement au {{ $r->date_fin->format('d/m/Y') }}</b></td></tr>
    <tr><td></td><td>Solde du relevé</td><td></td><td>{{ $n($s['solde_banque']) }}</td><td></td><td></td></tr>
    <tr><td></td><td>+ Entrées comptabilisées, pas encore à la banque</td><td></td><td>{{ $n($s['compta_seule_entrees']) }}</td><td></td><td></td></tr>
    <tr><td></td><td>− Sorties comptabilisées, pas encore à la banque</td><td></td><td>{{ $n($s['compta_seule_sorties']) }}</td><td></td><td></td></tr>
    <tr><td></td><td><b>Solde banque rectifié</b></td><td></td><td><b>{{ $n($s['banque_rectifie']) }}</b></td><td></td><td></td></tr>
    <tr><td></td><td>Solde comptable</td><td></td><td>{{ $n($s['solde_compta']) }}</td><td></td><td></td></tr>
    <tr><td></td><td>+ Entrées à la banque, non comptabilisées</td><td></td><td>{{ $n($s['banque_seule_entrees']) }}</td><td></td><td></td></tr>
    <tr><td></td><td>− Sorties à la banque, non comptabilisées</td><td></td><td>{{ $n($s['banque_seule_sorties']) }}</td><td></td><td></td></tr>
    <tr><td></td><td><b>Solde comptable rectifié</b></td><td></td><td><b>{{ $n($s['compta_rectifie']) }}</b></td><td></td><td></td></tr>
    <tr><td></td><td><b>Écart non expliqué</b></td><td></td><td><b>{{ $n($s['ecart_residuel']) }}</b></td><td></td><td></td></tr>
</table>
