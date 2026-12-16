<?php

return [
    'navigation' => [
        'title' => 'گزارش‌ها',
        'group' => 'انبارداری',
    ],

    'moves' => [
        'model-label'        => 'ردیف جابه‌جایی',
        'plural-model-label' => 'ردیف‌های جابه‌جایی',

        'navigation' => [
            'title' => 'تاریخچه جابه‌جایی‌ها',
        ],

        'filters' => [
            'product-category'     => 'دسته‌بندی محصول',
            'source-location'      => 'مکان مبدأ',
            'destination-location' => 'مکان مقصد',
            'package'              => 'بسته',
            'lot'                  => 'سری ساخت/شماره سریال',
            'package-type'         => 'نوع بسته',
        ],

        'groups' => [
            'product'   => 'محصول',
            'status'    => 'وضعیت',
            'date'      => 'تاریخ',
            'operation' => 'عملیات',
            'location'  => 'مکان انبار',
            'category'  => 'دسته‌بندی',
        ],
    ],

    'quantities' => [
        'model-label'        => 'موجودی محصول',
        'plural-model-label' => 'موجودی‌های محصول',

        'navigation' => [
            'title' => 'مکان‌های انبار',
        ],

        'filters' => [
            'warehouse'        => 'انبار',
            'location'         => 'مکان انبار',
            'product-category' => 'دسته‌بندی محصول',
            'storage-category' => 'دسته‌بندی انبارش',
            'package'          => 'بسته',
            'lot'              => 'سری ساخت/شماره سریال',
            'package-type'     => 'نوع بسته',
        ],

        'groups' => [
            'product'          => 'محصول',
            'product-category' => 'دسته‌بندی محصول',
            'location'         => 'مکان انبار',
            'storage-category' => 'دسته‌بندی انبارش',
            'lot'              => 'سری ساخت/شماره سریال',
            'package'          => 'بسته',
            'company'          => 'شرکت',
        ],
    ],
];
