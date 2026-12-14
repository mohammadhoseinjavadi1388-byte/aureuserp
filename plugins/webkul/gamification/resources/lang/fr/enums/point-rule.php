<?php

return [
    'invoice_paid'    => 'Facture client payée en totalité',
    'order_confirmed' => 'Commande client facturée',
    'opportunity_won' => 'Opportunité gagnée avec commande confirmée',
    'activity_done'   => 'Activité planifiée réalisée à temps',
    'task_done'       => 'Tâche terminée à temps',
    'help'            => [
        'invoice_paid'    => 'Pour le vendeur, quand la facture est comptabilisée et payée en totalité par de l\'argent réellement enregistré sur elle (un paiement ou un rapprochement de relevé bancaire) et qu\'aucun avoir ne l\'annule entièrement. Aucun point si le vendeur a enregistré lui-même plus de la moitié de cet argent. La facture d\'une commande client reçoit sa part des points, au prorata de son montant.',
        'order_confirmed' => 'Pour le vendeur, quand une autre personne comptabilise la première facture client de la commande. Les points sont retirés quand il ne reste aucune facture comptabilisée de la commande.',
        'opportunity_won' => 'Pour le vendeur, quand l\'opportunité est à une étape gagnée et qu\'une commande client confirmée lui est liée.',
        'activity_done'   => 'Pour la personne assignée, quand quelqu\'un d\'autre l\'a planifiée au moins le délai d\'attente à l\'avance, que la personne la marque elle-même comme faite, au plus tard à la première date d\'échéance qu\'elle a eue.',
        'task_done'       => 'Pour chaque personne de la tâche, quand quelqu\'un d\'autre l\'a créée, que la personne y est affectée depuis au moins le délai d\'attente et qu\'elle est terminée au plus tard à la première échéance qu\'elle a eue. Une tâche sans échéance ne rapporte rien.',
    ],
];
