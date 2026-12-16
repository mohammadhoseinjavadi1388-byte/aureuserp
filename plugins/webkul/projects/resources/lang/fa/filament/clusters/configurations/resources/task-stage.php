<?php

return [
    'model-label'        => 'مرحله وظیفه',
    'plural-model-label' => 'مراحل وظیفه',

    'navigation' => [
        'title' => 'مراحل وظیفه',
    ],

    'form' => [
        'name'    => 'نام',
        'project' => 'پروژه',
    ],

    'table' => [
        'columns' => [
            'name'       => 'نام',
            'project'    => 'پروژه',
            'created-at' => 'تاریخ ایجاد',
            'updated-at' => 'تاریخ به‌روزرسانی',
        ],

        'groups' => [
            'project'    => 'پروژه',
            'created-at' => 'تاریخ ایجاد',
        ],

        'filters' => [
            'project' => 'پروژه',
        ],

        'actions' => [
            'edit' => [
                'notification' => [
                    'title' => 'مرحله وظیفه به‌روزرسانی شد',
                    'body'  => 'مرحله وظیفه با موفقیت به‌روزرسانی شد.',
                ],
            ],

            'restore' => [
                'notification' => [
                    'title' => 'مرحله وظیفه بازیابی شد',
                    'body'  => 'مرحله وظیفه با موفقیت بازیابی شد.',
                ],
            ],

            'delete' => [
                'notification' => [
                    'title' => 'مرحله وظیفه حذف شد',
                    'body'  => 'مرحله وظیفه با موفقیت حذف شد.',
                ],
            ],

            'force-delete' => [
                'notification' => [
                    'success' => [
                        'title' => 'مرحله وظیفه حذف دائمی شد',
                        'body'  => 'مرحله وظیفه با موفقیت حذف دائمی شد.',
                    ],
                    'error' => [
                        'title' => 'حذف مرحله وظیفه ممکن نشد',
                        'body'  => 'این مرحله وظیفه قابل حذف نیست، زیرا در حال استفاده است.',
                    ],
                ],
            ],
        ],

        'bulk-actions' => [
            'restore' => [
                'notification' => [
                    'title' => 'مراحل وظیفه بازیابی شدند',
                    'body'  => 'مراحل وظیفه با موفقیت بازیابی شدند.',
                ],
            ],

            'delete' => [
                'notification' => [
                    'title' => 'مراحل وظیفه حذف شدند',
                    'body'  => 'مراحل وظیفه با موفقیت حذف شدند.',
                ],
            ],

            'force-delete' => [
                'notification' => [
                    'title' => 'مراحل وظیفه حذف دائمی شدند',
                    'body'  => 'مراحل وظیفه با موفقیت حذف دائمی شدند.',
                ],
            ],
        ],
    ],
];
