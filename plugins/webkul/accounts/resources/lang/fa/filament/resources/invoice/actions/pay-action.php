<?php

return [
    'title' => 'پرداخت',

    'form' => [
        'fields' => [
            'journal'                => 'دفتر روزنامه',
            'amount'                 => 'مبلغ',
            'currency'               => 'ارز',
            'payment-method-line'    => 'ردیف روش پرداخت',
            'payment-date'           => 'تاریخ پرداخت',
            'recipient-bank-account' => 'حساب بانکی گیرنده',
            'communication'          => 'شرح پرداخت',
        ],

        'actions' => [
            'installments' => 'پرداخت قسطی',
            'full-amount'  => 'پرداخت کل مبلغ',
        ],
    ],

    'notifications' => [
        'payment-failed' => [
            'title' => 'پرداخت ناموفق بود',
        ],

        'payment-registered' => [
            'title' => 'پرداخت ثبت شد',
            'body'  => 'پرداخت :amount برای :name ثبت شد.',
        ],
    ],
];
