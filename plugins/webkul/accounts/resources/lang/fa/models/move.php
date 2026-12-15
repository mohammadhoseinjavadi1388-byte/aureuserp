<?php

return [
    'title'          => 'سند',

    'titles'         => [
        'invoice'     => 'فاکتور',
        'credit-note' => 'برگشت از فروش (اعلامیه بستانکار)',
        'bill'        => 'صورت‌حساب خرید',
        'refund'      => 'برگشت از خرید',
    ],

    'log-attributes' => [
        'name'                  => 'شماره مرجع فاکتور',
        'reference'             => 'مرجع',
        'date'                  => 'تاریخ فاکتور',
        'state'                 => 'وضعیت فاکتور',
        'move-type'             => 'نوع سند',
        'checked'               => 'بررسی‌شده',
        'payment-reference'     => 'مرجع پرداخت',
        'payment-state'         => 'وضعیت پرداخت',
        'amount-untaxed'        => 'جمع جزء',
        'invoice-source-email'  => 'ایمیل مبدأ',
        'is-move-sent'          => 'سند ارسال شده است',
        'invoice-origin'        => 'مبدأ فاکتور',
        'currency'              => 'ارز',
        'partner'               => 'طرف حساب',
        'partner-bank'          => 'بانک طرف حساب',
        'invoice-user'          => 'کاربر فاکتور',
        'fiscal-position'       => 'وضعیت مالیاتی',
        'invoice-payment-term'  => 'شرایط پرداخت فاکتور',
        'invoice-cash-rounding' => 'گرد کردن نقدی فاکتور',
    ],

    'partner-display-name' => [
        'created-by' => 'ثبت‌شده توسط :name',
    ],
];
