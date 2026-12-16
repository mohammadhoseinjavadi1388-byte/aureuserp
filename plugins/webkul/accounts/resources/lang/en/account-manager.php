<?php

return [
    'post-action-validate' => [
        'customer-required'     => 'Please provide a valid Customer to proceed with the Customer Invoice validation.',
        'vendor-required'       => 'Please provide a valid Vendor to proceed with the Vendor Bill validation.',
        'bank-archived'         => 'The selected Partner Bank attached to this invoice is archived.',
        'negative-amount'       => 'Invoice can not be confirmed with a negative total amount.',
        'date-required'         => 'Please provide a valid Bill/Refund Date to proceed with the Bill/Refund validation.',
        'currency-archived'     => 'You cannot confirm an invoice with an archived currency.',
        'account-deprecated'    => 'One or more lines in this invoice are using deprecated accounts.',
        'lines-required'        => 'Please add at least one line to the invoice.',
        'draft-state-required'  => 'Only invoices in draft state can be confirmed.',
        'journal-archived'      => 'You cannot confirm an invoice with an archived journal.',
        'unbalanced'            => 'This journal entry is unbalanced and cannot be posted. Total debit must equal total credit.',
        'locked-period'         => 'Entries dated up to :lock_date are locked. This entry is dated :date, so it cannot be posted, reset to draft or cancelled.',
        'currency-rate-missing' => 'There is no exchange rate for :currency on the invoice date. Add the rate under Currencies before confirming.',
    ],

    'documents' => [
        'titles' => [
            'invoice'     => 'Invoice ID #:name',
            'bill'        => 'Vendor Bill ID #:name',
            'refund'      => 'Refund ID #:name',
            'credit-note' => 'Credit Note ID #:name',
        ],

        'labels' => [
            'invoice-date'          => 'Invoice Date',
            'bill-date'             => 'Date',
            'refund-date'           => 'Refund Date',
            'credit-note-date'      => 'Credit Note Date',
            'source'                => 'Source',
            'due-date'              => 'Due Date',
            'product'               => 'Product',
            'quantity'              => 'Quantity',
            'unit'                  => 'Unit',
            'unit-price'            => 'Unit Price',
            'subtotal'              => 'Subtotal',
            'tax'                   => 'Tax',
            'discount'              => 'Discount',
            'discount-percentage'   => 'Disc. %',
            'taxes'                 => 'Taxes',
            'amount'                => 'Amount',
            'grand-total'           => 'Grand Total',
            'payment-information'   => 'Payment Information',
            'payment-communication' => 'Payment Communication',
            'account-details'       => 'on this account details:',
            'tax-id'                => 'Tax ID',
            'installments'          => 'Installments',
        ],
    ],
];
