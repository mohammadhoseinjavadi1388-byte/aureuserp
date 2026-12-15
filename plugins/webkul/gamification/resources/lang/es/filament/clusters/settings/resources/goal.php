<?php

return [
    'title'      => 'Objetivo del equipo',
    'navigation' => [
        'title' => 'Objetivos del equipo',
        'group' => 'Puntos y objetivos',
    ],
    'form'       => [
        'title'              => 'Nombre del objetivo',
        'metric'             => 'Qué se cuenta',
        'metric-helper-text' => 'Un resultado que se deshace más tarde sale del objetivo en el que se contó, aunque ese objetivo ya haya terminado. No se cuenta un pago que no dio puntos porque lo registró el propio vendedor. Mientras menos de :count personas tengan parte en el objetivo, la página Hoy muestra solo el porcentaje.',
        'locked-helper-text' => 'Lo que se cuenta, la meta y el primer día no se pueden cambiar una vez iniciado el objetivo.',
        'target'             => 'Meta',
        'team'               => 'Equipo de ventas',
        'team-placeholder'   => 'Toda la empresa',
        'team-helper-text'   => 'Déjalo vacío para que sea un objetivo de toda la empresa. El objetivo pertenece a la empresa en la que trabajas al crearlo, o a la empresa de su equipo.',
        'starts-on'          => 'Primer día',
        'ends-on'            => 'Último día',
        'overlap'            => 'Estos días se solapan con el objetivo «:title». La página Hoy muestra un solo objetivo a la vez por equipo, o para toda la empresa, así que cambia los días o termina primero ese objetivo.',
    ],
    'table'      => [
        'columns'  => [
            'title'     => 'Objetivo',
            'metric'    => 'Qué se cuenta',
            'team'      => 'Equipo',
            'company'   => 'Empresa',
            'progress'  => 'Hasta ahora',
            'starts-on' => 'Primer día',
            'ends-on'   => 'Último día',
        ],
        'progress' => ':value de :target (:percent %)',
        'empty'    => [
            'heading'     => 'Aún no hay objetivo de equipo',
            'description' => 'Fija un objetivo que todo el equipo pueda mover junto. Aparece en la página Hoy de todos.',
        ],
    ],
    'actions'    => [
        'create' => 'Nuevo objetivo de equipo',
    ],
];
