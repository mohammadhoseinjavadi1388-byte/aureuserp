<?php

return [
    'permission-descriptions' => [
        'view_any'         => 'Lister et parcourir tous les enregistrements.',
        'view'             => 'Voir un enregistrement en détail.',
        'create'           => 'Créer de nouveaux enregistrements.',
        'update'           => 'Modifier et sauvegarder les enregistrements existants.',
        'delete'           => 'Supprimer un enregistrement.',
        'delete_any'       => 'Supprimer plusieurs enregistrements à la fois.',
        'force_delete'     => 'Supprimer définitivement un enregistrement (sans corbeille).',
        'force_delete_any' => 'Supprimer définitivement plusieurs enregistrements.',
        'restore'          => 'Restaurer un enregistrement archivé.',
        'restore_any'      => 'Restaurer plusieurs enregistrements archivés.',
        'reorder'          => 'Modifier l\'ordre de tri des enregistrements.',
    ],

    'form' => [
        'fields' => [
            'web'     => 'Web',
            'sanctum' => 'Sanctum',
        ],

        'plugins' => [
            'account'        => 'Comptes',
            'accounting'     => 'Comptabilité',
            'analytic'       => 'Comptabilité analytique',
            'barcode'        => 'Code-barres',
            'blog'           => 'Blog',
            'chatter'        => 'Chatter',
            'contact'        => 'Contact',
            'crm'            => 'CRM',
            'employee'       => 'Employés',
            'field'          => 'Champs personnalisés',
            'full-calendar'  => 'Calendrier',
            'gamification'   => 'Points et objectifs',
            'inventory'      => 'Inventaire',
            'invoice'        => 'Factures',
            'maintenance'    => 'Maintenance',
            'manufacturing'  => 'Fabrication',
            'partner'        => 'Partenaires',
            'payment'        => 'Paiements',
            'plugin-manager' => 'Gestionnaire de plugins',
            'point-of-sale'  => 'Point de vente',
            'product'        => 'Produits',
            'project'        => 'Projet',
            'purchase'       => 'Achats',
            'recruitment'    => 'Recrutements',
            'sale'           => 'Ventes',
            'security'       => 'Sécurité',
            'support'        => 'Support',
            'table-views'    => 'Vues de tableau',
            'time-off'       => 'Congés',
            'timesheet'      => 'Feuilles de temps',
            'website'        => 'Site web',
        ],
    ],

    'notification' => [
        'system-role-delete' => [
            'title' => 'Le rôle système ne peut pas être supprimé',
            'body'  => 'Il s’agit d’un rôle système et il ne peut pas être supprimé.',
        ],
    ],

    'table' => [
        'actions' => [
            'delete' => [
                'notification' => [
                    'title' => 'Rôle supprimé',
                    'body'  => 'Le rôle a été supprimé avec succès.',
                ],
            ],
        ],

        'bulk-actions' => [
            'delete' => [
                'notification' => [
                    'title' => 'Rôles supprimés',
                    'body'  => 'Les rôles sélectionnés ont été supprimés avec succès.',
                ],
            ],
        ],
    ],

    'system-roles' => [
        'admin'       => 'Administrateur',
        'super-admin' => 'Super administrateur',
    ],
];
