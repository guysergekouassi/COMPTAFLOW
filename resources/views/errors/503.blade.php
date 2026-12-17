{{-- Mode maintenance (Super Admin › Erreurs & maintenance, ou php artisan down).
     Pré-rendue au passage en maintenance : aucune session ni base ici. --}}
@php
    $etatMaintenance = class_exists(\App\Support\ModeMaintenance::class)
        ? \App\Support\ModeMaintenance::etat()
        : ['message' => "COMPTAFLOW fait l'objet d'une maintenance programmée. L'accès revient dans quelques instants."];
@endphp
@include('errors._indisponible', [
    'titreOnglet' => 'Maintenance en cours',
    'icone' => '🛠',
    'titre' => 'Maintenance en cours',
    'texte' => $etatMaintenance['message'],
    'excuse' => "Merci de votre patience : nous travaillons à rendre COMPTAFLOW encore plus fiable. Réessayez dans quelques minutes.",
])
