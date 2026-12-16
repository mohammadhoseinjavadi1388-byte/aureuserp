<?php

return [
    'post-action-validate' => [
        'customer-required'     => 'Proporcione un cliente válido para continuar con la validación de la factura de cliente.',
        'vendor-required'       => 'Proporcione un proveedor válido para continuar con la validación de la factura de proveedor.',
        'bank-archived'         => 'La cuenta bancaria del contacto asociada a esta factura está archivada.',
        'negative-amount'       => 'La factura no se puede confirmar con un importe total negativo.',
        'date-required'         => 'Proporcione una fecha de factura/reembolso válida para continuar con la validación de la factura/reembolso.',
        'currency-archived'     => 'No se puede confirmar una factura con una moneda archivada.',
        'account-deprecated'    => 'Una o más líneas de esta factura utilizan cuentas obsoletas.',
        'lines-required'        => 'Agregue al menos una línea a la factura.',
        'draft-state-required'  => 'Solo se pueden confirmar las facturas en estado borrador.',
        'journal-archived'      => 'No se puede confirmar una factura con un diario archivado.',
        'unbalanced'            => 'Este asiento contable está descuadrado y no se puede contabilizar. El total del debe debe ser igual al total del haber.',
        'locked-period'         => 'Los asientos con fecha hasta :lock_date están bloqueados. Este asiento tiene fecha :date, por lo que no se puede publicar, volver a borrador ni cancelar.',
        'currency-rate-missing' => 'No hay tipo de cambio para :currency en la fecha de la factura. Añada el tipo en Monedas antes de confirmar.',
    ],

    'documents' => [
        'titles' => [
            'invoice'     => 'ID de factura n.º :name',
            'bill'        => 'ID de factura de proveedor n.º :name',
            'refund'      => 'ID de reembolso n.º :name',
            'credit-note' => 'ID de nota de crédito n.º :name',
        ],

        'labels' => [
            'invoice-date'          => 'Fecha de factura',
            'bill-date'             => 'Fecha',
            'refund-date'           => 'Fecha de reembolso',
            'credit-note-date'      => 'Fecha de nota de crédito',
            'source'                => 'Origen',
            'due-date'              => 'Fecha de vencimiento',
            'product'               => 'Producto',
            'quantity'              => 'Cantidad',
            'unit'                  => 'Unidad',
            'unit-price'            => 'Precio unitario',
            'subtotal'              => 'Subtotal',
            'tax'                   => 'Impuesto',
            'discount'              => 'Descuento',
            'discount-percentage'   => 'Dto. %',
            'taxes'                 => 'Impuestos',
            'amount'                => 'Importe',
            'grand-total'           => 'Total general',
            'payment-information'   => 'Información de pago',
            'payment-communication' => 'Comunicación de pago',
            'account-details'       => 'en estos detalles de la cuenta:',
            'tax-id'                => 'NIF',
            'installments'          => 'Plazos',
        ],
    ],
];
