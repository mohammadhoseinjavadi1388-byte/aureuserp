<?php

return [
    'title' => 'Imprimer et envoyer',

    'modal' => [
        'title' => 'Aperçu de la facture',

        'form' => [
            'partners'    => 'Client',
            'subject'     => 'Objet',
            'description' => 'Description',
            'files'       => 'Pièce jointe',
        ],

        'action' => [
            'submit' => [
                'title' => 'Envoyer',
            ],
        ],

        'notification' => [
            'invoice-sent' => [
                'title' => 'Facture envoyée',
                'body'  => 'La facture a été envoyée avec succès.',
            ],
        ],
    ],

    'email' => [
        'subject'   => 'Facture :partner (Réf. :name)',
        'greeting'  => 'Bonjour :partner,',
        'body'      => 'Votre facture :name de :company d\'un montant de :amount est disponible. Merci de procéder au paiement dans les meilleurs délais.',
        'bank'      => 'Lors du paiement, veuillez indiquer la référence :name pour le compte :bank.',
        'reference' => 'Lors du paiement, veuillez indiquer la référence :name.',
        'questions' => 'Pour toute question, n\'hésitez pas à nous contacter.',
        'regards'   => 'Cordialement,',
    ],
];
