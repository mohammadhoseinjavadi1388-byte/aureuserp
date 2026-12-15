<?php

return [
    'title'      => 'Points et chaîne',
    'pay-notice' => 'Les points servent uniquement à motiver et n\'ont aucun effet sur le salaire ni les primes.',
    'sections'   => [
        'points'    => [
            'title'       => 'Points par résultat',
            'description' => 'Seuls les résultats vérifiables par le système sont notés. Mettez 0 pour désactiver une règle.',
        ],
        'fair-play' => [
            'title'       => 'Fair-play',
            'description' => 'Chaque résultat demande quelqu\'un d\'autre que la personne qui marque, et chaque règle a une limite quotidienne par personne.',
        ],
        'chain'     => [
            'title'       => 'Chaîne de jours',
            'description' => 'Un jour est validé quand la personne termine l\'une de ses choses du jour ou gagne des points.',
        ],
        'goal'      => [
            'title' => 'Objectif d\'équipe',
        ],
    ],
    'form'       => [
        'two-person-rule'               => 'Les résultats financiers exigent une deuxième personne',
        'two-person-rule-helper-text'   => 'Une facture payée ne compte que si le vendeur n\'a pas enregistré lui-même plus de la moitié de son argent.',
        'two-person-rule-details'       => 'Une facture payée ne compte que si le vendeur n\'a pas enregistré lui-même plus de la moitié de l\'argent payé dessus. L\'argent rapproché depuis un relevé bancaire compte comme enregistré par quelqu\'un d\'autre. Une commande client exige toujours que sa première facture soit comptabilisée par quelqu\'un d\'autre que son vendeur, quel que soit ce réglage, et une opportunité ne marque qu\'à travers une telle commande. Les limites quotidiennes s\'appliquent dans les deux cas.',
        'self-made-delay'               => 'Délai pour un travail confié par quelqu\'un d\'autre (minutes)',
        'self-made-delay-helper-text'   => 'Un travail ne compte que si quelqu\'un d\'autre l\'a confié et qu\'il existe depuis au moins ce délai.',
        'self-made-delay-details'       => 'Une tâche ou activité ne compte que si quelqu\'un d\'autre l\'a créée pour la personne, et seulement une fois qu\'elle existe depuis ce délai ; sur une tâche, la personne doit aussi y être affectée depuis ce délai, et la tâche ne rapporte rien si sa première échéance a été fixée par la personne elle-même ou moins de ce délai avant sa fin. Les tâches et activités que chacun crée pour soi ne rapportent jamais de points ; la cocher comme l\'une de ses trois choses du jour garde toutefois sa chaîne.',
        'daily-cap'                     => 'Limite quotidienne : :rule',
        'work-days'                     => 'Jours ouvrés',
        'forgiveness'                   => 'Jours pardonnés par période de 30 jours',
        'forgiveness-helper-text'       => 'Un jour ouvré manqué ne rompt pas la chaîne tant qu\'il reste des jours pardonnés.',
        'timezone'                      => 'Fuseau horaire du jour',
        'timezone-helper-text'          => 'Un jour commence et finit à minuit dans ce fuseau horaire.',
        'show-goal-amounts'             => 'Montrer à tous les montants de l\'objectif d\'équipe',
        'show-goal-amounts-helper-text' => 'Désactivé, un objectif en argent n\'affiche qu\'un pourcentage sur la page Aujourd\'hui.',
        'details'                       => 'Détails',
    ],
    'weekdays'   => [
        '0' => 'Dimanche',
        '1' => 'Lundi',
        '2' => 'Mardi',
        '3' => 'Mercredi',
        '4' => 'Jeudi',
        '5' => 'Vendredi',
        '6' => 'Samedi',
    ],
];
