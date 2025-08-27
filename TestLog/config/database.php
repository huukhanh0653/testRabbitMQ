<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | This application does not use database connections.
    | All configurations are disabled to avoid dependencies.
    |
    */

    'default' => env('DB_CONNECTION', null),

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Database connections are disabled in this application.
    | All data is handled via file storage and RabbitMQ.
    |
    */

    'connections' => [
        // No database connections configured
    ],

    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | Migrations are disabled in this application.
    |
    */

    'migrations' => [
        'table' => env('DB_MIGRATION_TABLE', 'migrations'),
        'update_date_on_publish' => env('DB_MIGRATION_UPDATE_DATE_ON_PUBLISH', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis configurations are disabled.
    |
    */

    'redis' => [
        // No Redis configuration
    ],

];
