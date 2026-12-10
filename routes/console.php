<?php

use Illuminate\Support\Facades\Schedule;

// Corbeille des entreprises : effacement définitif passé 30 jours
// (nécessite la tâche cron « php artisan schedule:run » sur le serveur).
Schedule::command('dossiers:purger-corbeille --appliquer')->dailyAt('02:17')->withoutOverlapping();
