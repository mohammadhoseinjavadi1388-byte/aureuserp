<?php

return [
    'title' => 'Pagamento',

    'log-attributes' => [
        'date'              => 'Data',
        'payment-type'      => 'Tipo de pagamento',
        'partner-type'      => 'Tipo de parceiro',
        'memo'              => 'Memorando',
        'payment-reference' => 'Referência de pagamento',
        'amount'            => 'Valor',
        'partner'           => 'Parceiro',
        'partner-bank'      => 'Banco do parceiro',
        'payment-method'    => 'Método de pagamento',
        'currency'          => 'Moeda',
    ],

    'errors' => [
        'delete-not-allowed' => 'O pagamento :name não pode ser excluído porque já foi lançado. Retorne-o para rascunho primeiro.',
    ],
];
