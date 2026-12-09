{{-- Compte de résultat de la section (ou de l'axe), avec la part non ventilée et la comptabilité générale. --}}
@php
    $libPerim = $section ? $section->libelle : 'Toutes les sections';
    $colonnes = [['lib' => $libPerim], ['lib' => 'Non ventilé sur l\'axe', 'cls' => 'ra-nv'], ['lib' => 'Comptabilité générale', 'cls' => 'ra-tot']];
    $ca = $r['valeurs']['ca'][0]; $rn = $r['soldes']['rn'][0]; $g = $r['soldes']['rn'][2];
@endphp
@include('analytique.etats.partials.rubriques', [
    'colonnes'  => $colonnes,
    'valeurs'   => $r['valeurs'],
    'soldes'    => $r['soldes'],
    'details'   => $detail ? $r['details'] : [],
    'intitules' => $r['intitules'],
])
<table class="ra-t" style="margin-top: 0;">
    <tr>
        <td class="ra-g" style="font-weight:700;">Marge nette de {{ $section ? 'la section' : "l'axe" }} (résultat / chiffre d'affaires)</td>
        <td>@if(abs($ca) >= 1)<span class="ra-pill {{ $rn < 0 ? 'ra-pill-n' : 'ra-pill-p' }}">{{ number_format($rn / $ca * 100, 1, ',', ' ') }} %</span>@else — @endif</td>
        <td class="ra-g" style="font-weight:700;">Part du résultat général</td>
        <td>{{ abs($g) >= 1 ? number_format($rn / $g * 100, 1, ',', ' ') . ' %' : '—' }}</td>
    </tr>
</table>
