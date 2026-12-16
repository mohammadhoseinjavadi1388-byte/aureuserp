<?php

return [
    'automatic'   => 'Automática',
    'reset'       => 'Usar la probabilidad calculada',
    'convert-100' => 'Un lead con 100 % de probabilidad no se puede convertir. Baje primero su probabilidad.',

    'popover' => [
        'heading'         => 'Detalles de la probabilidad',
        'computed'        => 'Probabilidad calculada',
        'basis'           => 'Cómo se calcula',
        'team'            => 'Equipo de ventas',
        'no-team'         => 'Sin equipo de ventas',
        'no-history'      => 'Aún no hay suficiente historial de ganados y perdidos para calcular una probabilidad.',
        'limited-history' => 'Todavía hay poco historial (:won ganados, :lost perdidos), así que la probabilidad es la proporción de registros anteriores en esta etapa que se ganaron. Los detalles del registro cuentan cuando hay al menos :minimum ganados y :minimum perdidos.',
        'manual'          => 'La probabilidad se fijó a mano; esta es la calculada.',
        'positives'       => 'Principales factores positivos',
        'negatives'       => 'Principales factores negativos',
    ],

    'factors' => [
        'stage'         => 'Etapa :value',
        'phone-valid'   => 'Tiene un número de teléfono válido',
        'phone-invalid' => 'No tiene un número de teléfono válido',
        'email-valid'   => 'Tiene un correo electrónico válido',
        'email-invalid' => 'No tiene un correo electrónico válido',
        'country'       => 'Ubicado en :value',
        'state'         => 'Ubicado en :value',
        'source'        => 'Procede de :value',
        'tag'           => 'Etiquetado :value',
    ],
];
