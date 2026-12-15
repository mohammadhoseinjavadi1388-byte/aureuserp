<?php

return [
    'invoice_paid'    => 'Customer invoice paid in full',
    'order_confirmed' => 'Sales order invoiced',
    'opportunity_won' => 'Opportunity won with an invoiced order',
    'activity_done'   => 'Planned activity done on time',
    'task_done'       => 'Task finished on time',
    'help'            => [
        'invoice_paid'    => 'For the salesperson, when the invoice is posted and fully paid with money really recorded against it (a payment or a bank-statement match), and no credit note takes all of it back. While the second-person check is on, no points when the salesperson recorded more than half of that money. An invoice of a sales order earns its share of the points, in proportion to its amount. Only a limited number of invoices a day score for each person (the daily limit).',
        'order_confirmed' => 'For the salesperson, when the first customer invoice of the order that asks for money is posted by someone else; confirming the order alone earns nothing. The points go back when no posted invoice of the order still asks for money (an invoice taken back in full by credit notes does not count). Only a limited number of orders a day score for each person (the daily limit).',
        'opportunity_won' => 'For the salesperson, when the opportunity is in a won stage and a sales order linked to it has earned that same salesperson the sales order points. A confirmed order alone is not enough: its first invoice for money must be posted by someone else. An opportunity holds one award at a time, even when it is handed to another salesperson.',
        'activity_done'   => 'For the person it is assigned to, when someone else scheduled it at least the waiting time before, the person marks it done themselves, and it is done on or before the earliest due date it ever had.',
        'task_done'       => 'For each person on the task, when someone else made it, the person has been on it for at least the waiting time, and it is finished on or before the earliest deadline it ever had. Only that earliest deadline counts: the task does not score when it never had a deadline, when the person set that earliest deadline themselves, or when it was set less than the waiting time before the task was finished, even if someone else later gave another deadline.',
    ],
    'summary'         => [
        'invoice_paid'    => 'For the salesperson, when a posted invoice is fully paid with recorded money.',
        'order_confirmed' => 'For the salesperson, when someone else posts the order\'s first invoice.',
        'opportunity_won' => 'For the salesperson, when a won opportunity has an order that already scored.',
        'activity_done'   => 'For the assignee, when an activity someone else planned is done on time.',
        'task_done'       => 'For each person on the task, when a task someone else made is finished by its first deadline.',
    ],
];
