<?php

return [
    'title'        => 'Send By Email',
    'resend-title' => 'Re-Send By Email',
    'quotation'    => 'quotation',
    'quotations'   => 'quotations',

    'modal' => [
        'heading' => 'Send Quotation By Email',
        'submit'  => 'Send',
    ],

    'form' => [
        'fields' => [
            'partners'              => 'Recipients',
            'subject'               => 'Subject',
            'description'           => 'Description',
            'attachment'            => 'Attachment',
            'attach-quotation'      => 'Attach the quotation PDF (:file)',
            'attach-quotation-help' => 'The PDF is made from the quotation as it stands when you send it.',
            'extra-attachment'      => 'Other attachment',
        ],

        'defaults' => [
            'subject'     => ':partner Quotation (Ref :name)',
            'description' => 'Hello,<br/><br/>Your quotation <strong>:name</strong> amounting to <strong>:amount</strong> is ready for review.<br/><br/>Should you have any questions or require further assistance, please feel free to reach out to us.',
        ],
    ],

    'actions' => [
        'notification' => [
            'email' => [
                'no_recipients' => [
                    'title' => 'No Recipients Selected',
                    'body'  => 'Please select at least one recipient to send quotations to.',
                ],

                'all_success' => [
                    'title' => 'Quotations Sent!',
                    'body'  => 'Your :plural have been successfully delivered to: :recipients',
                ],

                'all_failed' => [
                    'title' => 'Unable to Send Quotations',
                    'body'  => 'We encountered issues sending your quotations: :failures',
                ],

                'partial_success' => [
                    'title'       => 'Some Quotations Sent',
                    'sent_part'   => 'Successfully delivered to: :recipients',
                    'failed_part' => 'Could not deliver to: :failures',
                ],

                'failure_item' => ':partner (:reason)',

                'failure-reasons' => [
                    'no-email-address' => 'No email address',
                    'service-error'    => 'Email service error: :message',
                ],
            ],
        ],
    ],

];
