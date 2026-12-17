{{--
    Compte de résultat SYSCOHADA (TA → XI), commun à l'écran et au PDF.
    Paramètres : $cr (CompteResultatSyscohada::calculer N), $crN1 (N-1 ou null),
                 $detail (comptes sous chaque ligne), $libN, $libN1.
--}}
@php
    $crN1   = $crN1 ?? null;
    $detail = !empty($detail);
    $L      = $cr['lignes'];
    $L1     = $crN1['lignes'] ?? null;
    // Montants au centime (règle : aucun arrondi, les montants de fin sont ceux de départ).
    $nf = function ($v) {
        $v = round((float) $v, 2);
        return $v == 0 ? '—' : ($v < 0 ? '-' : '') . number_format(abs($v), 2, ',', ' ');
    };
    $neg = fn ($v) => round((float) $v, 2) < 0 ? ' bl-neg' : '';
    $majeurs = \App\Services\CompteResultatSyscohada::SOLDES_MAJEURS;
    $reperes = \App\Services\CompteResultatSyscohada::REPERES;
    $xi = $L['XI']['montant'];
@endphp

<table class="bl-synthese">
    <tr>
        <td><div class="bl-k">Chiffre d'affaires</div><div class="bl-v">{{ $nf($L['XB']['montant']) }}</div></td>
        <td><div class="bl-k">Valeur ajoutée</div><div class="bl-v{{ $neg($L['XC']['montant']) }}">{{ $nf($L['XC']['montant']) }}</div></td>
        <td><div class="bl-k">Excédent brut d'exploitation</div><div class="bl-v{{ $neg($L['XD']['montant']) }}">{{ $nf($L['XD']['montant']) }}</div></td>
        <td><div class="bl-k">Résultat net · {{ $xi >= 0 ? 'Bénéfice' : 'Perte' }}</div><div class="bl-v {{ $xi >= 0 ? 'bl-ok' : 'bl-ko' }}">{{ $nf($xi) }}</div></td>
    </tr>
</table>

<table class="bl-table cr-table">
    <colgroup>
        <col style="width:6%"><col><col style="width:4%"><col style="width:7%">
        <col style="width:15%"><col style="width:15%">
    </colgroup>
    <thead>
        <tr class="bl-bande bl-bande-actif">
            <th>REF</th>
            <th class="bl-lib">Libellés</th>
            <th></th>
            <th>Note</th>
            <th class="bl-num">{{ $libN }}</th>
            <th class="bl-num">{{ $libN1 }}</th>
        </tr>
    </thead>
    <tbody>
    @foreach($L as $ref => $l)
        @php
            $v1 = $L1[$ref]['montant'] ?? null;
            $classe = $ref === 'XI' ? 'bl-total' : ($l['type'] === 'X' ? (in_array($ref, $majeurs, true) ? 'bl-sous-total cr-majeur' : 'bl-sous-total') : 'bl-poste');
        @endphp
        <tr class="{{ $classe }}">
            <td class="cr-ref">{{ $ref }}</td>
            <td class="bl-lib">
                {{ $l['libelle'] }}@if(isset($reperes[$ref])) <span class="cr-repere">({{ $reperes[$ref] }})</span>@endif
            </td>
            <td class="cr-signe">{{ $l['type'] === 'P' ? '+' : ($l['type'] === 'C' ? '−' : '') }}</td>
            <td class="cr-note">{{ $l['note'] }}</td>
            <td class="bl-num{{ $l['type'] === 'X' ? '' : $neg($l['montant']) }}">{{ $nf($l['montant']) }}</td>
            <td class="bl-num bl-n1{{ $l['type'] === 'X' ? '' : $neg($v1) }}">{{ $L1 ? $nf($v1) : '' }}</td>
        </tr>
        @if($detail)
            @foreach($l['comptes'] as $c)
                <tr class="bl-compte">
                    <td></td>
                    <td class="bl-lib"><span class="bl-no">{{ $c['numero'] }}</span>{{ $c['intitule'] }}</td>
                    <td></td><td></td>
                    <td class="bl-num">{{ $nf($c['montant']) }}</td>
                    <td></td>
                </tr>
            @endforeach
        @endif
    @endforeach
    </tbody>
</table>

@if(!empty($cr['comptesNonClasses']))
    <p class="cr-alerte">
        Comptes non rattachés à une ligne du compte de résultat :
        @foreach($cr['comptesNonClasses'] as $c){{ $c['numero'] }} ({{ $nf($c['solde']) }})@if(!$loop->last), @endif @endforeach
    </p>
@endif
