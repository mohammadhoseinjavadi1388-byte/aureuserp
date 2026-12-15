<?php

return [
    'title' => 'Pagar',

    'form' => [
        'fields' => [
            'journal'                => 'Diário',
            'amount'                 => 'Valor',
            'currency'               => 'Moeda',
            'payment-method-line'    => 'Linha do método de pagamento',
            'payment-date'           => 'Data do pagamento',
            'recipient-bank-account' => 'Conta bancária do destinatário',
            'communication'          => 'Memorando',
        ],

        'actions' => [
            'installments' => 'Pagar em parcelas',
            'full-amount'  => 'Pagar o valor total',
        ],
    ],

    'notifications' => [
        'payment-failed' => [
            'title' => 'Falha no pagamento',
        ],

        'payment-registered' => [
            'title' => 'Pagamento registrado',
            'body'  => 'Um pagamento de :amount foi registrado para :name.',
        ],
    ],
];
