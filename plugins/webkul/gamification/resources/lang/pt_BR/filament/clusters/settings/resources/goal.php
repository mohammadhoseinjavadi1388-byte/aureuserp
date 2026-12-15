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
        'metric-helper-text' => 'Um resultado desfeito mais tarde sai da meta em que foi contado, mesmo que essa meta já tenha terminado. Um pagamento que não rendeu pontos porque o próprio vendedor o registrou não é contado. Enquanto menos de :count pessoas tiverem parte na meta, a página Hoje mostra apenas a porcentagem.',
        'locked-helper-text' => 'O que é contado, o alvo e o primeiro dia não podem ser alterados depois que a meta começa.',
        'target'             => 'Alvo',
        'team'               => 'Equipe de vendas',
        'team-placeholder'   => 'Toda a empresa',
        'team-helper-text'   => 'Deixe vazio para que seja uma meta de toda a empresa. A meta pertence à empresa em que você está trabalhando ao criá-la, ou à empresa da equipe.',
        'starts-on'          => 'Primeiro dia',
        'ends-on'            => 'Último dia',
        'overlap'            => 'Estes dias se sobrepõem à meta «:title». A página Hoje mostra uma meta por vez para cada equipe, ou para a empresa inteira, então mude os dias ou encerre essa meta primeiro.',
    ],
    'table'      => [
        'columns'  => [
            'title'     => 'Meta',
            'metric'    => 'O que é contado',
            'team'      => 'Equipe',
            'company'   => 'Empresa',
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
