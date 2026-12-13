{{-- Intercalaire d'un état déposé (301 / 302), suivi du fichier déposé. --}}
@php
    $t = $p['annexe'];
    $lib = $t === '301' ? 'ETAT 301<br>DECLARATION DES REMUNERATIONS VERSEES AUX SALARIES DE L\'ENTREPRISE'
        : 'ETAT 302<br>DECLARATION DES REMUNERATIONS VERSEES A DES CONTRIBUABLES N\'AYANT PAS LA QUALITE DE SALARIES DE L\'ENTREPRISE';
@endphp
@include('reporting.liasse.pages._intercalaire', ['texte' => $lib])
