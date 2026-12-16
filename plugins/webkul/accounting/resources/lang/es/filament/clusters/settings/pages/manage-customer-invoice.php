<?php

return [
    'title' => 'Gestionar factura de cliente',

    'form' => [
        'cash-rounding' => [
            'label'       => 'Redondeo de efectivo',
            'helper-text' => 'Especificar la denominación más baja de la moneda aceptada para los pagos en efectivo.',
        ],

        'incoterm' => [
            'label' => 'Incoterm predeterminado',
        ],

        'lock-date' => [
            'label'       => 'Bloquear asientos hasta',
            'helper-text' => 'Los asientos con fecha igual o anterior a este día ya no se pueden publicar, volver a borrador ni cancelar. Déjelo vacío para no bloquear nada.',
        ],
    ],
];
