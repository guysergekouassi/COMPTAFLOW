@php $id = $d['ident']; @endphp
<div class="lf-titre">FICHE R1 : FICHE D'IDENTIFICATION ET RENSEIGNEMENTS DIVERS</div>
<table class="lf-t">
    <thead><tr><th style="width:36px">Code</th><th style="text-align:left">Désignation</th><th style="text-align:left; width:52%">Renseignement</th></tr></thead>
    @foreach([
        ['ZA', 'Exercice comptable', 'Du ' . $id['debut']->format('d/m/Y') . ' au ' . $id['fin']->format('d/m/Y')],
        ['ZB', 'Date d\'arrêté effectif des comptes', $id['fin']->format('d/m/Y')],
        ['ZC', 'Durée de l\'exercice (en mois)', $id['duree']],
        ['ZD', 'N° de compte contribuable (NCC)', $id['ncc']],
        ['ZE', 'N° de registre du commerce (RCCM)', $id['rccm']],
        ['ZF', 'N° de caisse sociale (CNPS)', $id['cnps']],
        ['ZG', 'Code activité principale', $id['code_activite']],
        ['ZH', 'Désignation de l\'activité', $id['activite']],
        ['ZI', 'Dénomination sociale', $id['denomination']],
        ['ZJ', 'Sigle usuel', $id['sigle']],
        ['ZK', 'Téléphone', $id['telephone']],
        ['ZL', 'Email', $id['email']],
        ['ZM', 'Boîte postale', $id['boite_postale']],
        ['ZN', 'Ville', $id['ville']],
        ['ZO', 'Adresse géographique complète', $id['adresse']],
        ['ZP', 'Forme juridique', $id['forme_juridique']],
        ['ZQ', 'Régime fiscal', $id['regime_fiscal']],
        ['ZR', 'Capital social', $id['capital'] ? $nf($id['capital']) : ''],
        ['ZT', 'Nom du signataire des états financiers', $id['signataire']],
        ['ZU', 'Qualité du signataire', $id['qualite_signataire']],
    ] as [$code, $lib, $val])
        <tr>
            <td class="ref">{{ $code }}</td>
            <td>{{ $lib }}</td>
            <td class="{{ ($val === '' || $val === null) ? 'saisie' : '' }}"><b>{{ $val }}</b></td>
        </tr>
    @endforeach
</table>
<p class="lf-pied lf-ecran">Les cases bleues sont à compléter dans « Identification » (en haut de la page liasse) ; les autres viennent de la fiche de l'entreprise.</p>
