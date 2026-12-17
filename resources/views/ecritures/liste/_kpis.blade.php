@php
    $estEquilibre = abs($balance ?? 0) < 0.01;
@endphp
<div class="el-kpi">
    <span class="el-kpi-ico debit"><i class="bx bx-log-in"></i></span>
    <div>
        <label>Total débit</label>
        <strong>{{ number_format($totalDebit ?? 0, 2, ',', ' ') }} <small>FCFA</small></strong>
    </div>
</div>
<div class="el-kpi">
    <span class="el-kpi-ico credit"><i class="bx bx-log-out"></i></span>
    <div>
        <label>Total crédit</label>
        <strong>{{ number_format($totalCredit ?? 0, 2, ',', ' ') }} <small>FCFA</small></strong>
    </div>
</div>
<div class="el-kpi {{ $estEquilibre ? 'ok' : 'ecart' }}">
    <span class="el-kpi-ico solde"><i class="bx {{ $estEquilibre ? 'bx-check-double' : 'bx-error' }}"></i></span>
    <div>
        <label>Équilibre</label>
        @if($estEquilibre)
            <strong>Équilibré</strong>
            <span class="el-kpi-note">Débit = crédit</span>
        @else
            <strong>{{ number_format($balance, 2, ',', ' ') }} <small>FCFA</small></strong>
            <span class="el-kpi-note">Écart sur la sélection</span>
        @endif
    </div>
</div>
