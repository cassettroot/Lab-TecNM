<?php

$defaultDataDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'database';
$dataDir = env('LABKEEP_DATA_DIR', $defaultDataDir);
if (!preg_match('/^(?:[A-Za-z]:[\\\\\\/]|\\/)/', $dataDir)) {
    $dataDir = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . $dataDir) ?: $defaultDataDir;
}

return [
    'default' => env('DB_CONNECTION', 'inventario'),

    'inventories' => [
        'inventario' => $dataDir . DIRECTORY_SEPARATOR . 'inventario.db',
        'oficina' => $dataDir . DIRECTORY_SEPARATOR . 'oficina.db',
        'sistemas' => $dataDir . DIRECTORY_SEPARATOR . 'sistemas.db',
    ],

    'connections' => [
        'inventario' => [
            'driver' => 'sqlite',
            'database' => $dataDir . DIRECTORY_SEPARATOR . 'inventario.db',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
        'oficina' => [
            'driver' => 'sqlite',
            'database' => $dataDir . DIRECTORY_SEPARATOR . 'oficina.db',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
        'sistemas' => [
            'driver' => 'sqlite',
            'database' => $dataDir . DIRECTORY_SEPARATOR . 'sistemas.db',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
        'users' => [
            'driver' => 'sqlite',
            'database' => $dataDir . DIRECTORY_SEPARATOR . 'inventario.db',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
    ],

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],
];
