<?php

return [
    'model-label'        => 'ظرفیت',
    'plural-model-label' => 'ظرفیت‌ها',

    'title' => 'ظرفیت بر اساس بسته‌ها',

    'form' => [
        'package-type' => 'نوع بسته',
        'qty'          => 'تعداد',
    ],

    'table' => [
        'header-actions' => [
            'create' => [
                'label' => 'افزودن ظرفیت نوع بسته',

                'notification' => [
                    'title' => 'ظرفیت نوع بسته ایجاد شد',
                    'body'  => 'ظرفیت نوع بسته با موفقیت افزوده شد.',
                ],
            ],
        ],

        'columns' => [
            'package-type' => 'نوع بسته',
            'qty'          => 'تعداد',
        ],

        'actions' => [
            'edit' => [
                'notification' => [
                    'title' => 'ظرفیت نوع بسته به‌روزرسانی شد',
                    'body'  => 'ظرفیت نوع بسته با موفقیت به‌روزرسانی شد.',
                ],
            ],

            'delete' => [
                'notification' => [
                    'title' => 'ظرفیت نوع بسته حذف شد',
                    'body'  => 'ظرفیت نوع بسته با موفقیت حذف شد.',
                ],
            ],
        ],
    ],
];
