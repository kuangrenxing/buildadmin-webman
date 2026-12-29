<?php

/**
 * 数据库配置（兼容 BuildAdmin 对 database.connections 的读取）
 *
 * Webman 的 ThinkORM 实际读取 config/think-orm.php，
 * 这里复用同一份连接配置，保证 TableManager、CRUD 生成器等读取 database.* 的代码一致。
 */
$orm = require __DIR__ . DIRECTORY_SEPARATOR . 'think-orm.php';

return [
    'default'     => $orm['default'] ?? 'mysql',
    'connections' => $orm['connections'] ?? [],
];
