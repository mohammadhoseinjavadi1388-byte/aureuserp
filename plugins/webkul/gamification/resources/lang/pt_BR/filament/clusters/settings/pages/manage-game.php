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
            'description' => 'Nada que uma pessoa possa criar e concluir sozinha pontua: cada resultado precisa de trabalho que outra pessoa atribuiu, ou de uma prova que outra pessoa registrou. Estas configurações ajustam essas verificações.',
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
        'two-person-rule-helper-text'   => 'Uma fatura paga só pontua se o vendedor não registrou ele mesmo mais da metade do dinheiro pago nela. O dinheiro conciliado a partir de um extrato bancário conta como registrado por outra pessoa. Um pedido de venda sempre precisa que sua primeira fatura seja lançada por alguém que não o vendedor, seja qual for este botão.',
        'self-made-delay'               => 'Espera para trabalho atribuído por outra pessoa (minutos)',
        'self-made-delay-helper-text'   => 'Uma tarefa ou atividade só pontua se outra pessoa a criou para a pessoa, e só depois de existir por esse tempo; numa tarefa, a pessoa também precisa estar nela há esse tempo. Tarefas e atividades que cada um cria para si mesmo nunca pontuam; marcá-la como uma das suas três coisas de hoje continua mantendo a sequência.',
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
