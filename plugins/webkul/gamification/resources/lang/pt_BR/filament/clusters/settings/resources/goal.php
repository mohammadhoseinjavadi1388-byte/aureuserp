<?php

return [
    'title'      => 'Meta da equipe',
    'navigation' => [
        'title' => 'Metas da equipe',
        'group' => 'Pontos e metas',
    ],
    'form'       => [
        'title'              => 'Nome da meta',
        'metric'             => 'O que é contado',
        'locked-helper-text' => 'O que é contado, o alvo e o primeiro dia não podem ser alterados depois que a meta começa.',
        'target'             => 'Alvo',
        'team'               => 'Equipe de vendas',
        'team-placeholder'   => 'Toda a empresa',
        'team-helper-text'   => 'Deixe vazio para que seja uma meta de todos.',
        'starts-on'          => 'Primeiro dia',
        'ends-on'            => 'Último dia',
    ],
    'table'      => [
        'columns'  => [
            'title'     => 'Meta',
            'metric'    => 'O que é contado',
            'team'      => 'Equipe',
            'progress'  => 'Até agora',
            'starts-on' => 'Primeiro dia',
            'ends-on'   => 'Último dia',
        ],
        'progress' => ':value de :target (:percent%)',
        'empty'    => [
            'heading'     => 'Ainda não há meta da equipe',
            'description' => 'Defina uma meta que toda a equipe possa mover junta. Ela aparece na página Hoje de todos.',
        ],
    ],
    'actions'    => [
        'create' => 'Nova meta da equipe',
    ],
];
