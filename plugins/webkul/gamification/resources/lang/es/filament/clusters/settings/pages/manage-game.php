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
            'description' => 'Cada resultado necesita a alguien distinto de quien puntúa: trabajo que otra persona asignó (tareas y actividades), una primera factura que otra persona publicó (pedidos de venta y, a través de ellos, oportunidades) o dinero que otra persona registró (facturas pagadas, mientras el interruptor de abajo esté activo). Dos compañeros que trabajan juntos todavía pueden ganar puntos el uno para el otro, por eso cada regla tiene además un límite diario por persona. Estos ajustes regulan esas comprobaciones.',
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
        'two-person-rule-helper-text'   => 'Una factura pagada puntúa solo si el vendedor no registró él mismo más de la mitad del dinero pagado en ella. El dinero conciliado desde un extracto bancario cuenta como registrado por otra persona. Un pedido de venta siempre necesita que su primera factura la publique alguien distinto del vendedor, diga lo que diga este interruptor, y una oportunidad solo puntúa a través de un pedido así. Los límites diarios se aplican en ambos casos.',
        'self-made-delay'               => 'Espera para el trabajo asignado por otra persona (minutos)',
        'self-made-delay-helper-text'   => 'Una tarea o actividad puntúa solo si otra persona la creó para la persona, y solo cuando ya existe desde hace este tiempo; en una tarea, la persona también debe llevar este tiempo en ella, y la tarea no puntúa si su fecha límite más temprana la puso la propia persona o se puso menos de este tiempo antes de terminarla. Las tareas y actividades que cada uno crea para sí mismo nunca puntúan; marcarla como una de sus tres cosas de hoy sigue manteniendo su cadena.',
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
