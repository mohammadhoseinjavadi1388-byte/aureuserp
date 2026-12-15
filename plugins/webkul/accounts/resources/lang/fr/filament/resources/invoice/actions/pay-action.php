<?php

return [
    'title' => 'Payer',

    'form' => [
        'fields' => [
            'journal'                => 'Journal',
            'amount'                 => 'Montant',
            'currency'               => 'Devise',
            'payment-method-line'    => 'Ligne de mode de paiement',
            'payment-date'           => 'Date de paiement',
            'recipient-bank-account' => 'Compte bancaire du bénéficiaire',
            'communication'          => 'Mémo',
        ],

        'actions' => [
            'installments' => 'Payer en plusieurs fois',
            'full-amount'  => 'Payer le montant total',
        ],
    ],

    'notifications' => [
        'payment-failed' => [
            'title' => 'Échec du paiement',
        ],

        'payment-registered' => [
            'title' => 'Paiement enregistré',
            'body'  => 'Un paiement de :amount a été enregistré pour :name.',
        ],
    ],
];
