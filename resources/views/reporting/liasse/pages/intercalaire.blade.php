{{-- Intercalaire d'un état déposé (301 / 302, suivi du fichier) ou d'une déclaration de bénéfice (BIC, BNC, BA) :
     textes des feuilles Garde_301, Garde_ 302, Garde_Bic, Garde_BNC et Garde_ BA du classeur modèle. --}}
@php
    $lib = $p['texte'] ? e($p['texte']) : ($p['annexe'] === '301' ? 'ETAT ANNUEL DES SALAIRES<br>(ETAT 301)'
        : 'ETAT RECAPITULATIF DES REMUNERATIONS VERSEES A DES CONTRIBUABLES N\'AYANT PAS LA QUALITE DE SALARIES DE L\'ENTREPRISE');
@endphp
@include('reporting.liasse.pages._intercalaire', ['texte' => $lib, 'calibri' => true])
