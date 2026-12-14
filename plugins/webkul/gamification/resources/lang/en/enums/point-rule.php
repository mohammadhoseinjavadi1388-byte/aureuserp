<?php

return [
    'invoice_paid'    => 'Customer invoice paid in full',
    'order_confirmed' => 'Sales order invoiced',
    'opportunity_won' => 'Opportunity won with a confirmed order',
    'activity_done'   => 'Planned activity done on time',
    'task_done'       => 'Task finished on time',
    'help'            => [
        'invoice_paid'    => 'For the salesperson, when the invoice is posted and fully paid with money really recorded against it (a payment or a bank-statement match), and no credit note takes all of it back. No points when the salesperson recorded more than half of that money. An invoice of a sales order earns its share of the points, in proportion to its amount.',
        'order_confirmed' => 'For the salesperson, when the first customer invoice of the order is posted by someone else. The points go back when no posted invoice of the order is left.',
        'opportunity_won' => 'For the salesperson, when the opportunity is in a won stage and a confirmed sales order is linked to it.',
        'activity_done'   => 'For the person it is assigned to, when someone else scheduled it at least the waiting time before, the person marks it done themselves, and it is done on or before the earliest due date it ever had.',
        'task_done'       => 'For each person on the task, when someone else made it, the person has been on it for at least the waiting time, and it is finished on or before the earliest deadline it ever had. A task with no deadline does not score.',
    ],
];
