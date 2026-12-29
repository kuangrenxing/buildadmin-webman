<?php
/**
 * ThinkORM 配置（Webman 插件 webman/think-orm）
 * 兼容 BuildAdmin 的 .env [DATABASE] 配置段
 */

return [
    'default' => env('database.driver', 'mysql'),
    'connections' => [
        'mysql' => [
            'type' => env('database.type', 'mysql'),
            'hostname' => env('database.hostname', '127.0.0.1'),
            'database' => env('database.database', 'buildadmin_webman'),
            'username' => env('database.username', 'root'),
            'password' => env('database.password', '123456'),
            'hostport' => env('database.hostport', '3306'),
            'params' => [
                \PDO::ATTR_TIMEOUT => 3,
            ],
            'charset' => env('database.charset', 'utf8mb4'),
            'prefix' => env('database.prefix', 'ba_'),
            'deploy' => 0,
            'rw_separate' => false,
            'master_num' => 1,
            'slave_no' => '',
            'fields_strict' => true,
            'break_reconnect' => true,
            'trigger_sql' => (bool)env('app_debug', false),
            'fields_cache' => false,
            // 连接池配置
            'pool' => [
                'max_connections' => 5,
                'min_connections' => 1,
                'wait_timeout' => 3,
                'idle_timeout' => 60,
                'heartbeat_interval' => 50,
            ],
        ],
    ],
    'paginator' => '',
];
