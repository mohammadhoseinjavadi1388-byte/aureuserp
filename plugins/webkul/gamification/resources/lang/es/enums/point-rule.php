<?php

return [
    'invoice_paid'    => 'Factura de cliente pagada por completo',
    'order_confirmed' => 'Pedido de venta facturado',
    'opportunity_won' => 'Oportunidad ganada con pedido confirmado',
    'activity_done'   => 'Actividad planificada hecha a tiempo',
    'task_done'       => 'Tarea terminada a tiempo',
    'help'            => [
        'invoice_paid'    => 'Para el vendedor, cuando la factura está publicada y pagada por completo con dinero realmente registrado contra ella (un pago o una conciliación con el extracto bancario) y ninguna nota de crédito la anula por completo. Sin puntos si el vendedor registró él mismo más de la mitad de ese dinero. La factura de un pedido de venta recibe su parte de los puntos, en proporción a su importe.',
        'order_confirmed' => 'Para el vendedor, cuando otra persona publica la primera factura de cliente del pedido. Los puntos se retiran cuando no queda ninguna factura publicada del pedido.',
        'opportunity_won' => 'Para el vendedor, cuando la oportunidad está en una etapa ganada y tiene vinculado un pedido de venta confirmado.',
        'activity_done'   => 'Para la persona asignada, cuando otra persona la programó con al menos el tiempo de espera de antelación, la propia persona la marca como hecha y lo hace a más tardar en la fecha de vencimiento más temprana que tuvo.',
        'task_done'       => 'Para cada persona de la tarea, cuando otra persona la creó, la persona lleva en ella al menos el tiempo de espera y se termina a más tardar en la fecha límite más temprana que tuvo. Una tarea sin fecha límite no puntúa.',
    ],
];
