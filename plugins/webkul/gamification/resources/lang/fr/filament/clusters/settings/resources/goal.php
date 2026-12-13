<?php

return [
    'title'      => 'Objectif d\'équipe',
    'navigation' => [
        'title' => 'Objectifs d\'équipe',
        'group' => 'Points et objectifs',
    ],
    'form'       => [
        'title'              => 'Nom de l\'objectif',
        'metric'             => 'Ce qui est compté',
        'locked-helper-text' => 'Ce qui est compté, la cible et le premier jour ne peuvent plus être modifiés une fois l\'objectif commencé.',
        'target'             => 'Cible',
        'team'               => 'Équipe commerciale',
        'team-placeholder'   => 'Toute l\'entreprise',
        'team-helper-text'   => 'Laissez vide pour en faire un objectif pour tous.',
        'starts-on'          => 'Premier jour',
        'ends-on'            => 'Dernier jour',
    ],
    'table'      => [
        'columns'  => [
            'title'     => 'Objectif',
            'metric'    => 'Ce qui est compté',
            'team'      => 'Équipe',
            'progress'  => 'Jusqu\'ici',
            'starts-on' => 'Premier jour',
            'ends-on'   => 'Dernier jour',
        ],
        'progress' => ':value sur :target (:percent %)',
        'empty'    => [
            'heading'     => 'Pas encore d\'objectif d\'équipe',
            'description' => 'Définissez un objectif que toute l\'équipe fait avancer ensemble. Il apparaît sur la page Aujourd\'hui de chacun.',
        ],
    ],
    'actions'    => [
        'create' => 'Nouvel objectif d\'équipe',
    ],
];
