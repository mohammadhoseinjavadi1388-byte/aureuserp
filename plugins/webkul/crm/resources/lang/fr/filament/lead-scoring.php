<?php

return [
    'automatic'   => 'Automatique',
    'reset'       => 'Utiliser la probabilité calculée',
    'convert-100' => 'Une piste à 100 % de probabilité ne peut pas être convertie. Baissez d\'abord sa probabilité.',

    'popover' => [
        'heading'         => 'Détails de la probabilité',
        'computed'        => 'Probabilité calculée',
        'basis'           => 'Mode de calcul',
        'team'            => 'Équipe commerciale',
        'no-team'         => 'Pas d\'équipe commerciale',
        'no-history'      => 'Pas encore assez d\'historique de gains et de pertes pour calculer une probabilité.',
        'limited-history' => 'L’historique est encore limité (:won gagnés, :lost perdus) : la probabilité est donc la part des enregistrements passés à cette étape qui ont été gagnés. Les détails de l’enregistrement comptent dès qu’il y a au moins :minimum gagnés et :minimum perdus.',
        'manual'          => 'La probabilité a été saisie à la main ; voici celle calculée.',
        'positives'       => 'Principaux facteurs positifs',
        'negatives'       => 'Principaux facteurs négatifs',
    ],

    'factors' => [
        'stage'         => 'Étape :value',
        'phone-valid'   => 'A un numéro de téléphone valide',
        'phone-invalid' => 'N\'a pas de numéro de téléphone valide',
        'email-valid'   => 'A une adresse e-mail valide',
        'email-invalid' => 'N\'a pas d\'adresse e-mail valide',
        'country'       => 'Situé en :value',
        'state'         => 'Situé en :value',
        'source'        => 'Provient de :value',
        'tag'           => 'Étiqueté :value',
    ],
];
