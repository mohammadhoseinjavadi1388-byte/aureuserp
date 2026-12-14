<?php

return [
    'title' => 'دفع',

    'form' => [
        'fields' => [
            'journal'                => 'دفتر اليومية',
            'amount'                 => 'المبلغ',
            'currency'               => 'العملة',
            'payment-method-line'    => 'بند طريقة الدفع',
            'payment-date'           => 'تاريخ الدفع',
            'recipient-bank-account' => 'الحساب البنكي للمستلم',
            'communication'          => 'البيان',
        ],

        'actions' => [
            'installments' => 'الدفع على أقساط',
            'full-amount'  => 'دفع المبلغ كاملاً',
        ],
    ],

    'notifications' => [
        'payment-failed' => [
            'title' => 'فشلت عملية الدفع',
        ],
    ],
];
