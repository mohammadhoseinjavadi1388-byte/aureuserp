<?php

return [
    'title' => 'Redefinir para rascunho',

    'notification' => [
        'success' => [
            'title' => [
                'invoice'     => 'Fatura redefinida para rascunho',
                'bill'        => 'Fatura de fornecedor redefinida para rascunho',
                'credit-note' => 'Nota de crédito redefinida para rascunho',
                'refund'      => 'Nota de crédito de fornecedor redefinida para rascunho',
                'entry'       => 'Lançamento contábil redefinido para rascunho',
            ],
        ],
    ],

    'validation' => [
        'notification' => [
            'error' => [
                'invalid-state' => [
                    'title' => 'Estado do lançamento contábil inválido',
                    'body'  => 'Somente lançamentos contábeis publicados ou cancelados podem ser redefinidos para rascunho.',
                ],
            ],
        ],
    ],
];
