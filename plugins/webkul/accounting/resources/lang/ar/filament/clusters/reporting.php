<?php

return [
    'navigation' => [
        'title' => 'التقارير',
    ],
    'common' => [
        'from-to'                  => ':report - من :from إلى :to',
        'as-of'                    => ':report - حتى تاريخ :date',
        'expand-all'               => 'توسيع الكل',
        'collapse-all'             => 'طي الكل',
        'account'                  => 'الحساب',
        'date'                     => 'التاريخ',
        'communication'            => 'التواصل',
        'partner'                  => 'الشريك',
        'journal'                  => 'دفتر اليومية',
        'invoice-date'             => 'تاريخ الفاتورة',
        'due-date'                 => 'تاريخ الاستحقاق',
        'debit'                    => 'مدين',
        'credit'                   => 'دائن',
        'balance'                  => 'الرصيد',
        'total'                    => 'الإجمالي',
        'opening-balance'          => 'الرصيد الافتتاحي',
        'initial-balance'          => 'الرصيد الابتدائي',
        'end-balance'              => 'الرصيد النهائي',
        'not-due'                  => 'غير مستحق',
        'no-data'                  => 'لا توجد بيانات متاحة',
        'no-accounts-transactions' => 'لا توجد حسابات بها معاملات في هذه الفترة',
        'no-partners-transactions' => 'لا يوجد شركاء لديهم معاملات في هذه الفترة',
        'amount'                   => 'المبلغ',
        'net-profit'               => 'صافي الربح',
        'net-loss'                 => 'صافي الخسارة',
        'at-date'                  => 'في التاريخ',
        'older'                    => 'أقدم',
        'total-of'                 => 'إجمالي :report',
        'unposted-entries'         => 'توجد قيود يومية غير مرحّلة قبل هذه الفترة أو ضمنها.',
        'no-entries-found'         => 'لم يُعثر على ذمم للمعايير المحددة.',
        'period'                   => 'من :from إلى :to',
        'as-of-date'               => 'حتى تاريخ :date',
        'generated-on'             => 'أُنشئ في :date الساعة :time',
        'page'                     => 'صفحة',
        'consolidated'             => 'تقرير موحّد لـ :count شركات، معروض بعملة :currency.',
        'missing-rates'            => 'لم يُعثر على سعر صرف لـ :companies. أُدرجت مبالغها دون تحويل، لذا فإن الإجماليات أدناه غير موثوقة.',
        'list-separator'           => '، ',
    ],
    'pages' => [
        'balance-sheet' => [
            'navigation' => [
                'title' => 'الميزانية العمومية',
                'group' => 'تقارير البيانات المالية',
            ],
            'actions' => [
                'export-excel' => 'تصدير إلى إكسل',
                'export-pdf'   => 'تصدير إلى PDF',
            ],
            'filters' => [
                'date-range' => 'النطاق الزمني',
                'journals'   => 'دفاتر اليومية',
            ],
            'content' => [
                'sections' => [
                    'assets' => [
                        'title'       => 'الأصول',
                        'total-label' => 'إجمالي الأصول',
                        'subsections' => [
                            'current-assets' => [
                                'title'       => 'الأصول المتداولة',
                                'total-label' => 'إجمالي الأصول المتداولة',
                            ],
                            'fixed-assets' => [
                                'title'       => 'الأصول الثابتة',
                                'total-label' => 'إجمالي الأصول الثابتة',
                            ],
                            'non-current-assets' => [
                                'title'       => 'الأصول غير المتداولة',
                                'total-label' => 'إجمالي الأصول غير المتداولة',
                            ],
                        ],
                    ],
                    'liabilities' => [
                        'title'       => 'الالتزامات',
                        'total-label' => 'إجمالي الالتزامات',
                        'subsections' => [
                            'current-liabilities' => [
                                'title'       => 'الالتزامات المتداولة',
                                'total-label' => 'إجمالي الالتزامات المتداولة',
                            ],
                            'non-current-liabilities' => [
                                'title'       => 'الالتزامات غير المتداولة',
                                'total-label' => 'إجمالي الالتزامات غير المتداولة',
                            ],
                        ],
                    ],
                    'equity' => [
                        'title'       => 'حقوق الملكية',
                        'total-label' => 'إجمالي حقوق الملكية',
                        'subsections' => [
                            'unallocated-earnings' => [
                                'title'          => 'الأرباح غير المخصصة',
                                'current-year'   => 'الأرباح غير المخصصة للسنة الحالية',
                                'previous-years' => 'الأرباح غير المخصصة للسنوات السابقة',
                                'total-label'    => 'إجمالي الأرباح غير المخصصة',
                            ],
                            'retained-earnings' => [
                                'title'       => 'الأرباح المحتجزة',
                                'total-label' => 'إجمالي الأرباح المحتجزة',
                            ],
                        ],
                    ],
                ],
                'grand-total-label' => 'الالتزامات + حقوق الملكية',
            ],
        ],
        'profit-loss' => [
            'title'      => 'تقرير الأرباح والخسائر',
            'navigation' => [
                'title' => 'الأرباح والخسائر',
                'group' => 'تقارير البيانات المالية',
            ],
            'actions' => [
                'export-excel' => 'تصدير إلى إكسل',
                'export-pdf'   => 'تصدير إلى PDF',
            ],
            'filters' => [
                'date-range' => 'النطاق الزمني',
                'journals'   => 'دفاتر اليومية',
            ],
            'content' => [
                'sections' => [
                    'revenue' => [
                        'title'         => 'الإيرادات',
                        'total-label'   => 'إجمالي الإيرادات',
                        'empty-message' => 'لا توجد حسابات إيرادات بحركات خلال هذه الفترة',
                    ],
                    'expenses' => [
                        'title'         => 'المصروفات',
                        'total-label'   => 'إجمالي المصروفات',
                        'empty-message' => 'لا توجد حسابات مصروفات بحركات خلال هذه الفترة',
                    ],
                ],
            ],
        ],
        'general-ledger' => [
            'navigation' => [
                'title' => 'دفتر الأستاذ العام',
                'group' => 'تقارير التدقيق',
            ],
            'actions' => [
                'export-excel' => 'تصدير إلى إكسل',
                'export-pdf'   => 'تصدير إلى PDF',
            ],
            'filters' => [
                'date-range' => 'النطاق الزمني',
                'journals'   => 'دفاتر اليومية',
            ],
        ],
        'trial-balance' => [
            'navigation' => [
                'title' => 'ميزان المراجعة',
                'group' => 'تقارير التدقيق',
            ],
            'actions' => [
                'export-excel' => 'تصدير إلى إكسل',
                'export-pdf'   => 'تصدير إلى PDF',
            ],
            'filters' => [
                'date-range' => 'النطاق الزمني',
                'journals'   => 'دفاتر اليومية',
            ],
        ],
        'partner-ledger' => [
            'navigation' => [
                'title' => 'دفتر الأستاذ للشركاء',
                'group' => 'تقارير الشركاء',
            ],
            'actions' => [
                'export-excel' => 'تصدير إلى إكسل',
                'export-pdf'   => 'تصدير إلى PDF',
            ],
            'filters' => [
                'date-range' => 'النطاق الزمني',
                'partners'   => 'الشركاء',
                'journals'   => 'دفاتر اليومية',
            ],
        ],
        'aged-receivable' => [
            'navigation' => [
                'title' => 'أعمار الذمم المدينة',
                'group' => 'تقارير الشركاء',
            ],
            'actions' => [
                'export-excel' => 'تصدير إلى إكسل',
                'export-pdf'   => 'تصدير إلى PDF',
            ],
            'filters' => [
                'as-of'         => 'حتى تاريخ',
                'based-on'      => 'بناءً على',
                'period-length' => 'طول الفترة (بالأيام)',
                'journals'      => 'دفاتر اليومية',
                'partners'      => 'الشركاء',
                'entries'       => 'القيود',
                'options'       => [
                    'due-date'       => 'تاريخ الاستحقاق',
                    'invoice-date'   => 'تاريخ الفاتورة',
                    'days-30'        => '30 يوم',
                    'days-60'        => '60 يوم',
                    'days-90'        => '90 يوم',
                    'posted-entries' => 'القيود المرحلة',
                    'all-entries'    => 'كل القيود',
                ],
            ],
        ],
        'aged-payable' => [
            'navigation' => [
                'title' => 'أعمار الذمم الدائنة',
                'group' => 'تقارير الشركاء',
            ],
            'actions' => [
                'export-excel' => 'تصدير إلى إكسل',
                'export-pdf'   => 'تصدير إلى PDF',
            ],
            'filters' => [
                'as-of'         => 'حتى تاريخ',
                'based-on'      => 'بناءً على',
                'period-length' => 'طول الفترة (بالأيام)',
                'journals'      => 'دفاتر اليومية',
                'partners'      => 'الشركاء',
                'entries'       => 'القيود',
                'options'       => [
                    'due-date'       => 'تاريخ الاستحقاق',
                    'invoice-date'   => 'تاريخ الفاتورة',
                    'days-30'        => '30 يوم',
                    'days-60'        => '60 يوم',
                    'days-90'        => '90 يوم',
                    'posted-entries' => 'القيود المرحلة',
                    'all-entries'    => 'كل القيود',
                ],
            ],
        ],
    ],
];
