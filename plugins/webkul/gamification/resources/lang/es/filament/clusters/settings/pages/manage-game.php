<?php

return [
    'title'    => 'Puntos y cadena',
    'sections' => [
        'points'    => [
            'title'       => 'Puntos por cada resultado',
            'description' => 'Solo puntúan los resultados que el sistema puede comprobar. Pon 0 para desactivar una regla.',
        ],
        'fair-play' => [
            'title'       => 'Juego limpio',
            'description' => 'Estos límites evitan puntos que una persona podría darse a sí misma.',
        ],
        'chain'     => [
            'title'       => 'Cadena de días',
            'description' => 'Un día se cumple cuando la persona termina una de sus cosas de ese día o gana puntos.',
        ],
        'goal'      => [
            'title' => 'Objetivo del equipo',
        ],
    ],
    'form'     => [
        'two-person-rule'               => 'Los resultados de dinero requieren una segunda persona',
        'two-person-rule-helper-text'   => 'Una factura pagada puntúa solo si el pago lo registró alguien distinto del vendedor.',
        'self-made-delay'               => 'Espera para el trabajo creado por uno mismo (minutos)',
        'self-made-delay-helper-text'   => 'Una tarea o actividad creada por la propia persona puntúa solo si existía este tiempo antes de terminarse.',
        'daily-cap'                     => 'Límite diario: :rule',
        'work-days'                     => 'Días laborables',
        'forgiveness'                   => 'Días perdonados en cada 30 días',
        'forgiveness-helper-text'       => 'Un día laborable perdido no rompe la cadena mientras queden días perdonados.',
        'timezone'                      => 'Zona horaria del día',
        'timezone-helper-text'          => 'Un día empieza y termina a medianoche en esta zona horaria.',
        'show-goal-amounts'             => 'Mostrar a todos los importes del objetivo del equipo',
        'show-goal-amounts-helper-text' => 'Si está desactivado, un objetivo de dinero muestra solo un porcentaje en la página Hoy.',
    ],
    'weekdays' => [
        '0' => 'Domingo',
        '1' => 'Lunes',
        '2' => 'Martes',
        '3' => 'Miércoles',
        '4' => 'Jueves',
        '5' => 'Viernes',
        '6' => 'Sábado',
    ],
];
