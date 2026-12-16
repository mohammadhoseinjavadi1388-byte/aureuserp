<?php

return [
    'label'        => 'Enviar por e-mail',
    'resend-label' => 'Reenviar por e-mail',

    'form' => [
        'fields' => [
            'to'      => 'Para',
            'subject' => 'Assunto',
            'message' => 'Mensagem',
        ],

        'defaults' => [
            'subject'   => 'Solicitação de cotação nº :name',
            'greeting'  => 'Prezado(a) :vendor,',
            'body'      => 'Segue em anexo a solicitação de cotação **:name**.',
            'questions' => 'Se tiver alguma dúvida, não hesite em entrar em contato conosco.',
            'accept'    => 'Aceitar',
            'decline'   => 'Recusar',
            'regards'   => 'Atenciosamente,',
        ],
    ],

    'action' => [
        'notification' => [
            'success' => [
                'title' => 'E-mail enviado',
                'body'  => 'O e-mail foi enviado com sucesso.',
            ],

            'warning' => [
                'title' => 'Alguns e-mails não foram enviados',
                'body'  => 'Alguns fornecedores não receberão o e-mail porque o endereço de e-mail deles não está disponível.',
            ],

            'danger' => [
                'title' => 'E-mail não enviado',
                'body'  => 'Adicione um endereço de e-mail aos fornecedores selecionados e tente novamente.',
            ],
        ],
    ],
];
