<?php

// Shared build releases. The CakePHP version selectors also read this manifest.
return [
    'cakephp3' => [
        ['version' => '3.0', 'tag' => '3.0.19', 'mode' => 'no-vendor'],
        ['version' => '3.1', 'tag' => '3.1.14', 'mode' => 'no-vendor'],
        ['version' => '3.2', 'tag' => '3.2.14', 'mode' => 'update'],
        ['version' => '3.3', 'tag' => '3.3.16', 'mode' => 'update'],
        ['version' => '3.4', 'tag' => '3.4.14', 'mode' => 'update'],
        ['version' => '3.5', 'tag' => '3.5.18', 'mode' => 'update'],
        ['version' => '3.6', 'tag' => '3.6.15', 'mode' => 'update'],
        ['version' => '3.7', 'tag' => '3.7.9', 'mode' => 'update'],
        ['version' => '3.8', 'tag' => '3.8.13', 'mode' => 'update'],
        ['version' => '3.9', 'tag' => '3.9.10', 'mode' => 'update'],
        ['version' => '3.10', 'tag' => 'origin/3.x', 'mode' => 'update'],
    ],
    'cakephp4' => [
        ['version' => '4.0', 'tag' => '4.0.9', 'mode' => 'update'],
        ['version' => '4.1', 'tag' => '4.1.7', 'mode' => 'update'],
        ['version' => '4.2', 'tag' => '4.2.10', 'mode' => 'update'],
        ['version' => '4.3', 'tag' => '4.3.10', 'mode' => 'update'],
        ['version' => '4.4', 'tag' => '4.4.18', 'mode' => 'update'],
        ['version' => '4.5', 'tag' => '4.5.10', 'mode' => 'update'],
        ['version' => '4.6', 'tag' => 'origin/4.x', 'mode' => 'update'],
    ],
    'cakephp5' => [
        ['version' => '5.0', 'tag' => '5.0.11', 'mode' => 'update'],
        ['version' => '5.1', 'tag' => '5.1.9', 'mode' => 'update'],
        ['version' => '5.2', 'tag' => '5.2.15', 'mode' => 'update'],
        ['version' => '5.3', 'tag' => '5.3.7', 'mode' => 'update'],
        ['version' => '5.4', 'tag' => 'origin/5.x', 'mode' => 'update'],
    ],
    'cakephp6' => [
        ['version' => '6.0', 'tag' => 'origin/6.x', 'mode' => 'update'],
    ],
    'chronos' => [
        ['version' => '1.x', 'tag' => 'origin/1.x', 'mode' => 'update'],
        ['version' => '2.x', 'tag' => 'origin/2.x', 'mode' => 'update'],
        ['version' => '3.x', 'tag' => 'origin/3.x', 'mode' => 'update'],
    ],
    'elastic' => [
        ['version' => '2.x', 'tag' => 'origin/2.x', 'mode' => 'update'],
        ['version' => '3.x', 'tag' => 'origin/3.x', 'mode' => 'update'],
        ['version' => '4.x', 'tag' => 'origin/4.x', 'mode' => 'update'],
    ],
    'queue' => [
        ['version' => '1.x', 'tag' => 'origin/1.x', 'mode' => 'update'],
        ['version' => '2.x', 'tag' => 'origin/2.x', 'mode' => 'update'],
    ],
    'authentication' => [
        ['version' => '2.x', 'tag' => 'origin/2.x', 'mode' => 'update'],
        ['version' => '3.x', 'tag' => 'origin/3.x', 'mode' => 'update'],
        ['version' => '4.x', 'tag' => 'origin/4.x', 'mode' => 'update'],
    ],
    'authorization' => [
        ['version' => '2.x', 'tag' => 'origin/2.x', 'mode' => 'update'],
        ['version' => '3.x', 'tag' => 'origin/3.x', 'mode' => 'update'],
    ],
];
