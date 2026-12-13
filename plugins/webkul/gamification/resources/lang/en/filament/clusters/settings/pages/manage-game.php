<?php

return [
    'title'    => 'Points and chain',
    'sections' => [
        'points'    => [
            'title'       => 'Points for each result',
            'description' => 'Only results the system can check are scored. Set a rule to 0 to switch it off.',
        ],
        'fair-play' => [
            'title'       => 'Fair play',
            'description' => 'These limits stop points that one person could give to themselves.',
        ],
        'chain'     => [
            'title'       => 'Chain of kept days',
            'description' => 'A day is kept when a person finishes one of their things for that day or earns points.',
        ],
        'goal'      => [
            'title' => 'Team goal',
        ],
    ],
    'form'     => [
        'two-person-rule'               => 'Money results need a second person',
        'two-person-rule-helper-text'   => 'A paid invoice scores only when someone other than the salesperson recorded the payment.',
        'self-made-delay'               => 'Waiting time for self-made work (minutes)',
        'self-made-delay-helper-text'   => 'A task or activity a person created for themselves scores only if it existed this long before it was finished.',
        'daily-cap'                     => 'Daily limit: :rule',
        'work-days'                     => 'Working days',
        'forgiveness'                   => 'Forgiven days in any 30 days',
        'forgiveness-helper-text'       => 'A missed working day does not break the chain while forgiven days are left.',
        'timezone'                      => 'Time zone of the day',
        'timezone-helper-text'          => 'A day starts and ends at midnight in this time zone.',
        'show-goal-amounts'             => 'Show money amounts of the team goal to everyone',
        'show-goal-amounts-helper-text' => 'When off, a money goal shows only a percentage on the Today page.',
    ],
    'weekdays' => [
        '0' => 'Sunday',
        '1' => 'Monday',
        '2' => 'Tuesday',
        '3' => 'Wednesday',
        '4' => 'Thursday',
        '5' => 'Friday',
        '6' => 'Saturday',
    ],
];
