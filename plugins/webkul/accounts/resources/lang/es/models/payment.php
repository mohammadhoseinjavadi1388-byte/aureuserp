<?php

return [
    'title'          => 'Pago',

    'log-attributes' => [
        'date'              => 'Fecha',
        'payment-type'      => 'Tipo de pago',
        'partner-type'      => 'Tipo de contacto',
        'memo'              => 'Memorándum',
        'payment-reference' => 'Referencia de pago',
        'amount'            => 'Importe',
        'partner'           => 'Contacto',
        'partner-bank'      => 'Banco del contacto',
        'payment-method'    => 'Método de pago',
        'currency'          => 'Moneda',
    ],

    'errors' => [
        'delete-not-allowed' => 'No se puede eliminar el pago :name porque ya está contabilizado. Primero restablézcalo a borrador.',
    ],
];
