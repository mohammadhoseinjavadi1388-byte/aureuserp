<?php

return [
    'navigation' => [
        'title' => 'Relatórios',
        'group' => 'Estoque',
    ],

    'moves' => [
        'model-label'        => 'linha de movimentação',
        'plural-model-label' => 'linhas de movimentação',

        'navigation' => [
            'title' => 'Histórico de movimentações',
        ],

        'filters' => [
            'product-category'     => 'Categoria de produto',
            'source-location'      => 'Local de origem',
            'destination-location' => 'Local de destino',
            'package'              => 'Embalagem',
            'lot'                  => 'Número de lote/série',
            'package-type'         => 'Tipo de embalagem',
        ],

        'groups' => [
            'product'   => 'Produto',
            'status'    => 'Status',
            'date'      => 'Data',
            'operation' => 'Operação',
            'location'  => 'Localização',
            'category'  => 'Categoria',
        ],
    ],

    'quantities' => [
        'model-label'        => 'quantidade de produto',
        'plural-model-label' => 'quantidades de produto',

        'navigation' => [
            'title' => 'Locais',
        ],

        'filters' => [
            'warehouse'        => 'Armazém',
            'location'         => 'Localização',
            'product-category' => 'Categoria de produto',
            'storage-category' => 'Categoria de armazenamento',
            'package'          => 'Embalagem',
            'lot'              => 'Número de lote/série',
            'package-type'     => 'Tipo de embalagem',
        ],

        'groups' => [
            'product'          => 'Produto',
            'product-category' => 'Categoria de produto',
            'location'         => 'Localização',
            'storage-category' => 'Categoria de armazenamento',
            'lot'              => 'Número de lote/série',
            'package'          => 'Embalagem',
            'company'          => 'Empresa',
        ],
    ],
];
