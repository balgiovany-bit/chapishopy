<?php

use Illuminate\Support\Facades\Schedule;

/*
| Tareas programadas. En el despliegue las corre el servicio "scheduler"
| del docker-compose; en desarrollo, php artisan schedule:work.
*/

Schedule::command('suscripciones:actualizar-estados')->dailyAt('06:05')->withoutOverlapping();

// Devuelve el stock de los pedidos que no se pagaron a tiempo.
Schedule::command('pedidos:liberar-vencidos')->everyTenMinutes()->withoutOverlapping();

// Devuelve el stock de los apartados que nadie recogió a tiempo.
Schedule::command('apartados:vencer')->everyTenMinutes()->withoutOverlapping();

// Un recordatorio por carrito abandonado, solo a quien aceptó recibirlos.
Schedule::command('carritos:recordar-abandonados')->hourly()->withoutOverlapping();

// Avisos al dueño: 7 días y 1 día antes del vencimiento, al vencer y al suspenderse (cada uno una sola vez).
Schedule::command('suscripciones:avisar')->hourly()->withoutOverlapping();

// Si el webhook de la pasarela no llega, se concilia preguntando a su API.
Schedule::command('pagos:conciliar')->everyFiveMinutes()->withoutOverlapping();
