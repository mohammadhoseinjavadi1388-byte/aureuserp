<?php

return [
    'due-date-or-payment-term'      => 'Se debe indicar la fecha de vencimiento de la factura o el plazo de pago.',
    'due-date-prohibited'           => 'No se puede indicar la fecha de vencimiento cuando se especifica un plazo de pago.',
    'payment-term-prohibited'       => 'No se puede indicar el plazo de pago cuando se especifica la fecha de vencimiento.',
    'configurable-product'          => 'El producto «:product» es configurable y no se puede usar en facturas. Seleccione una variante del producto.',
    'tax-base-line'                 => 'El campo :attribute debe tener exactamente 1 línea base (se encontraron :count).',
    'tax-tax-line'                  => 'El campo :attribute debe tener al menos 1 línea de impuesto (se encontraron :count).',
    'repartition-base-line'         => 'La distribución de la factura y la del reembolso deben tener cada una exactamente una línea base.',
    'repartition-tax-line'          => 'La distribución de la factura y la del reembolso deben tener cada una al menos una línea de impuesto.',
    'repartition-line-count'        => 'La distribución de la factura y la del reembolso deben tener el mismo número de líneas.',
    'repartition-line-mismatch'     => 'La línea :line no coincide entre la distribución de la factura y la del reembolso.',
    'repartition-positive-total'    => 'Los porcentajes de impuesto positivos de la distribución de la factura deben sumar 100% (ahora :total%).',
    'repartition-negative-total'    => 'Los porcentajes de impuesto negativos de la distribución de la factura deben sumar -100% (ahora :total%).',
    'repartition-invoice-base-line' => 'La distribución de la factura debe tener exactamente una línea base.',
    'repartition-refund-base-line'  => 'La distribución del reembolso debe tener exactamente una línea base.',
    'repartition-invoice-tax-line'  => 'La distribución de la factura debe tener al menos una línea de impuesto.',
    'repartition-refund-tax-line'   => 'La distribución del reembolso debe tener al menos una línea de impuesto.',
    'repartition-order-mismatch'    => 'Las líneas de distribución de la factura y del reembolso deben coincidir en tipo y porcentaje, en el mismo orden.',
];
