<?php

return [
    'title'        => 'إرسال بالبريد الإلكتروني',
    'resend-title' => 'إعادة الإرسال بالبريد الإلكتروني',
    'quotation'    => 'عرض السعر',
    'quotations'   => 'عروض الأسعار',

    'modal' => [
        'heading' => 'إرسال عرض السعر بالبريد الإلكتروني',
        'submit'  => 'إرسال',
    ],

    'form' => [
        'fields' => [
            'partners'              => 'المستلمون',
            'subject'               => 'الموضوع',
            'description'           => 'الوصف',
            'attachment'            => 'المرفق',
            'attach-quotation'      => 'إرفاق ملف PDF لعرض السعر (:file)',
            'attach-quotation-help' => 'يُنشأ ملف PDF من عرض السعر كما هو لحظة الإرسال.',
            'extra-attachment'      => 'مرفق آخر',
        ],

        'defaults' => [
            'subject'     => 'عرض سعر :partner (المرجع :name)',
            'description' => 'مرحبًا،<br/><br/>عرض السعر <strong>:name</strong> بمبلغ <strong>:amount</strong> جاهز للمراجعة.<br/><br/>إذا كانت لديك أي أسئلة أو احتجت إلى مساعدة، فلا تتردد في التواصل معنا.',
        ],
    ],

    'actions' => [
        'notification' => [
            'email' => [
                'no_recipients' => [
                    'title' => 'لم يتم تحديد مستلمين',
                    'body'  => 'يرجى تحديد مستلم واحد على الأقل لإرسال عروض الأسعار إليه.',
                ],

                'all_success' => [
                    'title' => 'تم إرسال عروض الأسعار!',
                    'body'  => 'تم تسليم :plural الخاصة بك بنجاح إلى: :recipients',
                ],

                'all_failed' => [
                    'title' => 'تعذر إرسال عروض الأسعار',
                    'body'  => 'واجهتنا مشاكل في إرسال عروض الأسعار: :failures',
                ],

                'partial_success' => [
                    'title'       => 'تم إرسال بعض عروض الأسعار',
                    'sent_part'   => 'تم التسليم بنجاح إلى: :recipients',
                    'failed_part' => 'تعذر التسليم إلى: :failures',
                ],

                'failure_item' => ':partner (:reason)',

                'failure-reasons' => [
                    'no-email-address' => 'لا يوجد عنوان بريد إلكتروني',
                    'service-error'    => 'خطأ في خدمة البريد الإلكتروني: :message',
                ],
            ],
        ],
    ],

];
