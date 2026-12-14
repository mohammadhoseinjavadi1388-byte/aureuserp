<?php

return [
    'title' => 'Imprimir e enviar',

    'modal' => [
        'title' => 'Visualizar fatura',

        'form' => [
            'partners'    => 'Cliente',
            'subject'     => 'Assunto',
            'description' => 'Descrição',
            'files'       => 'Anexo',
        ],

        'action' => [
            'submit' => [
                'title' => 'Enviar',
            ],
        ],

        'notification' => [
            'invoice-sent' => [
                'title' => 'Fatura enviada',
                'body'  => 'A fatura foi enviada com sucesso.',
            ],
        ],
    ],

    'email' => [
        'subject'   => 'Fatura de :partner (Ref. :name)',
        'greeting'  => 'Prezado(a) :partner,',
        'body'      => 'Sua fatura :name de :company no valor de :amount já está disponível. Por favor, efetue o pagamento assim que possível.',
        'bank'      => 'Ao efetuar o pagamento, informe a referência :name para a conta :bank.',
        'reference' => 'Ao efetuar o pagamento, informe a referência :name.',
        'questions' => 'Se tiver alguma dúvida, entre em contato conosco.',
        'regards'   => 'Atenciosamente,',
    ],
];
