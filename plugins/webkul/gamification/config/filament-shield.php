<?php

use Webkul\Gamification\Filament\Clusters\Settings\Resources\GoalResource;

$basic = ['view_any', 'view', 'create', 'update'];
$delete = ['delete', 'delete_any'];

return [
    'resources' => [
        'manage' => [
            GoalResource::class => [...$basic, ...$delete],
        ],
        'exclude' => [],
    ],
];
