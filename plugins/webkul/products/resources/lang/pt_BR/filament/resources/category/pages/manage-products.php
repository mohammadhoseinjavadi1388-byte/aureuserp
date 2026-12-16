<?php

return [
    'title'              => 'Produtos',
    'model-label'        => 'produto',
    'plural-model-label' => 'produtos',

    'table' => [
        'header-actions' => [
            'create' => [
                'label' => 'Adicionar produto',

                'notification' => [
                    'title' => 'Produto criado',
                    'body'  => 'O produto foi criado com sucesso.',
                ],
            ],
        ],
    ],
];
