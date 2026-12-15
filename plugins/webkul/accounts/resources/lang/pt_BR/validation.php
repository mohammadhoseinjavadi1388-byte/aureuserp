<?php

return [
    'due-date-or-payment-term'      => 'É preciso informar a data de vencimento da fatura ou a condição de pagamento.',
    'due-date-prohibited'           => 'A data de vencimento não pode ser informada quando há uma condição de pagamento.',
    'payment-term-prohibited'       => 'A condição de pagamento não pode ser informada quando há uma data de vencimento.',
    'configurable-product'          => 'O produto «:product» é configurável e não pode ser usado em faturas. Selecione uma variante do produto.',
    'tax-base-line'                 => 'O campo :attribute deve ter exatamente 1 linha base (encontradas :count).',
    'tax-tax-line'                  => 'O campo :attribute deve ter pelo menos 1 linha de imposto (encontradas :count).',
    'repartition-base-line'         => 'A distribuição da fatura e a do reembolso devem ter cada uma exatamente uma linha base.',
    'repartition-tax-line'          => 'A distribuição da fatura e a do reembolso devem ter cada uma pelo menos uma linha de imposto.',
    'repartition-line-count'        => 'A distribuição da fatura e a do reembolso devem ter o mesmo número de linhas.',
    'repartition-line-mismatch'     => 'A linha :line não é igual na distribuição da fatura e na do reembolso.',
    'repartition-positive-total'    => 'Os percentuais de imposto positivos da distribuição da fatura devem somar 100% (agora :total%).',
    'repartition-negative-total'    => 'Os percentuais de imposto negativos da distribuição da fatura devem somar -100% (agora :total%).',
    'repartition-invoice-base-line' => 'A distribuição da fatura deve ter exatamente uma linha base.',
    'repartition-refund-base-line'  => 'A distribuição do reembolso deve ter exatamente uma linha base.',
    'repartition-invoice-tax-line'  => 'A distribuição da fatura deve ter pelo menos uma linha de imposto.',
    'repartition-refund-tax-line'   => 'A distribuição do reembolso deve ter pelo menos uma linha de imposto.',
    'repartition-order-mismatch'    => 'As linhas de distribuição da fatura e do reembolso devem coincidir em tipo e percentual, na mesma ordem.',
];
