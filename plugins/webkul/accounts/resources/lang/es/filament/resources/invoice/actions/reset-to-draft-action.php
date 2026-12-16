<?php

return [
    'title' => 'Restablecer a borrador',

    'notification' => [
        'success' => [
            'title' => [
                'invoice'     => 'Factura restablecida a borrador',
                'bill'        => 'Factura de proveedor restablecida a borrador',
                'credit-note' => 'Nota de crédito restablecida a borrador',
                'refund'      => 'Nota de crédito de proveedor restablecida a borrador',
                'entry'       => 'Asiento contable restablecido a borrador',
            ],
        ],
    ],

    'validation' => [
        'notification' => [
            'error' => [
                'invalid-state' => [
                    'title' => 'Estado del asiento contable no válido',
                    'body'  => 'Solo los asientos contables contabilizados o cancelados pueden restablecerse a borrador.',
                ],
            ],
        ],
    ],
];
