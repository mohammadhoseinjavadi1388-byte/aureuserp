<?php

return [
    'invoice_paid'    => 'Fatura do cliente paga integralmente',
    'order_confirmed' => 'Pedido de venda faturado',
    'opportunity_won' => 'Oportunidade ganha com pedido confirmado',
    'activity_done'   => 'Atividade planejada feita no prazo',
    'task_done'       => 'Tarefa concluída no prazo',
    'help'            => [
        'invoice_paid'    => 'Para o vendedor, quando a fatura está lançada e paga integralmente com dinheiro de fato registrado contra ela (um pagamento ou uma conciliação com o extrato bancário) e nenhuma nota de crédito a estorna por completo. Sem pontos se o vendedor registrou ele mesmo mais da metade desse dinheiro. A fatura de um pedido de venda recebe sua parte dos pontos, na proporção do seu valor.',
        'order_confirmed' => 'Para o vendedor, quando outra pessoa lança a primeira fatura de cliente do pedido. Os pontos são devolvidos quando não resta nenhuma fatura lançada do pedido.',
        'opportunity_won' => 'Para o vendedor, quando a oportunidade está em um estágio ganho e há um pedido de venda confirmado vinculado a ela.',
        'activity_done'   => 'Para a pessoa designada, quando outra pessoa a agendou com pelo menos o tempo de espera de antecedência, a própria pessoa a marca como feita e isso acontece até a data de vencimento mais antiga que ela teve.',
        'task_done'       => 'Para cada pessoa na tarefa, quando outra pessoa a criou, a pessoa está nela há pelo menos o tempo de espera e ela é concluída até o prazo mais antigo que teve. Uma tarefa sem prazo não pontua.',
    ],
];
