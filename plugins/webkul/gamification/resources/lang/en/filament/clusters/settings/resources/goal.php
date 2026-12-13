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
        'locked-helper-text' => 'What is counted, the target and the first day cannot be changed once the goal has started.',
        'target'             => 'Target',
        'team'               => 'Sales team',
        'team-placeholder'   => 'Whole company',
        'team-helper-text'   => 'Leave empty to make this a goal for everyone.',
        'starts-on'          => 'First day',
        'ends-on'            => 'Last day',
    ],
    'table'      => [
        'columns'  => [
            'title'     => 'Goal',
            'metric'    => 'What is counted',
            'team'      => 'Team',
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
