<?php

return [
    'model-label'        => 'الفاتورة',
    'plural-model-label' => 'الفواتير',

    'title' => 'فاتورة',

    'navigation' => [
        'title' => 'الفواتير',
        'group' => 'الفواتير',
    ],

    'global-search' => [
        'customer' => 'العميل',
        'date'     => 'التاريخ',
        'due-date' => 'تاريخ الاستحقاق',
    ],

    'form' => [
        'section' => [
            'general' => [
                'title'  => 'عام',

                'fields' => [
                    'customer-invoice'   => 'فاتورة العميل',
                    'customer'           => 'العميل',
                    'invoice-date'       => 'تاريخ الفاتورة',
                    'due-date'           => 'تاريخ الاستحقاق',
                    'due-date-from-term' => 'يُحسب من شروط الدفع عند الحفظ',
                    'payment-term'       => 'شروط الدفع',
                    'journal'            => 'دفتر اليومية',
                    'currency'           => 'العملة',
                ],
            ],
        ],

        'tabs' => [
            'invoice-lines' => [
                'title' => 'بنود الفاتورة',

                'repeater' => [
                    'products' => [
                        'title'       => 'المنتجات',
                        'add-product' => 'إضافة منتج',

                        'columns' => [
                            'product'             => 'المنتج',
                            'quantity'            => 'الكمية',
                            'unit'                => 'الوحدة',
                            'taxes'               => 'الضرائب',
                            'discount-percentage' => 'الخصم (%)',
                            'unit-price'          => 'سعر الوحدة',
                            'sub-total'           => 'المجموع الفرعي',
                        ],

                        'fields' => [
                            'product'             => 'المنتج',
                            'quantity'            => 'الكمية',
                            'unit'                => 'الوحدة',
                            'taxes'               => 'الضرائب',
                            'discount-percentage' => 'الخصم (%)',
                            'unit-price'          => 'سعر الوحدة',
                            'sub-total'           => 'المجموع الفرعي',
                        ],
                    ],
                ],
            ],

            'other-information' => [
                'title'    => 'معلومات أخرى',

                'fieldset' => [
                    'invoice' => [
                        'title'  => 'الفاتورة',

                        'fields' => [
                            'customer-reference' => 'مرجع العميل',
                            'sales-person'       => 'مندوب المبيعات',
                            'payment-reference'  => 'مرجع الدفع',
                            'recipient-bank'     => 'بنك المستلم',
                            'delivery-date'      => 'تاريخ التسليم',
                        ],
                    ],

                    'accounting' => [
                        'title' => 'المحاسبة',

                        'fields' => [
                            'company'                 => 'الشركة',
                            'incoterm'                => 'شروط التجارة',
                            'incoterm-location'       => 'موقع شروط التجارة',
                            'fiscal-position'         => 'الموقف المالي',
                            'fiscal-position-tooltip' => 'تُستخدم المواقف المالية لتعديل الضرائب والحسابات بناءً على موقع العميل.',
                            'cash-rounding'           => 'طريقة التقريب النقدي',
                            'cash-rounding-tooltip'   => 'تحدد أصغر وحدة نقدية قابلة للدفع من العملة.',
                            'payment-method'          => 'طريقة الدفع',
                            'auto-post'               => 'ترحيل تلقائي',
                            'checked'                 => 'تم التحقق',
                        ],
                    ],
                ],
            ],

            'term-and-conditions' => [
                'title' => 'الشروط والأحكام',
            ],
        ],
    ],

    'table' => [
        'total'   => 'الإجمالي',
        'columns' => [
            'number'           => 'الرقم',
            'state'            => 'الحالة',
            'created-by'       => 'أنشئ بواسطة',
            'customer'         => 'العميل',
            'invoice-date'     => 'تاريخ الفاتورة',
            'checked'          => 'تم التحقق',
            'accounting-date'  => 'تاريخ المحاسبة',
            'due-date'         => 'تاريخ الاستحقاق',
            'source-document'  => 'المستند المصدر',
            'reference'        => 'المرجع',
            'sales-person'     => 'مندوب المبيعات',
            'tax-excluded'     => 'بدون ضريبة',
            'tax'              => 'الضريبة',
            'total'            => 'الإجمالي',
            'amount-due'       => 'المبلغ المستحق',
            'invoice-currency' => 'عملة الفاتورة',
            'due-today'        => 'اليوم',
        ],

        'summarizers' => [
            'total' => 'الإجمالي',
        ],

        'groups' => [
            'name'                         => 'الاسم',
            'invoice-partner-display-name' => 'اسم شريك الفاتورة',
            'invoice-date'                 => 'تاريخ الفاتورة',
            'checked'                      => 'تم التحقق',
            'date'                         => 'التاريخ',
            'invoice-due-date'             => 'تاريخ استحقاق الفاتورة',
            'invoice-origin'               => 'مصدر الفاتورة',
            'sales-person'                 => 'مندوب المبيعات',
            'currency'                     => 'العملة',
            'created-at'                   => 'تاريخ الإنشاء',
            'updated-at'                   => 'تاريخ التحديث',
        ],

        'filters' => [
            'number'                       => 'الرقم',
            'invoice-partner-display-name' => 'اسم شريك الفاتورة',
            'invoice-date'                 => 'تاريخ الفاتورة',
            'invoice-due-date'             => 'تاريخ استحقاق الفاتورة',
            'invoice-origin'               => 'مصدر الفاتورة',
            'reference'                    => 'المرجع',
            'payment-reference'            => 'مرجع الدفع',
            'narration'                    => 'البيان',
            'partner'                      => 'الشريك',
            'journal'                      => 'دفتر اليومية',
            'fiscal-position'              => 'الموقف المالي',
            'currency'                     => 'العملة',
            'company'                      => 'الشركة',
            'date'                         => 'تاريخ المحاسبة',
            'delivery-date'                => 'تاريخ التسليم',
            'amount-untaxed'               => 'المبلغ بدون ضريبة',
            'amount-tax'                   => 'مبلغ الضريبة',
            'amount-total'                 => 'المبلغ الإجمالي',
            'amount-residual'              => 'المبلغ المستحق',
            'checked'                      => 'تم التحقق',
            'posted-before'                => 'مُرحّل قبل',
            'is-move-sent'                 => 'تم الإرسال',
            'created-at'                   => 'تاريخ الإنشاء',
            'updated-at'                   => 'تاريخ التحديث',
        ],

        'actions' => [
            'delete' => [
                'notification' => [
                    'title' => 'تم حذف الفاتورة',
                    'body'  => 'تم حذف الفاتورة بنجاح.',
                ],
            ],
        ],

        'bulk-actions' => [
            'delete' => [
                'notification' => [
                    'title' => 'تم حذف الفواتير',
                    'body'  => 'تم حذف الفواتير بنجاح.',
                ],
            ],
        ],

        'toolbar-actions' => [
            'export' => [
                'label' => 'تصدير',
            ],
        ],
    ],

    'infolist' => [
        'section' => [
            'general' => [
                'title'   => 'عام',
                'entries' => [
                    'customer-invoice'       => 'فاتورة العميل',
                    'payment-state'          => 'حالة الدفع',
                    'customer'               => 'العميل',
                    'invoice-date'           => 'تاريخ الفاتورة',
                    'due-date'               => 'تاريخ الاستحقاق',
                    'payment-term'           => 'شروط الدفع',
                    'journal'                => 'دفتر اليومية',
                    'currency'               => 'العملة',
                    'source-document'        => 'المستند المصدر',
                    'original-invoice'       => 'الفاتورة الأصلية',
                    'credit-notes'           => 'الإشعارات الدائنة',
                    'credit-note-with-state' => ':name (:state)',
                ],
            ],

            'installments' => [
                'title'   => 'الأقساط',
                'entries' => [
                    'due-date' => 'تاريخ الاستحقاق',
                    'amount'   => 'المبلغ',
                ],
            ],
        ],

        'tabs' => [
            'invoice-lines' => [
                'title' => 'بنود الفاتورة',

                'repeater' => [
                    'products' => [
                        'entries' => [
                            'product'             => 'المنتج',
                            'quantity'            => 'الكمية',
                            'unit'                => 'وحدة القياس',
                            'taxes'               => 'الضرائب',
                            'discount-percentage' => 'الخصم (%)',
                            'unit-price'          => 'سعر الوحدة',
                            'sub-total'           => 'المجموع الفرعي',
                            'total'               => 'الإجمالي',
                        ],
                    ],
                ],
            ],

            'other-information' => [
                'title'    => 'معلومات أخرى',

                'fieldset' => [
                    'invoice' => [
                        'title'   => 'الفاتورة',

                        'entries' => [
                            'customer-reference' => 'مرجع العميل',
                            'sales-person'       => 'مندوب المبيعات',
                            'payment-reference'  => 'مرجع الدفع',
                            'recipient-bank'     => 'بنك المستلم',
                            'delivery-date'      => 'تاريخ التسليم',
                        ],
                    ],

                    'accounting' => [
                        'title' => 'المحاسبة',

                        'entries' => [
                            'company'           => 'الشركة',
                            'incoterm'          => 'شروط التجارة',
                            'incoterm-location' => 'موقع شروط التجارة',
                            'payment-method'    => 'طريقة الدفع',
                            'cash-rounding'     => 'طريقة التقريب النقدي',
                            'fiscal-position'   => 'الموقف المالي',
                            'auto-post'         => 'ترحيل تلقائي',
                            'checked'           => 'تم التحقق',
                        ],
                    ],
                ],
            ],

            'term-and-conditions' => [
                'title' => 'الشروط والأحكام',
            ],

            'journal-items' => [
                'title' => 'بنود اليومية',

                'repeater' => [
                    'entries' => [
                        'account'  => 'الحساب',
                        'partner'  => 'الشريك',
                        'label'    => 'التسمية',
                        'currency' => 'العملة',
                        'due-date' => 'تاريخ الاستحقاق',
                        'taxes'    => 'الضرائب',
                        'debit'    => 'مدين',
                        'credit'   => 'دائن',
                    ],
                ],
            ],
        ],
    ],

    'summary' => [
        'paid-on'             => 'دُفع في :date',
        'amount-due'          => 'المبلغ المستحق',
        'outstanding-credits' => 'أرصدة دائنة مستحقة',
        'outstanding-debits'  => 'أرصدة مدينة مستحقة',
        'less-payment'        => 'ناقص المدفوعات',

        'actions' => [
            'reconcile' => [
                'label' => 'إضافة',
            ],

            'unreconcile' => [
                'label' => 'إلغاء الربط',
            ],
        ],
    ],

];
