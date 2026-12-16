<?php

return [
    'title' => 'Journal Entry',

    'navigation' => [
        'title' => 'Journal Entries',
    ],

    'record-sub-navigation' => [
        'payment' => 'Payment',
    ],

    'global-search' => [
        'number'     => 'Number',
        'partner'    => 'Partner',
        'date'       => 'Invoice Date',
        'due-date'   => 'Invoice Due Date',
        'entry-date' => 'Date',
    ],

    'form' => [
        'section' => [
            'general' => [
                'title'  => 'General',

                'fields' => [
                    'reference'       => 'Reference',
                    'accounting-date' => 'Accounting Date',
                    'journal'         => 'Journal',
                ],
            ],
        ],

        'tabs' => [
            'lines' => [
                'title' => 'Journal Items',

                'repeater' => [
                    'title'       => 'Items',
                    'add-item'    => 'Add Item',

                    'columns' => [
                        'account'                  => 'Account',
                        'partner'                  => 'Partner',
                        'label'                    => 'Label',
                        'amount-currency'          => 'Amount (Currency)',
                        'currency'                 => 'Currency',
                        'taxes'                    => 'Taxes',
                        'debit'                    => 'Debit',
                        'credit'                   => 'Credit',
                        'discount-amount-currency' => 'Discount Amount (Currency)',
                    ],

                    'fields' => [
                        'account'                  => 'Account',
                        'partner'                  => 'Partner',
                        'label'                    => 'Label',
                        'amount-currency'          => 'Amount (Currency)',
                        'currency'                 => 'Currency',
                        'taxes'                    => 'Taxes',
                        'debit'                    => 'Debit',
                        'credit'                   => 'Credit',
                        'discount-amount-currency' => 'Discount Amount (Currency)',
                    ],
                ],

                'balance' => [
                    'balanced'   => 'Debit and credit are equal.',
                    'unbalanced' => 'The entry is not balanced: debit :debit, credit :credit, difference :difference. You can save it as a draft, but it cannot be posted until it balances.',
                ],
            ],

            'other-information' => [
                'title'    => 'Other Information',

                'fields' => [
                    'checked'                 => 'Checked',
                    'company'                 => 'Company',
                    'fiscal-position'         => 'Fiscal Position',
                    'fiscal-position-tooltip' => 'Fiscal positions are used to adapt taxes and accounts based on the customer location.',
                ],
            ],

            'term-and-conditions' => [
                'title' => 'Term & Conditions',
            ],
        ],
    ],

    'table' => [
        'total'   => 'Total',
        'columns' => [
            'invoice-date' => 'Invoice Date',
            'date'         => 'Date',
            'number'       => 'Number',
            'partner'      => 'Partner',
            'reference'    => 'Reference',
            'journal'      => 'Journal',
            'company'      => 'Company',
            'total'        => 'Total',
            'state'        => 'State',
            'checked'      => 'Checked',
        ],

        'summarizers' => [
            'total' => 'Total',
        ],

        'groups' => [
            'partner'        => 'Partner',
            'journal'        => 'Journal',
            'state'          => 'State',
            'payment-method' => 'Payment Method',
            'date'           => 'Date',
            'invoice-date'   => 'Invoice Date',
            'company'        => 'Company',
        ],

        'filters' => [
            'number'                       => 'Number',
            'invoice-partner-display-name' => 'Invoice Partner Display Name',
            'invoice-date'                 => 'Invoice Date',
            'invoice-due-date'             => 'Invoice Due Date',
            'invoice-origin'               => 'Invoice Origin',
            'reference'                    => 'Reference',
            'created-at'                   => 'Created At',
            'updated-at'                   => 'Updated At',
        ],

        'actions' => [
            'delete' => [
                'notification' => [
                    'title' => 'Journal entry deleted',
                    'body'  => 'The journal entry has been deleted successfully.',
                ],
            ],
        ],

        'bulk-actions' => [
            'delete' => [
                'notification' => [
                    'title' => 'Journal entries deleted',
                    'body'  => 'The journal entries have been deleted successfully.',
                ],

                'posted-kept' => '{1} :count posted entry was kept: a posted entry is never deleted. Reverse it or reset it to draft instead.|[2,*] :count posted entries were kept: a posted entry is never deleted. Reverse them or reset them to draft instead.',
            ],
        ],

        'toolbar-actions' => [
            'export' => [
                'label' => 'Export',
            ],
        ],
    ],

    'infolist' => [
        'section' => [
            'general' => [
                'title'   => 'General',
                'entries' => [
                    'number'          => 'Number',
                    'reference'       => 'Reference',
                    'accounting-date' => 'Accounting Date',
                    'journal'         => 'Journal',
                ],
            ],
        ],

        'tabs' => [
            'lines' => [
                'title' => 'Journal Items',

                'repeater' => [
                    'entries' => [
                        'account'  => 'Account',
                        'partner'  => 'Partner',
                        'label'    => 'Label',
                        'currency' => 'Currency',
                        'taxes'    => 'Taxes',
                        'debit'    => 'Debit',
                        'credit'   => 'Credit',
                    ],
                ],
            ],

            'other-information' => [
                'title' => 'Other Information',

                'fieldset' => [
                    'accounting' => [
                        'title' => 'Accounting',

                        'entries' => [
                            'company'         => 'Company',
                            'fiscal-position' => 'Fiscal Position',
                            'checked'         => 'Checked',
                        ],
                    ],
                ],
            ],

            'term-and-conditions' => [
                'title' => 'Term & Conditions',
            ],
        ],
    ],

];
