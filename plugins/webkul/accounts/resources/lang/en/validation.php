<?php

return [
    'due-date-or-payment-term'      => 'Either invoice due date or payment term must be provided.',
    'due-date-prohibited'           => 'The invoice due date cannot be provided when payment term is specified.',
    'payment-term-prohibited'       => 'The payment term cannot be provided when invoice due date is specified.',
    'configurable-product'          => 'The product «:product» is configurable and cannot be used in invoices. Please select a product variant instead.',
    'tax-base-line'                 => 'The :attribute must have exactly 1 base line (found :count).',
    'tax-tax-line'                  => 'The :attribute must have at least 1 tax line (found :count).',
    'repartition-base-line'         => 'Invoice and refund distribution must each have exactly one base line.',
    'repartition-tax-line'          => 'Invoice and refund distribution must each have at least one tax line.',
    'repartition-line-count'        => 'Invoice and refund distribution must have the same number of lines.',
    'repartition-line-mismatch'     => 'Line :line is not the same in the invoice and refund distribution.',
    'repartition-positive-total'    => 'The positive tax percentages of the invoice distribution must add up to 100% (now :total%).',
    'repartition-negative-total'    => 'The negative tax percentages of the invoice distribution must add up to -100% (now :total%).',
    'repartition-invoice-base-line' => 'The invoice distribution must have exactly one base line.',
    'repartition-refund-base-line'  => 'The refund distribution must have exactly one base line.',
    'repartition-invoice-tax-line'  => 'The invoice distribution must have at least one tax line.',
    'repartition-refund-tax-line'   => 'The refund distribution must have at least one tax line.',
    'repartition-order-mismatch'    => 'Invoice and refund distribution lines must match in type and percentage, in the same order.',
];
