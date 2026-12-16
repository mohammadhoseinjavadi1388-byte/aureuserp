<?php

return [
    'title'      => 'Team goal',
    'navigation' => [
        'title' => 'Team goals',
        'group' => 'Points and goals',
    ],
    'form'       => [
        'title'              => 'Goal name',
        'metric'             => 'What is counted',
        'metric-helper-text' => 'A result that is undone later leaves the goal it was counted in, even after that goal has ended. A payment that earned no points because the salesperson recorded it themselves is not counted. While fewer than :count people have a part in the goal, the Today page shows only the percentage.',
        'locked-helper-text' => 'What is counted, the target and the first day cannot be changed once the goal has started.',
        'target'             => 'Target',
        'team'               => 'Sales team',
        'team-placeholder'   => 'Whole company',
        'team-helper-text'   => 'Leave empty to make this a goal for the whole company. The goal belongs to the company you are working in when you create it, or to the company of its team.',
        'starts-on'          => 'First day',
        'ends-on'            => 'Last day',
        'overlap'            => 'These days overlap the goal «:title». Today shows one goal at a time for each team, or for the whole company, so change the days or end that goal first.',
    ],
    'table'      => [
        'columns'  => [
            'title'     => 'Goal',
            'metric'    => 'What is counted',
            'team'      => 'Team',
            'company'   => 'Company',
            'progress'  => 'So far',
            'starts-on' => 'First day',
            'ends-on'   => 'Last day',
        ],
        'progress' => ':value of :target (:percent%)',
        'empty'    => [
            'heading'     => 'No team goal yet',
            'description' => 'Set one goal the whole team can move together. It shows on everyone\'s Today page.',
        ],
    ],
    'actions'    => [
        'create' => 'New team goal',
    ],
];
