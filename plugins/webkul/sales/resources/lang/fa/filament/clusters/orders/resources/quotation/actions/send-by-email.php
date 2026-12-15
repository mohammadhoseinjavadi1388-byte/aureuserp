<?php

return [
    'title'        => 'ارسال با ایمیل',
    'resend-title' => 'ارسال مجدد با ایمیل',
    'quotation'    => 'پیش‌فاکتور',
    'quotations'   => 'پیش‌فاکتورها',

    'modal' => [
        'heading' => 'ارسال پیش‌فاکتور با ایمیل',
        'submit'  => 'ارسال',
    ],

    'form' => [
        'fields' => [
            'partners'              => 'گیرندگان',
            'subject'               => 'موضوع',
            'description'           => 'توضیحات',
            'attachment'            => 'پیوست',
            'attach-quotation'      => 'پیوست PDF پیش‌فاکتور (:file)',
            'attach-quotation-help' => 'فایل PDF هنگام ارسال از آخرین وضعیت پیش‌فاکتور ساخته می‌شود.',
            'extra-attachment'      => 'پیوست دیگر',
        ],

        'defaults' => [
            'subject'     => 'پیش‌فاکتور :partner (مرجع :name)',
            'description' => 'با سلام،<br/><br/>پیش‌فاکتور شما به شماره <strong>:name</strong> و به مبلغ <strong>:amount</strong> آماده بررسی است.<br/><br/>در صورت داشتن هرگونه پرسش یا نیاز به راهنمایی، با ما در تماس باشید.',
        ],
    ],

    'actions' => [
        'notification' => [
            'email' => [
                'no_recipients' => [
                    'title' => 'گیرنده‌ای انتخاب نشده است',
                    'body'  => 'لطفاً برای ارسال پیش‌فاکتورها دست‌کم یک گیرنده انتخاب کنید.',
                ],

                'all_success' => [
                    'title' => 'پیش‌فاکتورها ارسال شدند!',
                    'body'  => ':plural با موفقیت برای این گیرندگان ارسال شد: :recipients',
                ],

                'all_failed' => [
                    'title' => 'ارسال پیش‌فاکتورها ممکن نشد',
                    'body'  => 'هنگام ارسال پیش‌فاکتورهای شما مشکلاتی پیش آمد: :failures',
                ],

                'partial_success' => [
                    'title'       => 'برخی پیش‌فاکتورها ارسال شدند',
                    'sent_part'   => 'با موفقیت برای این گیرندگان ارسال شد: :recipients',
                    'failed_part' => 'ارسال برای این گیرندگان ناموفق بود: :failures',
                ],

                'failure_item' => ':partner (:reason)',

                'failure-reasons' => [
                    'no-email-address' => 'نشانی ایمیل ثبت نشده است',
                    'service-error'    => 'خطای سرویس ایمیل: :message',
                ],
            ],
        ],
    ],

];
