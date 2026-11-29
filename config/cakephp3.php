<?php

return [
    'Project' => [
        // Early 3.x releases use PHP 5 syntax, including curly-brace string offsets.
        'phpVersion' => '5.6',
        'namespaces' => 'Cake',
        'sourceDirs' => ['src', 'config'],
        'exclude' => [
            'classes' => [
                'Cake\Collection\CollectionTrait',
                'Cake\Collection\ExtractTrait',
                'Cake\Datasource\EntityTrait',
                'Cake\Datasource\QueryTrait',
                'Cake\I18n\DateFormatTrait',
            ],
        ],
        'repo' => 'https://github.com/cakephp/cakephp',
    ],

    'Twig' => [
        'templateDir' => 'templates',
        'globals' => [
            'project' => 'CakePHP',
            'release' => 'Red Velvet',
            'versions' => require __DIR__ . '/cakephp-versions.php',
        ],
    ],
];
