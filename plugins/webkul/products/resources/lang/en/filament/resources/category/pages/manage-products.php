<?php

return [
    'title'              => 'Products',
    'model-label'        => 'product',
    'plural-model-label' => 'products',

    'table' => [
        'header-actions' => [
            'create' => [
                'label' => 'Add Product',

                'notification' => [
                    'title' => 'Product created',
                    'body'  => 'The product has been created successfully.',
                ],
            ],
        ],
    ],
];
