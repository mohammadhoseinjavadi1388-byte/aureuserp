<?php

return [
    'permission-descriptions' => [
        'view_any'         => 'Listar e navegar por todos os registros.',
        'view'             => 'Ver um registro em detalhe.',
        'create'           => 'Criar novos registros.',
        'update'           => 'Editar e salvar registros existentes.',
        'delete'           => 'Excluir um registro.',
        'delete_any'       => 'Excluir vários registros de uma vez.',
        'force_delete'     => 'Excluir permanentemente um registro (sem lixeira).',
        'force_delete_any' => 'Excluir permanentemente vários registros.',
        'restore'          => 'Restaurar um registro arquivado.',
        'restore_any'      => 'Restaurar vários registros arquivados.',
        'reorder'          => 'Alterar a ordem de classificação dos registros.',
    ],

    'form' => [
        'fields' => [
            'web'     => 'Web',
            'sanctum' => 'Sanctum',
        ],

        'plugins' => [
            'account'        => 'Contas',
            'accounting'     => 'Contabilidade',
            'analytic'       => 'Contabilidade analítica',
            'barcode'        => 'Código de barras',
            'blog'           => 'Blog',
            'chatter'        => 'Conversas',
            'contact'        => 'Contatos',
            'crm'            => 'CRM',
            'employee'       => 'Colaboradores',
            'field'          => 'Campos personalizados',
            'full-calendar'  => 'Calendário',
            'gamification'   => 'Pontos e metas',
            'inventory'      => 'Estoque',
            'invoice'        => 'Faturas',
            'maintenance'    => 'Manutenção',
            'manufacturing'  => 'Produção',
            'partner'        => 'Parceiros',
            'payment'        => 'Pagamentos',
            'plugin-manager' => 'Gerenciador de plugins',
            'point-of-sale'  => 'Ponto de Venda',
            'product'        => 'Produtos',
            'project'        => 'Projetos',
            'purchase'       => 'Compras',
            'recruitment'    => 'Recrutamento',
            'sale'           => 'Vendas',
            'security'       => 'Segurança',
            'support'        => 'Suporte',
            'table-views'    => 'Visualizações de tabela',
            'time-off'       => 'Ausências',
            'timesheet'      => 'Apontamentos de horas',
            'website'        => 'Site',
        ],
    ],

    'notification' => [
        'system-role-delete' => [
            'title' => 'Função do sistema não pode ser excluída',
            'body'  => 'Esta é uma função do sistema e não pode ser excluída.',
        ],
    ],

    'table' => [
        'actions' => [
            'delete' => [
                'notification' => [
                    'title' => 'Função excluída',
                    'body'  => 'A função foi excluída com sucesso.',
                ],
            ],
        ],

        'bulk-actions' => [
            'delete' => [
                'notification' => [
                    'title' => 'Funções excluídas',
                    'body'  => 'As funções selecionadas foram excluídas com sucesso.',
                ],
            ],
        ],
    ],

    'system-roles' => [
        'admin'       => 'Administrador',
        'super-admin' => 'Superadministrador',
    ],
];
