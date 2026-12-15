<?php

return [
    'model-label'        => 'شروط الدفع',
    'plural-model-label' => 'شروط الدفع',

    'form' => [
        'sections' => [
            'fields' => [
                'payment-term'         => 'شرط الدفع',
                'company'              => 'الشركة',
                'company-placeholder'  => 'كل الشركات',
                'early-discount'       => 'خصم السداد المبكر',
                'discount-percentage'  => 'نسبة الخصم',
                'discount-days'        => 'أيام الخصم',
                'discount-days-prefix' => 'إذا تم الدفع خلال',
                'discount-days-suffix' => 'أيام',
                'reduced-tax'          => 'ضريبة مخفضة',
                'note'                 => 'ملاحظة',
                'status'               => 'الحالة',
            ],
        ],

        'tabs' => [
            'due-terms' => [
                'title' => 'شروط الاستحقاق',

                'repeater' => [
                    'due-terms' => [
                        'fields' => [
                            'value'                  => 'النوع',
                            'due'                    => 'النسبة أو المبلغ',
                            'delay-type'             => 'نوع التأخير',
                            'days-on-the-next-month' => 'أيام في الشهر التالي',
                            'days'                   => 'عدد الأيام',
                        ],
                    ],
                ],

                'preview' => [
                    'label'                 => 'معاينة شرط الدفع',
                    'example'               => 'فاتورة نموذجية بمبلغ :amount بتاريخ :date',
                    'title'                 => 'معاينة شروط الدفع',
                    'installment'           => 'قسط بقيمة :amount يستحق في :date',
                    'percent-total-warning' => 'مجموع سطور النسبة المئوية :total%. يجب أن يكون المجموع 100%.',
                    'exceeds-total-warning' => 'السطور السابقة تتجاوز إجمالي الفاتورة، لذا سيكون القسط الأخير سالبًا.',
                ],
            ],
        ],
    ],

    'table' => [
        'columns' => [
            'payment-term' => 'شرط الدفع',
            'company'      => 'الشركة',
            'created-at'   => 'تاريخ الإنشاء',
            'updated-at'   => 'تاريخ التحديث',
        ],

        'groups' => [
            'company-name'        => 'اسم الشركة',
            'discount-days'       => 'أيام الخصم',
            'early-pay-discount'  => 'خصم السداد المبكر',
            'payment-term'        => 'شرط الدفع',
            'display-on-invoice'  => 'عرض على الفاتورة',
            'early-discount'      => 'الخصم المبكر',
            'discount-percentage' => 'نسبة الخصم',
        ],

        'actions' => [
            'restore' => [
                'notification' => [
                    'title' => 'تم استعادة شرط الدفع',
                    'body'  => 'تم استعادة شرط الدفع بنجاح.',
                ],
            ],

            'delete' => [
                'notification' => [
                    'title' => 'تم حذف شرط الدفع',
                    'body'  => 'تم حذف شرط الدفع بنجاح.',
                ],
            ],

            'force-delete' => [
                'notification' => [
                    'success' => [
                        'title' => 'تم الحذف النهائي لشرط الدفع',
                        'body'  => 'تم الحذف النهائي لشرط الدفع بنجاح.',
                    ],

                    'error' => [
                        'title' => 'فشل الحذف النهائي لشرط الدفع',
                        'body'  => 'لا يمكن حذف شرط الدفع نهائياً لأنه مرتبط بقيود يومية.',
                    ],
                ],
            ],
        ],

        'bulk-actions' => [
            'restore' => [
                'notification' => [
                    'title' => 'تم استعادة شروط الدفع',
                    'body'  => 'تم استعادة شروط الدفع بنجاح.',
                ],
            ],

            'delete' => [
                'notification' => [
                    'title' => 'تم حذف شروط الدفع',
                    'body'  => 'تم حذف شروط الدفع بنجاح.',
                ],
            ],

            'force-delete' => [
                'notification' => [
                    'success' => [
                        'title' => 'تم الحذف النهائي لشروط الدفع',
                        'body'  => 'تم الحذف النهائي لشروط الدفع بنجاح.',
                    ],

                    'error' => [
                        'title' => 'فشل الحذف النهائي لشروط الدفع',
                        'body'  => 'لا يمكن حذف شروط الدفع نهائياً لأنها مرتبطة بقيود يومية.',
                    ],
                ],
            ],
        ],
    ],

    'infolist' => [
        'sections' => [
            'entries' => [
                'payment-term'         => 'شرط الدفع',
                'early-discount'       => 'خصم السداد المبكر',
                'discount-percentage'  => 'نسبة الخصم',
                'discount-days-prefix' => 'إذا تم الدفع خلال',
                'discount-days-suffix' => 'أيام',
                'reduced-tax'          => 'ضريبة مخفضة',
                'note'                 => 'ملاحظة',
                'status'               => 'الحالة',
            ],
        ],

        'tabs' => [
            'due-terms' => [
                'title' => 'شروط الاستحقاق',

                'repeater' => [
                    'due-terms' => [
                        'entries' => [
                            'value'                  => 'النوع',
                            'due'                    => 'النسبة أو المبلغ',
                            'delay-type'             => 'نوع التأخير',
                            'days-on-the-next-month' => 'أيام في الشهر التالي',
                            'days'                   => 'عدد الأيام',
                        ],
                    ],
                ],
            ],
        ],
    ],
];
