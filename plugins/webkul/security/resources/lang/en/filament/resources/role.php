<?php

return [
    'permission-descriptions' => [
        'view_any'         => 'List and browse all records.',
        'view'             => 'View a single record in detail.',
        'create'           => 'Create new records.',
        'update'           => 'Edit and save existing records.',
        'delete'           => 'Delete a single record.',
        'delete_any'       => 'Delete multiple records at once.',
        'force_delete'     => 'Permanently delete a record.',
        'force_delete_any' => 'Permanently delete multiple records.',
        'restore'          => 'Restore a single archived record.',
        'restore_any'      => 'Restore multiple archived records.',
        'reorder'          => 'Change the sort order of records.',
    ],

    'form' => [
        'fields' => [
            'web'     => 'Web',
            'sanctum' => 'Sanctum',
        ],

        'plugins' => [
            'account'        => 'Account',
            'accounting'     => 'Accounting',
            'analytic'       => 'Analytic',
            'barcode'        => 'Barcode',
            'blog'           => 'Blog',
            'chatter'        => 'Chatter',
            'contact'        => 'Contact',
            'crm'            => 'Crm',
            'employee'       => 'Employee',
            'field'          => 'Field',
            'full-calendar'  => 'FullCalendar',
            'gamification'   => 'Gamification',
            'inventory'      => 'Inventory',
            'invoice'        => 'Invoice',
            'maintenance'    => 'Maintenance',
            'manufacturing'  => 'Manufacturing',
            'partner'        => 'Partner',
            'payment'        => 'Payment',
            'plugin-manager' => 'PluginManager',
            'point-of-sale'  => 'PointOfSale',
            'product'        => 'Product',
            'project'        => 'Project',
            'purchase'       => 'Purchase',
            'recruitment'    => 'Recruitment',
            'sale'           => 'Sale',
            'security'       => 'Security',
            'support'        => 'Support',
            'table-views'    => 'TableViews',
            'time-off'       => 'TimeOff',
            'timesheet'      => 'Timesheet',
            'website'        => 'Website',
        ],
    ],

    'notification' => [
        'system-role-delete' => [
            'title' => 'System Role Cannot Be Deleted',
            'body'  => 'This is a system role and cannot be deleted.',
        ],
    ],

    'table' => [
        'actions' => [
            'delete' => [
                'notification' => [
                    'title' => 'Role deleted',
                    'body'  => 'The role has been deleted successfully.',
                ],
            ],
        ],

        'bulk-actions' => [
            'delete' => [
                'notification' => [
                    'title' => 'Roles deleted',
                    'body'  => 'The selected roles have been deleted successfully.',
                ],
            ],
        ],
    ],

    'system-roles' => [
        'admin'       => 'Administrator',
        'super-admin' => 'Super Administrator',
    ],
];
