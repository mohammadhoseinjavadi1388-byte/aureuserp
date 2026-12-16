<?php

return [
    'label' => 'Send PO By Email',

    'form' => [
        'fields' => [
            'to'      => 'To',
            'subject' => 'Subject',
            'message' => 'Message',
        ],

        'defaults' => [
            'subject'     => 'Purchase Order #:name',
            'greeting'    => 'Dear **:vendor**',
            'body'        => 'Here is in attachment a purchase order **:name** amounting to **:amount**.',
            'receipt'     => 'The receipt is expected for **:date**.',
            'acknowledge' => 'Could you please acknowledge the receipt of this order?',
            'regards'     => 'Best regards,',
        ],
    ],

    'action' => [
        'notification' => [
            'success' => [
                'title' => 'Email sent',
                'body'  => 'The email has been sent successfully.',
            ],

            'warning' => [
                'title' => 'Some emails were not sent',
                'body'  => 'Some vendors will not get the email because their email address is not available.',
            ],

            'danger' => [
                'title' => 'Email not sent',
                'body'  => 'Please add an email address to the selected vendors and try again.',
            ],
        ],
    ],
];
