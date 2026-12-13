{{-- Couverture officielle DGI (sans nom d'entreprise), cotes relevées sur le modèle. --}}
@php
    $nb = !empty($mono);
    $img = fn ($f) => !empty($pdf) ? public_path('images/liasse/' . $f) : asset('images/liasse/' . $f);
@endphp
<div class="lf-couv-cadre1"></div>
<div class="lf-couv-cadre2"></div>
<div class="lf-couv-o"></div>
<div class="lf-couv-v"></div>
<img class="lf-abs" src="{{ $img($nb ? 'drapeau_ci_nb.jpg' : 'drapeau_ci.jpg') }}" style="left:154.2mm; top:20.6mm; width:39.5mm; height:20mm;" alt="">
<div class="lf-couv-min" style="top:35.2mm;">MINISTERE EN CHARGE DES FINANCES</div>
<div class="lf-couv-min" style="top:46mm;">DIRECTION GENERALE DES IMPOTS</div>
<img class="lf-abs" src="{{ $img($nb ? 'couverture_titre_nb.png' : 'couverture_titre.png') }}" style="left:17.95mm; top:106.2mm; width:164mm; height:55.5mm;" alt="SUPPORT NORMALISE DE COLLECTE DES ETATS FINANCIERS DU SYSTEME COMPTABLE OHADA (SYSCOHADA)">
<div class="lf-couv-liasse">{{ $d['regime'] === 'smt' ? 'LIASSE SYSTÈME MINIMAL DE TRESORERIE' : 'LIASSE SYSTEME NORMAL' }}</div>
