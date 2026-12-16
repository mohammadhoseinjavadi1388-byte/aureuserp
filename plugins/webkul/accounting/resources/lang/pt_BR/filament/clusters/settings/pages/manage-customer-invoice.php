<?php

return [
    'title' => 'Gerenciar fatura de cliente',

    'form' => [
        'cash-rounding' => [
            'label'       => 'Arredondamento de caixa',
            'helper-text' => 'Especifique a menor denominação da moeda aceita para pagamentos em dinheiro.',
        ],

        'incoterm' => [
            'label' => 'Incoterm padrão',
        ],

        'lock-date' => [
            'label'       => 'Bloquear lançamentos até',
            'helper-text' => 'Lançamentos com data igual ou anterior a este dia não podem mais ser lançados, voltar a rascunho nem ser cancelados. Deixe vazio para não bloquear nada.',
        ],
    ],
];
