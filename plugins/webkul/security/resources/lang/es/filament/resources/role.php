<?php

return [
    'permission-descriptions' => [
        'view_any'         => 'Listar y explorar todos los registros.',
        'view'             => 'Ver un registro en detalle.',
        'create'           => 'Crear nuevos registros.',
        'update'           => 'Editar y guardar registros existentes.',
        'delete'           => 'Eliminar un registro.',
        'delete_any'       => 'Eliminar varios registros a la vez.',
        'force_delete'     => 'Eliminar permanentemente un registro (sin papelera).',
        'force_delete_any' => 'Eliminar permanentemente varios registros.',
        'restore'          => 'Restaurar un registro archivado.',
        'restore_any'      => 'Restaurar varios registros archivados.',
        'reorder'          => 'Cambiar el orden de los registros.',
    ],

    'form' => [
        'fields' => [
            'web'     => 'Web',
            'sanctum' => 'Sanctum',
        ],

        'plugins' => [
            'account'        => 'Cuentas',
            'accounting'     => 'Contabilidad',
            'analytic'       => 'Contabilidad analítica',
            'barcode'        => 'Código de barras',
            'blog'           => 'Blog',
            'chatter'        => 'Chatter',
            'contact'        => 'Contacto',
            'crm'            => 'CRM',
            'employee'       => 'Empleados',
            'field'          => 'Campos personalizados',
            'full-calendar'  => 'Calendario',
            'gamification'   => 'Puntos y objetivos',
            'inventory'      => 'Inventario',
            'invoice'        => 'Facturas',
            'maintenance'    => 'Mantenimiento',
            'manufacturing'  => 'Fabricación',
            'partner'        => 'Socios comerciales',
            'payment'        => 'Pagos',
            'plugin-manager' => 'Gestor de complementos',
            'point-of-sale'  => 'Punto de venta',
            'product'        => 'Productos',
            'project'        => 'Proyecto',
            'purchase'       => 'Compras',
            'recruitment'    => 'Contrataciones',
            'sale'           => 'Ventas',
            'security'       => 'Seguridad',
            'support'        => 'Soporte',
            'table-views'    => 'Vistas de tabla',
            'time-off'       => 'Ausencias',
            'timesheet'      => 'Partes de horas',
            'website'        => 'Sitio web',
        ],
    ],

    'notification' => [
        'system-role-delete' => [
            'title' => 'No se puede eliminar el rol del sistema',
            'body'  => 'Este es un rol del sistema y no se puede eliminar.',
        ],
    ],

    'table' => [
        'actions' => [
            'delete' => [
                'notification' => [
                    'title' => 'Rol eliminado',
                    'body'  => 'El rol se ha eliminado correctamente.',
                ],
            ],
        ],

        'bulk-actions' => [
            'delete' => [
                'notification' => [
                    'title' => 'Roles eliminados',
                    'body'  => 'Los roles seleccionados se han eliminado correctamente.',
                ],
            ],
        ],
    ],

    'system-roles' => [
        'admin'       => 'Administrador',
        'super-admin' => 'Superadministrador',
    ],
];
