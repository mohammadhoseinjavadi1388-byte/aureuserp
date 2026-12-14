<?php

return [
    'model-label'        => 'مرحله پروژه',
    'plural-model-label' => 'مراحل پروژه',

    'navigation' => [
        'title' => 'مراحل پروژه',
    ],

    'form' => [
        'name' => 'نام',
    ],

    'table' => [
        'columns' => [
            'name'       => 'نام',
            'created-at' => 'تاریخ ایجاد',
            'updated-at' => 'تاریخ به‌روزرسانی',
        ],

        'groups' => [
            'name'         => 'نام',
            'is-completed' => 'تکمیل‌شده',
            'project'      => 'پروژه',
            'created-at'   => 'تاریخ ایجاد',
        ],

        'filters' => [
            'is-completed' => 'تکمیل‌شده',
            'project'      => 'پروژه',
            'creator'      => 'ایجادکننده',
        ],

        'actions' => [
            'edit' => [
                'notification' => [
                    'title' => 'مرحله پروژه به‌روزرسانی شد',
                    'body'  => 'مرحله پروژه با موفقیت به‌روزرسانی شد.',
                ],
            ],

            'restore' => [
                'notification' => [
                    'title' => 'مرحله پروژه بازیابی شد',
                    'body'  => 'مرحله پروژه با موفقیت بازیابی شد.',
                ],
            ],

            'delete' => [
                'notification' => [
                    'title' => 'مرحله پروژه حذف شد',
                    'body'  => 'مرحله پروژه با موفقیت حذف شد.',
                ],
            ],

            'force-delete' => [
                'notification' => [
                    'success' => [
                        'title' => 'مرحله پروژه حذف دائمی شد',
                        'body'  => 'مرحله پروژه با موفقیت حذف دائمی شد.',
                    ],
                    'error' => [
                        'title' => 'حذف مرحله پروژه ممکن نشد',
                        'body'  => 'این مرحله پروژه قابل حذف نیست، زیرا در حال استفاده است.',
                    ],
                ],
            ],
        ],

        'bulk-actions' => [
            'restore' => [
                'notification' => [
                    'title' => 'مراحل پروژه بازیابی شدند',
                    'body'  => 'مراحل پروژه با موفقیت بازیابی شدند.',
                ],
            ],

            'delete' => [
                'notification' => [
                    'title' => 'مراحل پروژه حذف شدند',
                    'body'  => 'مراحل پروژه با موفقیت حذف شدند.',
                ],
            ],

            'force-delete' => [
                'notification' => [
                    'title' => 'مراحل پروژه حذف دائمی شدند',
                    'body'  => 'مراحل پروژه با موفقیت حذف دائمی شدند.',
                ],
            ],
        ],
    ],
];
