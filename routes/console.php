<?php

use Illuminate\Support\Facades\Schedule;

/*
| Tareas programadas. En el despliegue las corre el servicio "scheduler"
| del docker-compose; en desarrollo, php artisan schedule:work.
*/

Schedule::command('suscripciones:actualizar-estados')->dailyAt('06:05')->withoutOverlapping();

// Devuelve el stock de los pedidos que no se pagaron a tiempo.
Schedule::command('pedidos:liberar-vencidos')->everyTenMinutes()->withoutOverlapping();

// Un recordatorio por carrito abandonado, solo a quien aceptó recibirlos.
Schedule::command('carritos:recordar-abandonados')->hourly()->withoutOverlapping();

// Si el webhook de la pasarela no llega, se concilia preguntando a su API.
Schedule::command('pagos:conciliar')->everyFiveMinutes()->withoutOverlapping();
