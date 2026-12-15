<?php

return [
    'model-label'        => 'اینکوترم',
    'plural-model-label' => 'اینکوترم‌ها',

    'form' => [
        'fields' => [
            'code' => 'کد',
            'name' => 'نام',
        ],
    ],

    'table' => [
        'columns' => [
            'code'       => 'کد',
            'name'       => 'نام',
            'created-by' => 'ایجادکننده',
        ],

        'groups' => [
            'code' => 'کد',
            'name' => 'نام',
        ],

        'actions' => [
            'edit' => [
                'notification' => [
                    'title' => 'اینکوترم به‌روزرسانی شد',
                    'body'  => 'اینکوترم با موفقیت به‌روزرسانی شد.',
                ],
            ],

            'delete' => [
                'notification' => [
                    'title' => 'اینکوترم حذف شد',
                    'body'  => 'اینکوترم با موفقیت حذف شد.',
                ],
            ],

            'restore' => [
                'notification' => [
                    'title' => 'اینکوترم بازیابی شد',
                    'body'  => 'اینکوترم با موفقیت بازیابی شد.',
                ],
            ],
        ],

        'bulk-actions' => [
            'restore' => [
                'notification' => [
                    'title' => 'اینکوترم‌ها بازیابی شدند',
                    'body'  => 'اینکوترم‌ها با موفقیت بازیابی شدند.',
                ],
            ],

            'delete' => [
                'notification' => [
                    'title' => 'اینکوترم‌ها حذف شدند',
                    'body'  => 'اینکوترم‌ها با موفقیت حذف شدند.',
                ],
            ],

            'force-delete' => [
                'notification' => [
                    'title' => 'اینکوترم‌ها به‌طور دائمی حذف شدند',
                    'body'  => 'اینکوترم‌ها با موفقیت به‌طور دائمی حذف شدند.',
                ],
            ],
        ],
    ],

    'infolist' => [
        'entries' => [
            'name' => 'نام',
            'code' => 'کد',
        ],
    ],
];
