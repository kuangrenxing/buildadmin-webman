<?php
/**
 * ThinkORM 配置（Webman 插件 webman/think-orm）
 * 环境变量由官方 vlucas/phpdotenv 组件加载，文档：https://www.workerman.net/doc/webman/components/env.html
 */

return [
    'default' => getenv('DATABASE_DRIVER') ?: 'mysql',
    'connections' => [
        'mysql' => [
            'type' => getenv('DATABASE_TYPE') ?: 'mysql',
            'hostname' => getenv('DATABASE_HOSTNAME') ?: '127.0.0.1',
            'database' => getenv('DATABASE_DATABASE') ?: 'buildadmin_webman',
            'username' => getenv('DATABASE_USERNAME') ?: 'root',
            'password' => getenv('DATABASE_PASSWORD') ?: '123456',
            'hostport' => getenv('DATABASE_HOSTPORT') ?: '3306',
            'params' => [
                \PDO::ATTR_TIMEOUT => 3,
            ],
            'charset' => getenv('DATABASE_CHARSET') ?: 'utf8mb4',
            'prefix' => getenv('DATABASE_PREFIX') ?: 'ba_',
            'deploy' => 0,
            'rw_separate' => false,
            'master_num' => 1,
            'slave_no' => '',
            'fields_strict' => true,
            'break_reconnect' => true,
            'trigger_sql' => filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOLEAN),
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
    // Phinx 迁移记录表（不含前缀，实际表名由 prefix + migration_table 组成，与 bin/migrate.php 保持一致）
    'migration_table' => 'migrations',
];
