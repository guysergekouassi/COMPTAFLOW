@php
    $s = $etat['synthese'];
    $t = $etat['totaux'];
    $m = fn ($v) => $v == 0 ? '' : number_format((float) $v, 0, ',', ' ');
    $mm = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $piece = fn ($e) => $e->reference_piece ?: ($e->n_saisie_user ?: $e->n_saisie);
@endphp
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 14mm 12mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.5pt; color: #0f172a; }
    h1 { font-size: 14pt; color: #1e40af; margin: 0 0 2px; }
    .sous { color: #64748b; margin-bottom: 10px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #1e40af; color: #fff; font-size: 7.5pt; text-align: left; padding: 4px 5px; }
    td { padding: 3px 5px; border-bottom: 0.5px solid #e2e8f0; vertical-align: top; }
    .num { text-align: right; white-space: nowrap; }
    .section td { background: #e8effc; color: #1e40af; font-weight: bold; padding: 5px; }
    .total td { font-weight: bold; background: #f8fafc; }
    .c { color: #64748b; }
    .etat { margin-top: 14px; }
    .etat td { padding: 4px 6px; }
    .fort td { font-weight: bold; border-top: 1px solid #334155; }
    .ok { color: #15803d; font-weight: bold; } .ko { color: #b91c1c; font-weight: bold; }
</style>
</head>
<body>
    <h1>Rapprochement bancaire au {{ $r->date_fin->format('d/m/Y') }}</h1>
    <div class="sous">{{ $entreprise->company_name ?? '' }} — {{ $r->codeJournal->code_journal ?? '' }} {{ $r->codeJournal->intitule ?? '' }} (compte {{ $etat['compte']->numero_de_compte ?? '' }}) — période du {{ $r->date_debut->format('d/m/Y') }} au {{ $r->date_fin->format('d/m/Y') }}</div>

    <table>
        <thead><tr><th style="width:62px">Date</th><th>Libellé</th><th style="width:90px">Réf. / Pièce</th><th class="num" style="width:75px">Entrées</th><th class="num" style="width:75px">Sorties</th></tr></thead>
        <tbody>
            <tr class="section"><td colspan="5">Lignes rapprochées ({{ count($etat['rapproches']) }})</td></tr>
            @foreach($etat['rapproches'] as $x)
                <tr>
                    <td>{{ $x['ligne']->date_operation->format('d/m/Y') }}<br><span class="c">{{ \Carbon\Carbon::parse($x['ecriture']->date)->format('d/m/Y') }}</span></td>
                    <td>{{ $x['ligne']->libelle }}<br><span class="c">{{ $x['ecriture']->description_operation }}</span></td>
                    <td>{{ $x['ligne']->reference ?: '—' }}<br><span class="c">{{ $piece($x['ecriture']) }}</span></td>
                    <td class="num">{{ $m($x['ligne']->credit) }}</td>
                    <td class="num">{{ $m($x['ligne']->debit) }}</td>
                </tr>
            @endforeach
            <tr class="total"><td colspan="3">Total rapproché</td><td class="num">{{ $mm($t['rapproches']['entrees']) }}</td><td class="num">{{ $mm($t['rapproches']['sorties']) }}</td></tr>

            <tr class="section"><td colspan="5">Non rapprochées — présentes à la banque, absentes en comptabilité ({{ $etat['banque_seule']->count() }})</td></tr>
            @foreach($etat['banque_seule'] as $l)
                <tr><td>{{ $l->date_operation->format('d/m/Y') }}</td><td>{{ $l->libelle }}</td><td>{{ $l->reference ?: '—' }}</td><td class="num">{{ $m($l->credit) }}</td><td class="num">{{ $m($l->debit) }}</td></tr>
            @endforeach
            <tr class="total"><td colspan="3">Total</td><td class="num">{{ $mm($t['banque_seule']['entrees']) }}</td><td class="num">{{ $mm($t['banque_seule']['sorties']) }}</td></tr>

            <tr class="section"><td colspan="5">Non rapprochées — présentes en comptabilité, absentes à la banque ({{ $etat['compta_seule']->count() }})</td></tr>
            @foreach($etat['compta_seule'] as $e)
                <tr><td>{{ \Carbon\Carbon::parse($e->date)->format('d/m/Y') }}</td><td>{{ $e->description_operation }}</td><td>{{ $piece($e) }}</td><td class="num">{{ $m($e->debit) }}</td><td class="num">{{ $m($e->credit) }}</td></tr>
            @endforeach
            <tr class="total"><td colspan="3">Total</td><td class="num">{{ $mm($t['compta_seule']['entrees']) }}</td><td class="num">{{ $mm($t['compta_seule']['sorties']) }}</td></tr>
        </tbody>
    </table>

    <table class="etat">
        <tr><td style="width:50%">
            <table>
                <tr><td>Solde du relevé</td><td class="num">{{ $mm($s['solde_banque']) }}</td></tr>
                <tr><td>+ Entrées comptabilisées, pas encore à la banque</td><td class="num">{{ $mm($s['compta_seule_entrees']) }}</td></tr>
                <tr><td>− Sorties comptabilisées, pas encore à la banque</td><td class="num">{{ $mm($s['compta_seule_sorties']) }}</td></tr>
                <tr class="fort"><td>Solde banque rectifié</td><td class="num">{{ $mm($s['banque_rectifie']) }}</td></tr>
            </table>
        </td><td style="width:50%">
            <table>
                <tr><td>Solde comptable</td><td class="num">{{ $mm($s['solde_compta']) }}</td></tr>
                <tr><td>+ Entrées à la banque, non comptabilisées</td><td class="num">{{ $mm($s['banque_seule_entrees']) }}</td></tr>
                <tr><td>− Sorties à la banque, non comptabilisées</td><td class="num">{{ $mm($s['banque_seule_sorties']) }}</td></tr>
                <tr class="fort"><td>Solde comptable rectifié</td><td class="num">{{ $mm($s['compta_rectifie']) }}</td></tr>
            </table>
        </td></tr>
    </table>
    <p class="{{ $s['equilibre'] ? 'ok' : 'ko' }}">
        {{ $s['equilibre'] ? 'Rapprochement équilibré : écart de ' . $mm($s['ecart_brut']) . ' entièrement expliqué.' : 'Écart non expliqué : ' . $mm($s['ecart_residuel']) }}
    </p>
</body>
</html>
