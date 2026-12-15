<?php

return [
    'title' => 'Gérer la facture client',

    'form' => [
        'cash-rounding' => [
            'label'       => 'Arrondi de caisse',
            'helper-text' => 'Spécifiez la plus petite dénomination de la devise acceptée pour les paiements en espèces.',
        ],

        'incoterm' => [
            'label' => 'Incoterm par défaut',
        ],

        'lock-date' => [
            'label'       => 'Verrouiller les écritures jusqu\'au',
            'helper-text' => 'Les écritures datées de ce jour ou avant ne peuvent plus être comptabilisées, remises en brouillon ni annulées. Laissez vide pour ne rien verrouiller.',
        ],
    ],
];
