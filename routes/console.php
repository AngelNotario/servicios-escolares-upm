<?php

use Illuminate\Support\Facades\Schedule;

/*
| Tareas programadas (ADR-006: un solo proceso, `php artisan schedule:run` cada minuto desde cron).
*/

// Bitácoras de seguridad (doc 14): particiones con 3 meses de anticipación y purga según retención (P35).
Schedule::command('bitacoras:particiones --meses=3')->monthlyOn(1, '01:00')->withoutOverlapping();
Schedule::command('bitacoras:purgar')->monthlyOn(1, '01:30')->withoutOverlapping();

// Próximos sprints: alertas diarias (doc 13 §5) y métricas precalculadas (doc 10).
