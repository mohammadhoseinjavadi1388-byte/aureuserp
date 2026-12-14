<?php

return [
    'model-label'        => 'ظرفیت',
    'plural-model-label' => 'ظرفیت‌ها',

    'title' => 'ظرفیت بر اساس محصولات',

    'form' => [
        'product' => 'محصول',
        'qty'     => 'تعداد',
    ],

    'table' => [
        'header-actions' => [
            'create' => [
                'label' => 'افزودن ظرفیت محصول',

                'notification' => [
                    'title' => 'ظرفیت محصول ایجاد شد',
                    'body'  => 'ظرفیت محصول با موفقیت افزوده شد.',
                ],
            ],
        ],

        'columns' => [
            'product' => 'محصول',
            'qty'     => 'تعداد',
        ],

        'actions' => [
            'edit' => [
                'notification' => [
                    'title' => 'ظرفیت محصول به‌روزرسانی شد',
                    'body'  => 'ظرفیت محصول با موفقیت به‌روزرسانی شد.',
                ],
            ],

            'delete' => [
                'notification' => [
                    'title' => 'ظرفیت محصول حذف شد',
                    'body'  => 'ظرفیت محصول با موفقیت حذف شد.',
                ],
            ],
        ],
    ],
];
