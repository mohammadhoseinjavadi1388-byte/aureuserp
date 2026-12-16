<?php

return [
    'title' => 'Pagar',

    'form' => [
        'fields' => [
            'journal'                => 'Diario',
            'amount'                 => 'Importe',
            'currency'               => 'Moneda',
            'payment-method-line'    => 'Línea de método de pago',
            'payment-date'           => 'Fecha de pago',
            'recipient-bank-account' => 'Cuenta bancaria del destinatario',
            'communication'          => 'Nota',
        ],

        'actions' => [
            'installments' => 'Pagar a plazos',
            'full-amount'  => 'Pagar el importe total',
        ],
    ],

    'notifications' => [
        'payment-failed' => [
            'title' => 'Pago fallido',
        ],

        'payment-registered' => [
            'title' => 'Pago registrado',
            'body'  => 'Se registró un pago de :amount para :name.',
        ],
    ],
];
