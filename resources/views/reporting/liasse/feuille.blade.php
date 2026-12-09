{{-- Une feuille de la liasse. Variables : $p (définition de page), $d (dossier), $nf. --}}
@php
    $id = $d['ident'];
    $cadre = $p['cadre'] ?? null;
@endphp
<div class="lf-feuille {{ ($derniere ?? false) ? 'derniere' : '' }}" id="feuille-{{ $p['code'] }}" data-code="{{ $p['code'] }}">
    @if($cadre)
        <table class="lf-haut">
            <tr>
                <td style="width:33%"></td>
                <td class="lf-num" style="width:34%">- {{ $p['numero_imprime'] ?? '' }} -</td>
                <td style="width:33%"><div class="lf-cadre">@foreach($cadre as $l){{ $l }}@if(!$loop->last)<br>@endif @endforeach</div></td>
            </tr>
        </table>
        <table class="lf-ident">
            <tr><td>Dénomination sociale de l'entité :</td><td class="v" colspan="3">{{ $id['denomination'] }}</td></tr>
            <tr><td>Adresse :</td><td class="v" colspan="3">{{ $id['adresse'] }}</td></tr>
            <tr><td>Sigle usuel :</td><td class="v">{{ $id['sigle'] }}</td><td>&nbsp;&nbsp;N° de compte contribuable (NCC) :</td><td class="v">{{ $id['ncc'] }}</td></tr>
            <tr><td>Exercice clos le :</td><td class="v">{{ $id['fin']->format('d/m/Y') }}</td><td>&nbsp;&nbsp;Durée (en mois) :</td><td class="v">{{ $id['duree'] }}</td></tr>
            <tr><td>N° de télédéclarant (NTD) :</td><td class="v" colspan="3">{{ $id['ntd'] }}</td></tr>
        </table>
    @endif
    @include('reporting.liasse.pages.' . $p['vue'])
</div>
