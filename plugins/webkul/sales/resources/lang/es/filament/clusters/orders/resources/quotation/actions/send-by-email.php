<?php

return [
    'title'        => 'Enviar por correo electrónico',
    'resend-title' => 'Reenviar por correo electrónico',
    'quotation'    => 'presupuesto',
    'quotations'   => 'presupuestos',

    'modal' => [
        'heading' => 'Enviar presupuesto por correo electrónico',
        'submit'  => 'Enviar',
    ],

    'form' => [
        'fields' => [
            'partners'              => 'Destinatarios',
            'subject'               => 'Asunto',
            'description'           => 'Descripción',
            'attachment'            => 'Adjunto',
            'attach-quotation'      => 'Adjuntar el PDF del presupuesto (:file)',
            'attach-quotation-help' => 'El PDF se genera a partir del presupuesto tal como está al enviarlo.',
            'extra-attachment'      => 'Otro adjunto',
        ],

        'defaults' => [
            'subject'     => 'Presupuesto de :partner (Ref. :name)',
            'description' => 'Hola:<br/><br/>Su presupuesto <strong>:name</strong> por un importe de <strong>:amount</strong> está listo para su revisión.<br/><br/>Si tiene alguna pregunta o necesita ayuda, no dude en ponerse en contacto con nosotros.',
        ],
    ],

    'actions' => [
        'notification' => [
            'email' => [
                'no_recipients' => [
                    'title' => 'Ningún destinatario seleccionado',
                    'body'  => 'Seleccione al menos un destinatario al que enviar los presupuestos.',
                ],

                'all_success' => [
                    'title' => '¡Presupuestos enviados!',
                    'body'  => 'Sus :plural se han entregado correctamente a: :recipients',
                ],

                'all_failed' => [
                    'title' => 'No se pudieron enviar los presupuestos',
                    'body'  => 'Se produjeron problemas al enviar sus presupuestos: :failures',
                ],

                'partial_success' => [
                    'title'       => 'Algunos presupuestos enviados',
                    'sent_part'   => 'Entregado correctamente a: :recipients',
                    'failed_part' => 'No se pudo entregar a: :failures',
                ],

                'failure_item' => ':partner (:reason)',

                'failure-reasons' => [
                    'no-email-address' => 'Sin dirección de correo electrónico',
                    'service-error'    => 'Error del servicio de correo electrónico: :message',
                ],
            ],
        ],
    ],

];
