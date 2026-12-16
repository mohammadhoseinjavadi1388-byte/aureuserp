<?php

return [
    'automatic'   => 'Automatic',
    'reset'       => 'Use computed probability',
    'convert-100' => 'A lead at 100% probability cannot be converted. Lower its probability first.',

    'popover' => [
        'heading'         => 'Probability details',
        'computed'        => 'Computed probability',
        'basis'           => 'How it is computed',
        'team'            => 'Sales team',
        'no-team'         => 'No sales team',
        'no-history'      => 'Not enough won and lost history yet to compute a probability.',
        'limited-history' => 'There is little history yet (:won won, :lost lost), so the probability is the share of past records at this stage that were won. The record\'s details count once there are at least :minimum won and :minimum lost records.',
        'manual'          => 'The probability was set by hand; this is the computed one.',
        'positives'       => 'Top Positives',
        'negatives'       => 'Top Negatives',
    ],

    'factors' => [
        'stage'         => ':value stage',
        'phone-valid'   => 'Has a valid phone number',
        'phone-invalid' => 'Has no valid phone number',
        'email-valid'   => 'Has a valid email address',
        'email-invalid' => 'Has no valid email address',
        'country'       => 'Located in :value',
        'state'         => 'Located in :value',
        'source'        => 'Comes from :value',
        'tag'           => 'Tagged :value',
    ],
];
