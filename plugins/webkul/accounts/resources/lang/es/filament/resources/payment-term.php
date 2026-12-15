<?php

return [
    'model-label'        => 'condición de pago',
    'plural-model-label' => 'condiciones de pago',

    'form' => [
        'sections' => [
            'fields' => [
                'payment-term'         => 'Condición de pago',
                'company'              => 'Empresa',
                'company-placeholder'  => 'Todas las empresas',
                'early-discount'       => 'Descuento por pronto pago',
                'discount-percentage'  => 'Porcentaje de descuento',
                'discount-days'        => 'Días de descuento',
                'discount-days-prefix' => 'si se paga dentro de',
                'discount-days-suffix' => 'días',
                'reduced-tax'          => 'Impuesto reducido',
                'note'                 => 'Nota',
                'status'               => 'Estado',
            ],
        ],

        'tabs' => [
            'due-terms' => [
                'title' => 'Plazos de vencimiento',

                'repeater' => [
                    'due-terms' => [
                        'fields' => [
                            'value'                  => 'Tipo',
                            'due'                    => 'Porcentaje o importe',
                            'delay-type'             => 'Tipo de retraso',
                            'days-on-the-next-month' => 'Días del mes siguiente',
                            'days'                   => 'Días',
                        ],
                    ],
                ],

                'preview' => [
                    'label'                 => 'Vista previa de la condición de pago',
                    'example'               => 'Factura de ejemplo de :amount con fecha :date',
                    'title'                 => 'Vista previa de las condiciones de pago',
                    'installment'           => 'Cuota de :amount con vencimiento el :date',
                    'percent-total-warning' => 'Las líneas de porcentaje suman :total%. Deben sumar 100%.',
                    'exceeds-total-warning' => 'Las líneas anteriores ya superan el total de la factura, por lo que el último plazo sería negativo.',
                ],
            ],
        ],
    ],

    'table' => [
        'columns' => [
            'payment-term' => 'Condición de pago',
            'company'      => 'Empresa',
            'created-at'   => 'Creado el',
            'updated-at'   => 'Actualizado el',
        ],

        'groups' => [
            'company-name'        => 'Nombre de la empresa',
            'discount-days'       => 'Días de descuento',
            'early-pay-discount'  => 'Descuento por pronto pago',
            'payment-term'        => 'Condición de pago',
            'display-on-invoice'  => 'Mostrar en la factura',
            'early-discount'      => 'Descuento por pronto pago',
            'discount-percentage' => 'Porcentaje de descuento',
        ],

        'actions' => [
            'restore' => [
                'notification' => [
                    'title' => 'Condición de pago restaurada',
                    'body'  => 'La condición de pago se ha restaurado correctamente.',
                ],
            ],

            'delete' => [
                'notification' => [
                    'title' => 'Condición de pago eliminada',
                    'body'  => 'La condición de pago se ha eliminado correctamente.',
                ],
            ],

            'force-delete' => [
                'notification' => [
                    'success' => [
                        'title' => 'Condición de pago eliminada permanentemente',
                        'body'  => 'La condición de pago se ha eliminado permanentemente correctamente.',
                    ],

                    'error' => [
                        'title' => 'Error al eliminar permanentemente la condición de pago',
                        'body'  => 'La condición de pago no se pudo eliminar permanentemente porque tiene asientos contables asociados.',
                    ],
                ],
            ],
        ],

        'bulk-actions' => [
            'restore' => [
                'notification' => [
                    'title' => 'Condiciones de pago restauradas',
                    'body'  => 'Las condiciones de pago se han restaurado correctamente.',
                ],
            ],

            'delete' => [
                'notification' => [
                    'title' => 'Condiciones de pago eliminadas',
                    'body'  => 'Las condiciones de pago se han eliminado correctamente.',
                ],
            ],

            'force-delete' => [
                'notification' => [
                    'success' => [
                        'title' => 'Condiciones de pago eliminadas permanentemente',
                        'body'  => 'Las condiciones de pago se han eliminado permanentemente correctamente.',
                    ],

                    'error' => [
                        'title' => 'Error al eliminar permanentemente las condiciones de pago',
                        'body'  => 'Las condiciones de pago no se pudieron eliminar permanentemente porque tienen asientos contables asociados.',
                    ],
                ],
            ],
        ],
    ],

    'infolist' => [
        'sections' => [
            'entries' => [
                'payment-term'         => 'Condición de pago',
                'early-discount'       => 'Descuento por pronto pago',
                'discount-percentage'  => 'Porcentaje de descuento',
                'discount-days-prefix' => 'si se paga dentro de',
                'discount-days-suffix' => 'días',
                'reduced-tax'          => 'Impuesto reducido',
                'note'                 => 'Nota',
                'status'               => 'Estado',
            ],
        ],

        'tabs' => [
            'due-terms' => [
                'title' => 'Plazos de vencimiento',

                'repeater' => [
                    'due-terms' => [
                        'entries' => [
                            'value'                  => 'Tipo',
                            'due'                    => 'Porcentaje o importe',
                            'delay-type'             => 'Tipo de retraso',
                            'days-on-the-next-month' => 'Días del mes siguiente',
                            'days'                   => 'Días',
                        ],
                    ],
                ],
            ],
        ],
    ],
];
