<?php
return [
    'routes' => [
        ['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
        ['name' => 'folder#list', 'url' => '/api/folders', 'verb' => 'GET'],
        ['name' => 'folder#media', 'url' => '/api/media', 'verb' => 'GET'],
    ],
];
