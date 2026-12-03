<?php

/*
| Facturación electrónica en línea (FEL). Los valores que cambian por ley van
| aquí con su fecha de vigencia, nunca fijos en el código. Confírmelos en la
| SAT antes de usarlos en producción.
*/

return [
    // Tasa del IVA en porcentaje, con la fecha desde la que rige. Se usa la última vigente a la fecha de emisión.
    'tasas_iva' => [
        ['desde' => '1992-01-01', 'tasa' => '12'],
    ],

    // Techo anual de ingresos del régimen de pequeño contribuyente (Decreto 31-2024, ligado al salario mínimo).
    // Las fuentes públicas no coinciden para 2026: se confirma en la SAT antes de avisar a un comercio.
    'techo_pequeno_contribuyente' => [
        ['desde' => '2026-01-01', 'monto' => null],
    ],

    'moneda' => 'GTQ',

    // La certificación es simulada hasta tener contrato con un certificador (diseño, "Dónde queda la frontera de lo simulado").
    'certificador' => [
        'simulado' => true,
        'nit' => env('FEL_CERTIFICADOR_NIT', '0'),
        'nombre' => 'Certificador simulado de '.env('APP_NAME', 'Chapishopy').' (sin validez fiscal)',
    ],

    // Nombre a partir del NIT. La SAT no tiene consulta pública: lo da el certificador contratado.
    // Mientras tanto, la consulta simulada solo conoce estos NIT ficticios (dígito verificador válido).
    'consulta_nit' => [
        'directorio_simulado' => [
            '12345679' => 'Distribuidora El Ceibo, S.A.',
            '76543218' => 'Comercial Los Volcanes, S.A.',
            '44556675' => 'María Fernanda Ajú Pérez',
            '98765434' => 'Ferretería y Construcción Atitlán',
            '32165498' => 'José Luis Coyoy Tzul',
        ],
    ],

    // Reintentos de la cola ante fallas pasajeras del certificador, en segundos.
    'esperas_reintento' => [60, 300, 900, 3600],
];
