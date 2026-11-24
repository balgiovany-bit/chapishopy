<?php

use Illuminate\Support\Facades\Schedule;

/*
| Tareas programadas. En el despliegue las corre el servicio "scheduler"
| del docker-compose; en desarrollo, php artisan schedule:work.
*/

Schedule::command('suscripciones:actualizar-estados')->dailyAt('06:05')->withoutOverlapping();
