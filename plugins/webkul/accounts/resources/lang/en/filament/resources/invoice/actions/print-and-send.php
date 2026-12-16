<?php

return [
    'title' => 'Print & Send',

    'modal' => [
        'title' => 'Preview Invoice',

        'form' => [
            'partners'    => 'Customer',
            'subject'     => 'Subject',
            'description' => 'Description',
            'files'       => 'Attachment',
        ],

        'action' => [
            'submit' => [
                'title' => 'Send',
            ],
        ],

        'notification' => [
            'invoice-sent' => [
                'title' => 'Invoice Sent',
                'body'  => 'Invoice has been sent successfully.',
            ],
        ],
    ],

    'email' => [
        'subject'   => ':partner Invoice (Ref :name)',
        'greeting'  => 'Dear :partner,',
        'body'      => 'Your invoice :name from :company for :amount is now available. Kindly arrange payment at your earliest convenience.',
        'bank'      => 'When making the payment, please reference :name for account :bank.',
        'reference' => 'When making the payment, please reference :name.',
        'questions' => 'If you have any questions, feel free to reach out.',
        'regards'   => 'Best regards,',
    ],
];
