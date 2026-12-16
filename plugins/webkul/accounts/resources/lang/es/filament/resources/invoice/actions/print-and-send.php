<?php

return [
    'title' => 'Imprimir y enviar',

    'modal' => [
        'title' => 'Vista previa de la factura',

        'form' => [
            'partners'    => 'Cliente',
            'subject'     => 'Asunto',
            'description' => 'Descripción',
            'files'       => 'Adjunto',
        ],

        'action' => [
            'submit' => [
                'title' => 'Enviar',
            ],
        ],

        'notification' => [
            'invoice-sent' => [
                'title' => 'Factura enviada',
                'body'  => 'La factura se ha enviado correctamente.',
            ],
        ],
    ],

    'email' => [
        'subject'   => 'Factura de :partner (Ref. :name)',
        'greeting'  => 'Estimado/a :partner:',
        'body'      => 'Su factura :name de :company por :amount ya está disponible. Le rogamos que realice el pago lo antes posible.',
        'bank'      => 'Al realizar el pago, indique la referencia :name para la cuenta :bank.',
        'reference' => 'Al realizar el pago, indique la referencia :name.',
        'questions' => 'Si tiene alguna pregunta, no dude en contactarnos.',
        'regards'   => 'Saludos cordiales,',
    ],
];
