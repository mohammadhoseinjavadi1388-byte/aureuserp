<?php

return [
    'title' => 'Reset To Draft',

    'notification' => [
        'success' => [
            'title' => [
                'invoice'     => 'Invoice reset to draft',
                'bill'        => 'Bill reset to draft',
                'credit-note' => 'Credit note reset to draft',
                'refund'      => 'Refund reset to draft',
                'entry'       => 'Journal entry reset to draft',
            ],
        ],
    ],

    'validation' => [
        'notification' => [
            'error' => [
                'invalid-state' => [
                    'title' => 'Journal Entry State Invalid',
                    'body'  => 'Only posted or cancelled journal entries can be reset to draft.',
                ],
            ],
        ],
    ],
];
