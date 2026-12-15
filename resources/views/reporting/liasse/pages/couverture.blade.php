{{-- Couverture officielle DGI, cotes relevées sur le modèle. Sous le titre, le cadre de l'expéditeur
     repris de la couverture déposée (exercice, raison sociale, sigle, NCC, adresse, commune, téléphone,
     centre des impôts de rattachement) : chaque zone se saisit sur la feuille et alimente l'identification
     fiscale partagée (page de garde, fiche R1, Paramètres). --}}
@php
    $nb = !empty($mono);
    $img = fn ($f) => !empty($pdf) ? public_path('images/liasse/' . $f) : asset('images/liasse/' . $f);
    $id = $d['ident'];
    $expediteur = [
        ['RAISON SOCIALE :', $ed('ident.denomination', $id['denomination'])],
        ['SIGLE USUEL :', $ed('ident.sigle', $id['sigle'], '-')],
        ['COMPTE CONTRIBUABLE N° :', $ed('ident.ncc', $id['ncc'], '-', ['type' => 'ncc'])],
        ['ADRESSE :', $ed('ident.adresse', $id['adresse'], '-')],
        ['COMMUNE :', $ed('ident.commune', $id['commune'] ?? '', '-')],
        ['TÉLÉPHONE :', $ed('ident.telephone', $id['telephone'], '-')],
        ['CENTRE D\'IMPÔTS DE RATTACHEMENT :', $ed('ident.centre_depot', $id['centre_depot'], '-')],
    ];
    $y0 = 197.5;
    $pas = 9.2;
@endphp
<div class="lf-couv-cadre1"></div>
<div class="lf-couv-cadre2"></div>
<div class="lf-couv-o"></div>
<div class="lf-couv-v"></div>
<img class="lf-abs" src="{{ $img($nb ? 'drapeau_ci_nb.jpg' : 'drapeau_ci.jpg') }}" style="left:154.2mm; top:20.6mm; width:39.5mm; height:20mm;" alt="">
<div class="lf-couv-min" style="top:35.2mm;">MINISTERE EN CHARGE DES FINANCES</div>
<div class="lf-couv-min" style="top:46mm;">DIRECTION GENERALE DES IMPOTS</div>
<img class="lf-abs" src="{{ $img($nb ? 'couverture_titre_nb.png' : 'couverture_titre.png') }}" style="left:17.95mm; top:106.2mm; width:164mm; height:55.5mm;" alt="SUPPORT NORMALISE DE COLLECTE DES ETATS FINANCIERS DU SYSTEME COMPTABLE OHADA (SYSCOHADA)">
<div class="lf-couv-liasse">{{ $d['regime'] === 'smt' ? 'LIASSE SYSTÈME MINIMAL DE TRÉSORERIE' : 'LIASSE SYSTEME NORMAL' }}</div>
<div class="lf-couv-exp" style="top:176.4mm;">EXERCICE : <span class="lf-cal">{{ $id['fin']->format('Y') }}</span></div>
<div class="lf-couv-exp lf-couv-exp-titre" style="top:186.6mm;">EXPÉDITEUR</div>
@foreach($expediteur as $i => [$libelle, $valeur])
    @php $y = $y0 + $i * $pas; @endphp
    <div class="lf-couv-lib" style="top:{{ $y }}mm;">{{ $libelle }}</div>
    <div class="lf-couv-val lf-cal" style="top:{{ $y - 0.4 }}mm;">{{ $valeur }}</div>
@endforeach
