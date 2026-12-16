<?php

return [
    'title'              => 'Productos',
    'model-label'        => 'producto',
    'plural-model-label' => 'productos',

    'table' => [
        'header-actions' => [
            'create' => [
                'label' => 'Agregar producto',

                'notification' => [
                    'title' => 'Producto creado',
                    'body'  => 'El producto ha sido creado correctamente.',
                ],
            ],
        ],
    ],
];
