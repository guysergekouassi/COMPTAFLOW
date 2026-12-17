<?php

use Illuminate\Support\Facades\Schedule;

// Corbeille des entreprises : effacement définitif passé 30 jours
// (nécessite la tâche cron « php artisan schedule:run » sur le serveur).
Schedule::command('dossiers:purger-corbeille --appliquer')->dailyAt('02:17')->withoutOverlapping();

// Abonnements : passage à « échu » des abonnements dont l'échéance est dépassée
// (le blocage côté entreprise est immédiat ; ceci tient les statuts à jour).
Schedule::command('abonnements:verifier-echeances')->dailyAt('00:23')->withoutOverlapping();
