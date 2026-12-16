<?php

return [
    'invoice_paid'    => 'Factura de cliente pagada por completo',
    'order_confirmed' => 'Pedido de venta facturado',
    'opportunity_won' => 'Oportunidad ganada con pedido facturado',
    'activity_done'   => 'Actividad planificada hecha a tiempo',
    'task_done'       => 'Tarea terminada a tiempo',
    'help'            => [
        'invoice_paid'    => 'Para el vendedor, cuando la factura está publicada y pagada por completo con dinero realmente registrado contra ella (un pago o una conciliación con el extracto bancario) y ninguna nota de crédito la anula por completo. Mientras la comprobación de segunda persona esté activa, sin puntos si el vendedor registró él mismo más de la mitad de ese dinero. La factura de un pedido de venta recibe su parte de los puntos, en proporción a su importe. Cada persona puntúa solo un número limitado de facturas al día (el límite diario).',
        'order_confirmed' => 'Para el vendedor, cuando otra persona publica la primera factura de cliente del pedido que pide dinero; confirmar el pedido no basta. Los puntos se retiran cuando no queda ninguna factura publicada del pedido que siga pidiendo dinero (una factura anulada por completo con notas de crédito no cuenta). Cada persona puntúa solo un número limitado de pedidos al día (el límite diario).',
        'opportunity_won' => 'Para el vendedor, cuando la oportunidad está en una etapa ganada y un pedido de venta vinculado a ella le ha dado a ese mismo vendedor los puntos del pedido. Un pedido confirmado no basta: su primera factura con importe debe publicarla otra persona. Una oportunidad tiene un solo premio a la vez, aunque pase a otro vendedor.',
        'activity_done'   => 'Para la persona asignada, cuando otra persona la programó con al menos el tiempo de espera de antelación, la propia persona la marca como hecha y lo hace a más tardar en la fecha de vencimiento más temprana que tuvo.',
        'task_done'       => 'Para cada persona de la tarea, cuando otra persona la creó, la persona lleva en ella al menos el tiempo de espera y se termina a más tardar en la fecha límite más temprana que tuvo. Solo cuenta esa fecha límite más temprana: la tarea no puntúa si nunca tuvo fecha límite, si la propia persona puso esa fecha más temprana o si se puso menos del tiempo de espera antes de terminar la tarea, aunque otra persona diera después otra fecha límite.',
    ],
    'summary'         => [
        'invoice_paid'    => 'Para el vendedor, cuando una factura publicada se paga por completo con dinero registrado.',
        'order_confirmed' => 'Para el vendedor, cuando otra persona publica la primera factura del pedido.',
        'opportunity_won' => 'Para el vendedor, cuando una oportunidad ganada tiene un pedido que ya puntuó.',
        'activity_done'   => 'Para la persona asignada, cuando una actividad que planificó otra persona se hace a tiempo.',
        'task_done'       => 'Para cada persona de la tarea, cuando una tarea creada por otra persona se termina antes de su primera fecha límite.',
    ],
];
