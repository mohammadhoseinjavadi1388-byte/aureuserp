<?php

return [
    'title' => 'Pay',

    'form' => [
        'fields' => [
            'journal'                => 'Journal',
            'amount'                 => 'Amount',
            'currency'               => 'Currency',
            'payment-method-line'    => 'Payment Method Line',
            'payment-date'           => 'Payment Date',
            'recipient-bank-account' => 'Recipient Bank Account',
            'communication'          => 'Memo',
        ],

        'actions' => [
            'installments' => 'Pay in installments',
            'full-amount'  => 'Pay full amount',
        ],
    ],

    'notifications' => [
        'payment-failed' => [
            'title' => 'Payment Failed',
        ],

        'payment-registered' => [
            'title' => 'Payment registered',
            'body'  => 'A payment of :amount was registered for :name.',
        ],
    ],
];
