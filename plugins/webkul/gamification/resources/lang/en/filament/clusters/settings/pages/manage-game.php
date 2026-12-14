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
            'description' => 'Nothing a person can create and finish alone ever scores: each result needs work someone else gave, or proof someone else recorded. These settings tune those checks.',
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
        'two-person-rule-helper-text'   => 'A paid invoice scores only when the salesperson recorded no more than half of the money paid on it. Money matched from a bank statement counts as recorded by someone else. A sales order always needs its first invoice posted by someone other than its salesperson, whatever this switch says.',
        'self-made-delay'               => 'Waiting time for work given by someone else (minutes)',
        'self-made-delay-helper-text'   => 'A task or activity scores only when someone else made it for the person, and only once it has existed this long; on a task, the person must also have been on it this long. Tasks and activities people make for themselves never score; ticking one as one of their three things for today still keeps their chain.',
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
