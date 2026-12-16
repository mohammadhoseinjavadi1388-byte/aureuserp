<?php

return [
    'label'        => 'Enviar por correo electrónico',
    'resend-label' => 'Reenviar por correo electrónico',

    'form' => [
        'fields' => [
            'to'      => 'Para',
            'subject' => 'Asunto',
            'message' => 'Mensaje',
        ],

        'defaults' => [
            'subject'   => 'Solicitud de presupuesto n.º :name',
            'greeting'  => 'Estimado/a :vendor:',
            'body'      => 'Le adjuntamos la solicitud de presupuesto **:name**.',
            'questions' => 'Si tiene alguna pregunta, no dude en ponerse en contacto con nosotros.',
            'accept'    => 'Aceptar',
            'decline'   => 'Rechazar',
            'regards'   => 'Saludos cordiales,',
        ],
    ],

    'action' => [
        'notification' => [
            'success' => [
                'title' => 'Correo electrónico enviado',
                'body'  => 'El correo electrónico se ha enviado correctamente.',
            ],

            'warning' => [
                'title' => 'Algunos correos electrónicos no se enviaron',
                'body'  => 'Algunos proveedores no recibirán el correo electrónico porque su dirección de correo electrónico no está disponible.',
            ],

            'danger' => [
                'title' => 'Correo electrónico no enviado',
                'body'  => 'Agregue una dirección de correo electrónico a los proveedores seleccionados e inténtelo de nuevo.',
            ],
        ],
    ],
];
