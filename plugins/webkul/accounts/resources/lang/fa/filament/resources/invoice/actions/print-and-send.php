<?php

return [
    'title' => 'چاپ و ارسال',

    'modal' => [
        'title' => 'پیش‌نمایش فاکتور',

        'form' => [
            'partners'    => 'مشتری',
            'subject'     => 'موضوع',
            'description' => 'توضیحات',
            'files'       => 'پیوست',
        ],

        'action' => [
            'submit' => [
                'title' => 'ارسال',
            ],
        ],

        'notification' => [
            'invoice-sent' => [
                'title' => 'فاکتور ارسال شد',
                'body'  => 'فاکتور با موفقیت ارسال شد.',
            ],
        ],
    ],

    'email' => [
        'subject'   => 'فاکتور :name برای :partner',
        'greeting'  => ':partner گرامی،',
        'body'      => 'فاکتور :name از :company به مبلغ :amount صادر شده است. لطفاً در نخستین فرصت آن را پرداخت کنید.',
        'bank'      => 'هنگام پرداخت، شماره :name را برای حساب :bank ذکر کنید.',
        'reference' => 'هنگام پرداخت، شماره :name را ذکر کنید.',
        'questions' => 'اگر پرسشی دارید، با ما در تماس باشید.',
        'regards'   => 'با احترام،',
    ],
];
