<?php

return [
    'title' => 'Écriture comptable',

    'navigation' => [
        'title' => 'Écritures comptables',
    ],

    'record-sub-navigation' => [
        'payment' => 'Paiement',
    ],

    'global-search' => [
        'number'     => 'Numéro',
        'partner'    => 'Partenaire',
        'date'       => 'Date de facture',
        'due-date'   => 'Date d\'échéance de la facture',
        'entry-date' => 'Date',
    ],

    'form' => [
        'section' => [
            'general' => [
                'title'  => 'Général',

                'fields' => [
                    'reference'       => 'Référence',
                    'accounting-date' => 'Date comptable',
                    'journal'         => 'Journal',
                ],
            ],
        ],

        'tabs' => [
            'lines' => [
                'title' => 'Éléments comptables',

                'repeater' => [
                    'title'       => 'Éléments',
                    'add-item'    => 'Ajouter un élément',

                    'columns' => [
                        'account'                  => 'Compte',
                        'partner'                  => 'Partenaire',
                        'label'                    => 'Libellé',
                        'amount-currency'          => 'Montant (devise)',
                        'currency'                 => 'Devise',
                        'taxes'                    => 'Taxes',
                        'debit'                    => 'Débit',
                        'credit'                   => 'Crédit',
                        'discount-amount-currency' => 'Montant de la remise (devise)',
                    ],

                    'fields' => [
                        'account'                  => 'Compte',
                        'partner'                  => 'Partenaire',
                        'label'                    => 'Libellé',
                        'amount-currency'          => 'Montant (devise)',
                        'currency'                 => 'Devise',
                        'taxes'                    => 'Taxes',
                        'debit'                    => 'Débit',
                        'credit'                   => 'Crédit',
                        'discount-amount-currency' => 'Montant de la remise (devise)',
                    ],
                ],

                'balance' => [
                    'balanced'   => 'Le débit et le crédit sont égaux.',
                    'unbalanced' => 'L\'écriture n\'est pas équilibrée : débit :debit, crédit :credit, écart :difference. Vous pouvez l\'enregistrer en brouillon, mais elle ne pourra être comptabilisée qu\'une fois équilibrée.',
                ],
            ],

            'other-information' => [
                'title'    => 'Autres informations',

                'fields' => [
                    'checked'                 => 'Vérifié',
                    'company'                 => 'Société',
                    'fiscal-position'         => 'Position fiscale',
                    'fiscal-position-tooltip' => 'Les positions fiscales sont utilisées pour adapter les taxes et les comptes en fonction de la localisation du client.',
                ],
            ],

            'term-and-conditions' => [
                'title' => 'Termes et conditions',
            ],
        ],
    ],

    'table' => [
        'total'   => 'Total',
        'columns' => [
            'invoice-date' => 'Date de facture',
            'date'         => 'Date',
            'number'       => 'Numéro',
            'partner'      => 'Partenaire',
            'reference'    => 'Référence',
            'journal'      => 'Journal',
            'company'      => 'Société',
            'total'        => 'Total',
            'state'        => 'État',
            'checked'      => 'Vérifié',
        ],

        'summarizers' => [
            'total' => 'Total',
        ],

        'groups' => [
            'partner'        => 'Partenaire',
            'journal'        => 'Journal',
            'state'          => 'État',
            'payment-method' => 'Mode de paiement',
            'date'           => 'Date',
            'invoice-date'   => 'Date de facture',
            'company'        => 'Société',
        ],

        'filters' => [
            'number'                       => 'Numéro',
            'invoice-partner-display-name' => 'Nom affiché du partenaire de la facture',
            'invoice-date'                 => 'Date de facture',
            'invoice-due-date'             => 'Date d\'échéance de la facture',
            'invoice-origin'               => 'Origine de la facture',
            'reference'                    => 'Référence',
            'created-at'                   => 'Créé le',
            'updated-at'                   => 'Mis à jour le',
        ],

        'actions' => [
            'delete' => [
                'notification' => [
                    'title' => 'Écriture comptable supprimée',
                    'body'  => 'L\'écriture comptable a été supprimée avec succès.',
                ],
            ],
        ],

        'bulk-actions' => [
            'delete' => [
                'notification' => [
                    'title' => 'Écritures comptables supprimées',
                    'body'  => 'Les écritures comptables ont été supprimées avec succès.',
                ],

                'posted-kept' => '{1} :count écriture comptabilisée a été conservée : une écriture comptabilisée n\'est jamais supprimée. Extournez-la ou remettez-la en brouillon.|[2,*] :count écritures comptabilisées ont été conservées : une écriture comptabilisée n\'est jamais supprimée. Extournez-les ou remettez-les en brouillon.',
            ],
        ],

        'toolbar-actions' => [
            'export' => [
                'label' => 'Exporter',
            ],
        ],
    ],

    'infolist' => [
        'section' => [
            'general' => [
                'title'   => 'Général',
                'entries' => [
                    'number'          => 'Numéro',
                    'reference'       => 'Référence',
                    'accounting-date' => 'Date comptable',
                    'journal'         => 'Journal',
                ],
            ],
        ],

        'tabs' => [
            'lines' => [
                'title' => 'Éléments comptables',

                'repeater' => [
                    'entries' => [
                        'account'  => 'Compte',
                        'partner'  => 'Partenaire',
                        'label'    => 'Libellé',
                        'currency' => 'Devise',
                        'taxes'    => 'Taxes',
                        'debit'    => 'Débit',
                        'credit'   => 'Crédit',
                    ],
                ],
            ],

            'other-information' => [
                'title' => 'Autres informations',

                'fieldset' => [
                    'accounting' => [
                        'title' => 'Comptabilité',

                        'entries' => [
                            'company'         => 'Société',
                            'fiscal-position' => 'Position fiscale',
                            'checked'         => 'Vérifié',
                        ],
                    ],
                ],
            ],

            'term-and-conditions' => [
                'title' => 'Termes et conditions',
            ],
        ],
    ],

];
