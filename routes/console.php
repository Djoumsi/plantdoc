<?php

use Illuminate\Support\Facades\Schedule;

// Rappels de traitement et alertes météo, chaque matin.
// Sous WAMP : tâche planifiée Windows lançant « php artisan schedule:run » chaque minute.
Schedule::command('plantdoc:rappels')->dailyAt('06:30');
