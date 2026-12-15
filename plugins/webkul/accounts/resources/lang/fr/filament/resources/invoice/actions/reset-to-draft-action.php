<?php

return [
    'title' => 'Remettre en brouillon',

    'notification' => [
        'success' => [
            'title' => [
                'invoice'     => 'Facture remise en brouillon',
                'bill'        => 'Facture fournisseur remise en brouillon',
                'credit-note' => 'Avoir remis en brouillon',
                'refund'      => 'Avoir fournisseur remis en brouillon',
                'entry'       => 'Écriture comptable remise en brouillon',
            ],
        ],
    ],

    'validation' => [
        'notification' => [
            'error' => [
                'invalid-state' => [
                    'title' => 'État de l\'écriture comptable invalide',
                    'body'  => 'Seules les écritures comptables comptabilisées ou annulées peuvent être remises en brouillon.',
                ],
            ],
        ],
    ],
];
