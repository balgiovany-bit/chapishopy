<?php

use App\Models\SesionAcceso;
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

// Avisos al dueño: 7 días y 1 día antes del vencimiento, al vencer y al suspenderse (cada uno una sola vez).
Schedule::command('suscripciones:avisar')->hourly()->withoutOverlapping();

// Si el webhook de la pasarela no llega, se concilia preguntando a su API.
Schedule::command('pagos:conciliar')->everyFiveMinutes()->withoutOverlapping();

// Historial de inicios de sesión: se conserva 90 días (SesionAcceso::prunable).
Schedule::command('model:prune', ['--model' => [SesionAcceso::class]])->dailyAt('04:15')->withoutOverlapping();

// Imágenes que se subieron al editor y nunca se guardaron, con más de 7 días (las recientes pueden ser de un editor abierto).
Schedule::command('imagenes:huerfanas', ['--confirmar'])->dailyAt('04:30')->withoutOverlapping();

// Pedidos contra entrega que siguen pendientes tras unos días: un aviso a la tienda (8:00 en Guatemala).
Schedule::command('pedidos:avisar-contra-entrega')->dailyAt('14:00')->withoutOverlapping();

// Resumen de poco stock al dueño que lo pidió (8:05 en Guatemala), una vez al día.
Schedule::command('inventario:resumen-stock-bajo')->dailyAt('14:05')->withoutOverlapping();

// «Avísame cuando haya»: cada aviso pendiente cuya variante ya tiene stock sale una sola vez.
Schedule::command('inventario:avisar-existencias')->everyTenMinutes()->withoutOverlapping();
