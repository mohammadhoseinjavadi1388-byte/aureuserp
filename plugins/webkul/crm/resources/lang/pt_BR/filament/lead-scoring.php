<?php

return [
    'automatic'   => 'Automática',
    'reset'       => 'Usar probabilidade calculada',
    'convert-100' => 'Um lead com 100% de probabilidade não pode ser convertido. Reduza a probabilidade primeiro.',

    'popover' => [
        'heading'         => 'Detalhes da probabilidade',
        'computed'        => 'Probabilidade calculada',
        'basis'           => 'Como é calculada',
        'team'            => 'Equipe de vendas',
        'no-team'         => 'Sem equipe de vendas',
        'no-history'      => 'Ainda não há histórico suficiente de ganhos e perdas para calcular uma probabilidade.',
        'limited-history' => 'Ainda há pouco histórico (:won ganhos, :lost perdidos), então a probabilidade é a parcela dos registros anteriores nesta etapa que foram ganhos. Os detalhes do registro passam a contar quando houver pelo menos :minimum ganhos e :minimum perdidos.',
        'manual'          => 'A probabilidade foi definida manualmente; esta é a calculada.',
        'positives'       => 'Principais fatores positivos',
        'negatives'       => 'Principais fatores negativos',
    ],

    'factors' => [
        'stage'         => 'Etapa :value',
        'phone-valid'   => 'Tem um número de telefone válido',
        'phone-invalid' => 'Não tem um número de telefone válido',
        'email-valid'   => 'Tem um e-mail válido',
        'email-invalid' => 'Não tem um e-mail válido',
        'country'       => 'Localizado em :value',
        'state'         => 'Localizado em :value',
        'source'        => 'Vem de :value',
        'tag'           => 'Etiquetado :value',
    ],
];
