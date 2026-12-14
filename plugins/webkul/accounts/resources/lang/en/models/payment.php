<?php

return [
    'title'          => 'Payment',

    'log-attributes' => [
        'date'              => 'Date',
        'payment-type'      => 'Payment Type',
        'partner-type'      => 'Partner Type',
        'memo'              => 'Memo',
        'payment-reference' => 'Payment Reference',
        'amount'            => 'Amount',
        'partner'           => 'Partner',
        'partner-bank'      => 'Partner Bank',
        'payment-method'    => 'Payment Method',
        'currency'          => 'Currency',
    ],

    'errors' => [
        'delete-not-allowed' => 'The payment :name cannot be deleted because it is already posted. Reset it to draft first.',
    ],
];
