<?php

return [
    'invoice_paid'    => 'Facture client payée en totalité',
    'order_confirmed' => 'Commande client facturée',
    'opportunity_won' => 'Opportunité gagnée avec commande facturée',
    'activity_done'   => 'Activité planifiée réalisée à temps',
    'task_done'       => 'Tâche terminée à temps',
    'help'            => [
        'invoice_paid'    => 'Pour le vendeur, quand la facture est comptabilisée et payée en totalité par de l\'argent réellement enregistré sur elle (un paiement ou un rapprochement de relevé bancaire) et qu\'aucun avoir ne l\'annule entièrement. Tant que le contrôle par une deuxième personne est actif, aucun point si le vendeur a enregistré lui-même plus de la moitié de cet argent. La facture d\'une commande client reçoit sa part des points, au prorata de son montant. Chaque personne ne marque qu\'un nombre limité de factures par jour (la limite quotidienne).',
        'order_confirmed' => 'Pour le vendeur, quand une autre personne comptabilise la première facture client de la commande qui demande un montant ; confirmer la commande ne suffit pas. Les points sont retirés quand il ne reste aucune facture comptabilisée de la commande qui demande encore un montant (une facture entièrement annulée par des avoirs ne compte pas). Chaque personne ne marque qu\'un nombre limité de commandes par jour (la limite quotidienne).',
        'opportunity_won' => 'Pour le vendeur, quand l\'opportunité est à une étape gagnée et qu\'une commande client liée a valu à ce même vendeur les points de commande. Une commande confirmée ne suffit pas : sa première facture avec un montant doit être comptabilisée par quelqu\'un d\'autre. Une opportunité ne porte qu\'une récompense à la fois, même confiée à un autre vendeur.',
        'activity_done'   => 'Pour la personne assignée, quand quelqu\'un d\'autre l\'a planifiée au moins le délai d\'attente à l\'avance, que la personne la marque elle-même comme faite, au plus tard à la première date d\'échéance qu\'elle a eue.',
        'task_done'       => 'Pour chaque personne de la tâche, quand quelqu\'un d\'autre l\'a créée, que la personne y est affectée depuis au moins le délai d\'attente et qu\'elle est terminée au plus tard à la première échéance qu\'elle a eue. Seule cette première échéance compte : la tâche ne rapporte rien si elle n\'a jamais eu d\'échéance, si la personne a fixé elle-même cette première échéance ou si celle-ci a été fixée moins du délai d\'attente avant la fin de la tâche, même si quelqu\'un d\'autre a donné plus tard une autre échéance.',
    ],
    'summary'         => [
        'invoice_paid'    => 'Pour le vendeur, quand une facture comptabilisée est payée en totalité avec de l\'argent enregistré.',
        'order_confirmed' => 'Pour le vendeur, quand quelqu\'un d\'autre comptabilise la première facture de la commande.',
        'opportunity_won' => 'Pour le vendeur, quand une opportunité gagnée a une commande qui a déjà marqué.',
        'activity_done'   => 'Pour la personne assignée, quand une activité planifiée par quelqu\'un d\'autre est réalisée à temps.',
        'task_done'       => 'Pour chaque personne sur la tâche, quand une tâche créée par quelqu\'un d\'autre est terminée avant sa première échéance.',
    ],
];
