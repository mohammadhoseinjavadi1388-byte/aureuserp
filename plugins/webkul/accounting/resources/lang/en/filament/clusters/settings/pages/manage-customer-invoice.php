<?php

return [
    'title' => 'Manage Customer Invoice',

    'form' => [
        'cash-rounding' => [
            'label'       => 'Cash Rounding',
            'helper-text' => 'Specify the lowest denomination of the currency accepted for cash payments.',
        ],

        'incoterm' => [
            'label' => 'Default Incoterm',
        ],

        'lock-date' => [
            'label'       => 'Lock entries up to',
            'helper-text' => 'Entries dated on or before this day can no longer be posted, reset to draft or cancelled. Leave empty to lock nothing.',
        ],
    ],
];
