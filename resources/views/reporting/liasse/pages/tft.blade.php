@php
    $T = $d['tft']['lignes'];
    $src = $d['tft']['source'];
    $an = \Carbon\Carbon::parse($d['exercice']->date_fin)->format('Y');
    $saisies = \App\Services\Liasse\LiasseSyscohada::TFT_SAISIES;
    $editable = !($pdf ?? false);
@endphp
<div class="lf-titre">TABLEAU DES FLUX DE TRÉSORERIE</div>
<table class="lf-t">
    <thead><tr><th style="width:30px">REF</th><th>LIBELLÉS</th><th style="width:34px">NOTE</th><th style="width:100px">EXERCICE AU 31/12/{{ $an }}</th></tr></thead>
    @foreach(\App\Services\Liasse\LiasseSyscohada::TFT as $ref => [$lib, $lettre])
        @if(str_starts_with($ref, '_') && $ref !== '_BF')
            <tr class="section"><td></td><td colspan="3">{{ $lib }}</td></tr>
        @elseif($ref === '_BF')
            <tr><td></td><td style="font-style:italic">{{ $lib }}</td><td></td><td class="m" style="font-style:italic">{{ $nf($T['_BF']) }}</td></tr>
        @else
            <tr class="{{ str_starts_with($ref, 'Z') ? 'gris' : '' }}">
                <td class="ref">{{ $ref }}</td>
                <td class="{{ str_starts_with($ref, 'Z') ? '' : 'lib-retrait' }}">{{ $lib }} @if($lettre)<b>({{ $lettre }})</b>@endif</td>
                <td class="note"></td>
                @if(in_array($ref, $saisies, true))
                    <td class="m saisie">
                        @if($editable)
                            <input type="text" class="lf-input" data-tft="{{ $ref }}" value="{{ ($src[$ref] ?? '') === 'saisie' ? round($T[$ref]) : '' }}" placeholder="{{ $nf($T[$ref]) ?: '0' }}" title="Calcul proposé : {{ $nf($T[$ref]) ?: '0' }}. Saisissez un montant pour le remplacer, videz la case pour revenir au calcul.">
                        @else
                            {{ $nf($T[$ref]) }}
                        @endif
                    </td>
                @else
                    <td class="m">{{ $nf($T[$ref]) }}</td>
                @endif
            </tr>
        @endif
    @endforeach
</table>
<div class="lf-controle">
    Contrôle : trésorerie actif N − trésorerie passif N = <b>{{ $nf($d['tft']['controle']) ?: '0' }}</b> ;
    écart avec ZH : <span class="{{ $d['tft']['ecart'] == 0 ? 'ok' : 'ko' }}">{{ $nf($d['tft']['ecart']) ?: '0' }}</span>
</div>
<p class="lf-pied">(1) À l'exclusion des variations des créances et dettes liées aux activités d'investissement et de financement. (2) Comptes 161, 162, 1661, 1662. (3) Comptes 16 et 18 sauf ceux visés en (2).
<span class="lf-ecran"><br>Cases bleues FF à FQ : montant calculé depuis les mouvements de l'exercice (hors à-nouveaux) ; vous pouvez le remplacer.</span></p>
