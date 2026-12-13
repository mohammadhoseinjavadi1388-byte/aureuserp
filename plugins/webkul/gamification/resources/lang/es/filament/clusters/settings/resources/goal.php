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
        'locked-helper-text' => 'Lo que se cuenta, la meta y el primer día no se pueden cambiar una vez iniciado el objetivo.',
        'target'             => 'Meta',
        'team'               => 'Equipo de ventas',
        'team-placeholder'   => 'Toda la empresa',
        'team-helper-text'   => 'Déjalo vacío para que sea un objetivo de todos.',
        'starts-on'          => 'Primer día',
        'ends-on'            => 'Último día',
    ],
    'table'      => [
        'columns'  => [
            'title'     => 'Objetivo',
            'metric'    => 'Qué se cuenta',
            'team'      => 'Equipo',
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
