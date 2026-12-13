<?php

return [
    'title'    => 'Points et chaîne',
    'sections' => [
        'points'    => [
            'title'       => 'Points par résultat',
            'description' => 'Seuls les résultats vérifiables par le système sont notés. Mettez 0 pour désactiver une règle.',
        ],
        'fair-play' => [
            'title'       => 'Fair-play',
            'description' => 'Ces limites empêchent qu\'une personne s\'attribue elle-même des points.',
        ],
        'chain'     => [
            'title'       => 'Chaîne de jours',
            'description' => 'Un jour est validé quand la personne termine l\'une de ses choses du jour ou gagne des points.',
        ],
        'goal'      => [
            'title' => 'Objectif d\'équipe',
        ],
    ],
    'form'     => [
        'two-person-rule'               => 'Les résultats financiers exigent une deuxième personne',
        'two-person-rule-helper-text'   => 'Une facture payée ne compte que si le paiement a été enregistré par quelqu\'un d\'autre que le vendeur.',
        'self-made-delay'               => 'Délai pour un travail créé par soi-même (minutes)',
        'self-made-delay-helper-text'   => 'Une tâche ou activité créée par la personne elle-même ne compte que si elle existait depuis ce délai avant d\'être terminée.',
        'daily-cap'                     => 'Limite quotidienne : :rule',
        'work-days'                     => 'Jours ouvrés',
        'forgiveness'                   => 'Jours pardonnés par période de 30 jours',
        'forgiveness-helper-text'       => 'Un jour ouvré manqué ne rompt pas la chaîne tant qu\'il reste des jours pardonnés.',
        'timezone'                      => 'Fuseau horaire du jour',
        'timezone-helper-text'          => 'Un jour commence et finit à minuit dans ce fuseau horaire.',
        'show-goal-amounts'             => 'Montrer à tous les montants de l\'objectif d\'équipe',
        'show-goal-amounts-helper-text' => 'Désactivé, un objectif en argent n\'affiche qu\'un pourcentage sur la page Aujourd\'hui.',
    ],
    'weekdays' => [
        '0' => 'Dimanche',
        '1' => 'Lundi',
        '2' => 'Mardi',
        '3' => 'Mercredi',
        '4' => 'Jeudi',
        '5' => 'Vendredi',
        '6' => 'Samedi',
    ],
];
