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
        'metric-helper-text' => 'Un résultat annulé plus tard sort de l\'objectif dans lequel il a été compté, même si cet objectif est terminé. Un paiement qui n\'a pas donné de points parce que le vendeur l\'a enregistré lui-même n\'est pas compté. Tant que moins de :count personnes ont une part dans l\'objectif, la page Aujourd\'hui n\'affiche que le pourcentage.',
        'locked-helper-text' => 'Ce qui est compté, la cible et le premier jour ne peuvent plus être modifiés une fois l\'objectif commencé.',
        'target'             => 'Cible',
        'team'               => 'Équipe commerciale',
        'team-placeholder'   => 'Toute l\'entreprise',
        'team-helper-text'   => 'Laissez vide pour en faire un objectif pour toute l\'entreprise. L\'objectif appartient à l\'entreprise dans laquelle vous travaillez au moment de sa création, ou à celle de son équipe.',
        'starts-on'          => 'Premier jour',
        'ends-on'            => 'Dernier jour',
        'overlap'            => 'Ces jours chevauchent l\'objectif « :title ». La page Aujourd\'hui n\'affiche qu\'un objectif à la fois par équipe, ou pour toute l\'entreprise : changez les jours ou terminez d\'abord cet objectif.',
    ],
    'table'      => [
        'columns'  => [
            'title'     => 'Objectif',
            'metric'    => 'Ce qui est compté',
            'team'      => 'Équipe',
            'company'   => 'Entreprise',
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
