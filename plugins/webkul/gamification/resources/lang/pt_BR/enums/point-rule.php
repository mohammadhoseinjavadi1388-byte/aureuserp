<?php

return [
    'invoice_paid'    => 'Fatura do cliente paga integralmente',
    'order_confirmed' => 'Pedido de venda faturado',
    'opportunity_won' => 'Oportunidade ganha com pedido faturado',
    'activity_done'   => 'Atividade planejada feita no prazo',
    'task_done'       => 'Tarefa concluída no prazo',
    'help'            => [
        'invoice_paid'    => 'Para o vendedor, quando a fatura está lançada e paga integralmente com dinheiro de fato registrado contra ela (um pagamento ou uma conciliação com o extrato bancário) e nenhuma nota de crédito a estorna por completo. Enquanto a verificação de segunda pessoa estiver ligada, sem pontos se o vendedor registrou ele mesmo mais da metade desse dinheiro. A fatura de um pedido de venda recebe sua parte dos pontos, na proporção do seu valor. Cada pessoa pontua só um número limitado de faturas por dia (o limite diário).',
        'order_confirmed' => 'Para o vendedor, quando outra pessoa lança a primeira fatura de cliente do pedido que cobra um valor; confirmar o pedido não basta. Os pontos são devolvidos quando não resta nenhuma fatura lançada do pedido que ainda cobre um valor (uma fatura estornada por completo com notas de crédito não conta). Cada pessoa pontua só um número limitado de pedidos por dia (o limite diário).',
        'opportunity_won' => 'Para o vendedor, quando a oportunidade está em um estágio ganho e um pedido de venda vinculado a ela deu a esse mesmo vendedor os pontos do pedido. Um pedido confirmado não basta: sua primeira fatura com valor precisa ser lançada por outra pessoa. Uma oportunidade tem um só prêmio por vez, mesmo passada a outro vendedor.',
        'activity_done'   => 'Para a pessoa designada, quando outra pessoa a agendou com pelo menos o tempo de espera de antecedência, a própria pessoa a marca como feita e isso acontece até a data de vencimento mais antiga que ela teve.',
        'task_done'       => 'Para cada pessoa na tarefa, quando outra pessoa a criou, a pessoa está nela há pelo menos o tempo de espera e ela é concluída até o prazo mais antigo que teve. Só conta esse prazo mais antigo: a tarefa não pontua se nunca teve prazo, se a própria pessoa definiu esse prazo mais antigo ou se ele foi definido menos do que o tempo de espera antes de a tarefa ser concluída, mesmo que outra pessoa tenha dado depois outro prazo.',
    ],
    'summary'         => [
        'invoice_paid'    => 'Para o vendedor, quando uma fatura lançada é paga integralmente com dinheiro registrado.',
        'order_confirmed' => 'Para o vendedor, quando outra pessoa lança a primeira fatura do pedido.',
        'opportunity_won' => 'Para o vendedor, quando uma oportunidade ganha tem um pedido que já pontuou.',
        'activity_done'   => 'Para a pessoa atribuída, quando uma atividade planejada por outra pessoa é feita no prazo.',
        'task_done'       => 'Para cada pessoa na tarefa, quando uma tarefa criada por outra pessoa é concluída até o seu primeiro prazo.',
    ],
];
