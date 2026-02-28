<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Elasticsearch Hosts
    |--------------------------------------------------------------------------
    |
    | Here you may specify the host addresses of your Elasticsearch instances.
    | These will be used to connect to your Elasticsearch cluster. You can
    | specify multiple hosts if your cluster consists of multiple nodes.
    |
    */

    'hosts' => [
        env('ELASTICSEARCH_HOST', 'http://localhost:9200'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Elasticsearch Logging
    |--------------------------------------------------------------------------
    |
    | This option defines whether to log requests to Elasticsearch. This is 
    | useful for debugging purposes. If enabled, the logs will be stored in 
    | the location specified in the 'log_path' option below.
    |
    */

    'logging' => env('ELASTICSEARCH_LOGGING', false),

    /*
    |--------------------------------------------------------------------------
    | Elasticsearch Log Path
    |--------------------------------------------------------------------------
    |
    | If logging is enabled, this option defines the file path where logs will
    | be stored. Ensure the specified directory is writable by your web server.
    |
    */

    'log_path' => env('ELASTICSEARCH_LOG_PATH', storage_path('logs/elasticsearch.log')),

    /*
    |--------------------------------------------------------------------------
    | Elasticsearch Log Level
    |--------------------------------------------------------------------------
    |
    | This option defines the log level for Elasticsearch logs. Available 
    | options are: 'debug', 'info', 'notice', 'warning', 'error', 'critical',
    | 'alert', 'emergency'.
    |
    */

    'log_level' => env('ELASTICSEARCH_LOG_LEVEL', 'debug'),

];
