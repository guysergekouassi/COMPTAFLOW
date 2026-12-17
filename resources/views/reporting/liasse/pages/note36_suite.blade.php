{{-- Note 36 suite : seuls les codes CIAP retenus (fiche R1 / R2) sont imprimés, avec leur rubrique. --}}
@php
    $mm = fn ($px) => round($px / 3.15, 2);
    $ciap = require app_path('Services/Liasse/Donnees/ciap.php');
    $choisis = array_filter(array_merge([$d['ident']['code_activite'] ?? ''], array_map(fn ($a) => $a['code'] ?? '', $d['activites'])));
    $lignes = [];
    foreach ($choisis as $c) {
        $c = strtoupper(trim($c));
        $rub = substr($c, 0, 5);
        if (strlen($c) > 5 && isset($ciap[$rub]) && !isset($lignes[$rub])) {
            $lignes[$rub] = [$rub, $ciap[$rub], true];
        }
        if (!isset($lignes[$c])) {
            $lignes[$c] = [$c, $ciap[$c] ?? '', strlen($c) <= 5];
        }
    }
    $lignes = array_values($lignes);
    $moitie = max(3, (int) ceil(count($lignes) / 2));
    $colG = array_slice($lignes, 0, $moitie);
    $colD = array_slice($lignes, $moitie);
@endphp
<div class="lf-titre lf-abs" style="left:{{ $mm(27) }}mm; width:{{ $mm(606) }}mm; top:{{ $mm(129) }}mm; font-size:9pt; line-height:1.4;">NOTE 36 SUITE : CLASSIFICATION IVOIRIENNE DES ACTIVITES ET DES PRODUITS (CIAP)<br>CODES ACTIVITES ECONOMIQUES</div>
<div class="lf-abs" style="left:{{ $mm(27) }}mm; width:{{ $mm(606) }}mm; top:{{ $mm(164) }}mm; text-align:center; font-weight:bold; font-size:6.6pt; line-height:1.35;">Sélectionner la ou les codes activités selon le découpage de votre chiffre d'affaires pour le renseignement de la fiche R2<br>dans le tableau "activité de l'entreprise"</div>
<div class="lf-abs" style="left:{{ $mm(27) }}mm; width:{{ $mm(606) }}mm; top:{{ $mm(191) }}mm; text-align:center; font-size:5.6pt;">Toutes les pages de la nomenclature CIAP ci-dessous ne sont pas à joindre à la liasse fiscale mais seulement celle(s) où figurent les codes activités sélectionnés.</div>
<div class="lf-abs" style="left:{{ $mm(27) }}mm; width:{{ $mm(606) }}mm; top:{{ $mm(210) }}mm; text-align:center; font-weight:bold; font-size:8pt;">NOMENCLATURE CIAP</div>
<table class="lf-t lf-abs" style="left:{{ $mm(27) }}mm; top:{{ $mm(230) }}mm; width:{{ $mm(606) }}mm; font-size:4.6pt;">
    <colgroup><col style="width:{{ $mm(49) }}mm"><col style="width:{{ $mm(217) }}mm"><col style="width:{{ $mm(49) }}mm"><col style="width:{{ $mm(291) }}mm"></colgroup>
    <thead><tr style="height:{{ $mm(17) }}mm"><th>Code Activité</th><th>Activités</th><th>Code Activité</th><th>Activités</th></tr></thead>
    @for($i = 0; $i < $moitie; $i++)
        @php $a = $colG[$i] ?? null; $b = $colD[$i] ?? null; @endphp
        <tr style="height:{{ $mm(12.5) }}mm">
            <td class="c" style="{{ $a && $a[2] ? 'color:#00b050' : '' }}">{{ $a[0] ?? '' }}</td><td style="{{ $a && $a[2] ? 'color:#00b050' : '' }}">{{ $a[1] ?? '' }}</td>
            <td class="c" style="{{ $b && $b[2] ? 'color:#00b050' : '' }}">{{ $b[0] ?? '' }}</td><td style="{{ $b && $b[2] ? 'color:#00b050' : '' }}">{{ $b[1] ?? '' }}</td>
        </tr>
    @endfor
</table>
