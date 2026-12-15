<?php

return [
    'title'        => 'Enviar por e-mail',
    'resend-title' => 'Reenviar por e-mail',
    'quotation'    => 'orçamento',
    'quotations'   => 'orçamentos',

    'modal' => [
        'heading' => 'Enviar orçamento por e-mail',
        'submit'  => 'Enviar',
    ],

    'form' => [
        'fields' => [
            'partners'              => 'Destinatários',
            'subject'               => 'Assunto',
            'description'           => 'Descrição',
            'attachment'            => 'Anexo',
            'attach-quotation'      => 'Anexar o PDF do orçamento (:file)',
            'attach-quotation-help' => 'O PDF é gerado a partir do orçamento como ele estiver no momento do envio.',
            'extra-attachment'      => 'Outro anexo',
        ],

        'defaults' => [
            'subject'     => 'Orçamento de :partner (Ref. :name)',
            'description' => 'Olá,<br/><br/>Seu orçamento <strong>:name</strong> no valor de <strong>:amount</strong> está pronto para análise.<br/><br/>Se tiver alguma dúvida ou precisar de ajuda, fique à vontade para entrar em contato conosco.',
        ],
    ],

    'actions' => [
        'notification' => [
            'email' => [
                'no_recipients' => [
                    'title' => 'Nenhum destinatário selecionado',
                    'body'  => 'Selecione pelo menos um destinatário para enviar orçamentos.',
                ],

                'all_success' => [
                    'title' => 'Orçamentos enviadas!',
                    'body'  => 'Suas :plural foram entregues com sucesso para: :recipients',
                ],

                'all_failed' => [
                    'title' => 'Não foi possível enviar as orçamentos',
                    'body'  => 'Encontramos problemas ao enviar suas orçamentos: :failures',
                ],

                'partial_success' => [
                    'title'       => 'Algumas orçamentos foram enviadas',
                    'sent_part'   => 'Entregue com sucesso para: :recipients',
                    'failed_part' => 'Não foi possível entregar para: :failures',
                ],

                'failure_item' => ':partner (:reason)',

                'failure-reasons' => [
                    'no-email-address' => 'Sem endereço de e-mail',
                    'service-error'    => 'Erro no serviço de e-mail: :message',
                ],
            ],
        ],
    ],

];
