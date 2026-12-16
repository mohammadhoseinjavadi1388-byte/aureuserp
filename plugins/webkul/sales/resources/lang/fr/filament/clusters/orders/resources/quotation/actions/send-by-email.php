<?php

return [
    'title'        => 'Envoyer par e-mail',
    'resend-title' => 'Renvoyer par e-mail',
    'quotation'    => 'devis',
    'quotations'   => 'devis',

    'modal' => [
        'heading' => 'Envoyer le devis par e-mail',
        'submit'  => 'Envoyer',
    ],

    'form' => [
        'fields' => [
            'partners'              => 'Destinataires',
            'subject'               => 'Objet',
            'description'           => 'Description',
            'attachment'            => 'Pièce jointe',
            'attach-quotation'      => 'Joindre le PDF du devis (:file)',
            'attach-quotation-help' => 'Le PDF est généré à partir du devis tel qu\'il est au moment de l\'envoi.',
            'extra-attachment'      => 'Autre pièce jointe',
        ],

        'defaults' => [
            'subject'     => 'Devis :partner (Réf. :name)',
            'description' => 'Bonjour,<br/><br/>Votre devis <strong>:name</strong> d\'un montant de <strong>:amount</strong> est prêt à être examiné.<br/><br/>Pour toute question ou si vous avez besoin d\'aide, n\'hésitez pas à nous contacter.',
        ],
    ],

    'actions' => [
        'notification' => [
            'email' => [
                'no_recipients' => [
                    'title' => 'Aucun destinataire sélectionné',
                    'body'  => 'Veuillez sélectionner au moins un destinataire pour envoyer les devis.',
                ],

                'all_success' => [
                    'title' => 'Devis envoyés !',
                    'body'  => 'Vos :plural ont été livrés avec succès à : :recipients',
                ],

                'all_failed' => [
                    'title' => 'Impossible d\'envoyer les devis',
                    'body'  => 'Nous avons rencontré des problèmes lors de l\'envoi de vos devis : :failures',
                ],

                'partial_success' => [
                    'title'       => 'Certains devis envoyés',
                    'sent_part'   => 'Livrés avec succès à : :recipients',
                    'failed_part' => 'Impossible de livrer à : :failures',
                ],

                'failure_item' => ':partner (:reason)',

                'failure-reasons' => [
                    'no-email-address' => 'Aucune adresse e-mail',
                    'service-error'    => 'Erreur du service d\'e-mail : :message',
                ],
            ],
        ],
    ],

];
