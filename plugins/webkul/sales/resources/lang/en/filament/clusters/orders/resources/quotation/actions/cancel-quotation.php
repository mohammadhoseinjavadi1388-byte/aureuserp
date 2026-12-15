<?php

return [
    'title'       => 'Cancel Quotation',
    'order-title' => 'Cancel Order',

    'modal' => [
        'heading'           => 'Cancel Quotation',
        'description'       => 'Are you sure you want to cancel this Quotation?',
        'order-heading'     => 'Cancel Order',
        'order-description' => 'Are you sure you want to cancel this order?',
    ],

    'footer-actions' => [
        'send-and-cancel' => [
            'title' => 'Send & Cancel',

            'notification' => [
                'cancelled' => [
                    'title' => 'Quotation cancelled',
                    'body'  => 'Quotation has been cancelled and email has been sent successfully.',
                ],

                'email-failed' => [
                    'title' => 'Quotation cancelled, e-mail not sent',
                    'body'  => 'The quotation has been cancelled, but the e-mail could not be sent: :reason',
                ],
            ],
        ],

        'cancel' => [
            'title' => 'Cancel',

            'notification' => [
                'cancelled' => [
                    'title' => 'Quotation cancelled',
                    'body'  => 'Quotation has been cancelled successfully.',
                ],
            ],
        ],

        'close' => [
            'title' => 'Close',
        ],
    ],

    'form' => [
        'fields' => [
            'partner'             => 'Partner',
            'subject'             => 'Subject',
            'subject-placeholder' => 'Subject',
            'subject-default'     => 'Quotation :name has been cancelled for Sales Order #:id',
            'description'         => 'Description',
            'description-default' => 'Dear <b>:partner_name</b>, <br/><br/>We would like to inform you that your Sales Order <b>:name</b> has been cancelled. As a result, no further charges will apply to this order. If a refund is required, it will be processed at the earliest convenience.<br/><br/>Should you have any questions or require further assistance, please feel free to reach out to us.',
        ],
    ],
];
