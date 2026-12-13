{{-- Conditions de recevabilité (texte officiel). --}}
@php
    $lignes = [
        [29.2, 'CONDITIONS DE RECEVABILITE', 't'],
        [47.6, 'Entités utilisant des imprimés', 'h'],
        [60, '• N\'utiliser que des imprimés normalisés.'],
        [68.9, '• Remplir chaque page de façon parfaitement lisible sans décalage de lignes.'],
        [78.4, '• Ne créer aucune rubrique.'],
        [87.3, '• Eviter toute surcharge et donner les explications sur une feuille séparée.'],
        [96.2, '• N\'utiliser que les codes indiqués dans les tables.'],
        [105.1, '• N\'utiliser que des imprimés en noir et blanc.'],
        [119.7, 'Entités produisant les états financiers à l\'aide de l\'outil informatique', 'h'],
        [132.4, '• Reproduire à l\'identique la contexture des imprimés normalisés.'],
        [141.3, '• Fournir une liasse comprenant à la fois : la fiche d\'identification et renseignements'],
        [146, '&nbsp;&nbsp;divers et les états financiers correspondant au système comptable.'],
        [155.9, '• Ne créer aucune rubrique.'],
        [164.8, '• N\'utiliser que les codes indiqués dans les tables.'],
        [173.7, '• N\'utiliser que des imprimés en noir et blanc.'],
        [187.3, 'Etats financiers', 'h'],
        [246.7, '• Les rubriques et les postes du Bilan, du Compte de résultat et du Tableau des flux de trésorerie'],
        [251.4, 'non chiffrés ne doivent pas être supprimés.'],
        [260.3, '• Les Notes annexes non chiffrées doivent être supprimées.  Cependant elles devront'],
        [265, 'être indiquées dans la Fiche Récapitulative des Notes Annexes (Fiche R4)'],
        [274.3, '• Les états financiers devront être accompagnés d\'une attestation de visa ou d\'une'],
        [279, 'attestation d\'exécution de la mission de commissariat aux comptes.'],
    ];
@endphp
@foreach($lignes as $l)
    @if(($l[2] ?? '') === 't')
        <div class="lf-abs" style="left:0; width:221.6mm; top:{{ $l[0] - 2 }}mm; text-align:center; font-weight:bold; font-size:10.4pt;">{{ $l[1] }}</div>
    @else
        <div class="lf-abs" style="left:37.5mm; top:{{ $l[0] - 2 }}mm; font-size:9.6pt; white-space:nowrap; {{ ($l[2] ?? '') === 'h' ? 'font-weight:bold; text-decoration:underline; font-size:10.2pt;' : '' }}">{!! $l[1] !!}</div>
    @endif
@endforeach
