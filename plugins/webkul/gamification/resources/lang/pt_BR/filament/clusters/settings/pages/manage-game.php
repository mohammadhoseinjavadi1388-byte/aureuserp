<?php

return [
    'title'    => 'Pontos e sequência',
    'sections' => [
        'points'    => [
            'title'       => 'Pontos por resultado',
            'description' => 'Só pontuam os resultados que o sistema consegue verificar. Use 0 para desligar uma regra.',
        ],
        'fair-play' => [
            'title'       => 'Jogo limpo',
            'description' => 'Esses limites impedem pontos que uma pessoa poderia dar a si mesma.',
        ],
        'chain'     => [
            'title'       => 'Sequência de dias',
            'description' => 'Um dia é cumprido quando a pessoa conclui uma de suas coisas do dia ou ganha pontos.',
        ],
        'goal'      => [
            'title' => 'Meta da equipe',
        ],
    ],
    'form'     => [
        'two-person-rule'               => 'Resultados em dinheiro exigem uma segunda pessoa',
        'two-person-rule-helper-text'   => 'Uma fatura paga só pontua se o pagamento foi registrado por alguém que não o vendedor.',
        'self-made-delay'               => 'Espera para trabalho criado pela própria pessoa (minutos)',
        'self-made-delay-helper-text'   => 'Uma tarefa ou atividade criada pela própria pessoa só pontua se existia por esse tempo antes de ser concluída.',
        'daily-cap'                     => 'Limite diário: :rule',
        'work-days'                     => 'Dias úteis',
        'forgiveness'                   => 'Dias perdoados a cada 30 dias',
        'forgiveness-helper-text'       => 'Um dia útil perdido não quebra a sequência enquanto houver dias perdoados.',
        'timezone'                      => 'Fuso horário do dia',
        'timezone-helper-text'          => 'Um dia começa e termina à meia-noite neste fuso horário.',
        'show-goal-amounts'             => 'Mostrar a todos os valores da meta da equipe',
        'show-goal-amounts-helper-text' => 'Quando desligado, uma meta em dinheiro mostra apenas uma porcentagem na página Hoje.',
    ],
    'weekdays' => [
        '0' => 'Domingo',
        '1' => 'Segunda-feira',
        '2' => 'Terça-feira',
        '3' => 'Quarta-feira',
        '4' => 'Quinta-feira',
        '5' => 'Sexta-feira',
        '6' => 'Sábado',
    ],
];
