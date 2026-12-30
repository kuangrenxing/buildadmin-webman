<?php

/**
 * Webman 缓存配置（webman/cache，基于 symfony/cache，兼容协程与非协程环境）
 * 文档：https://www.workerman.net/doc/webman/db/cache.html
 */
return [
    'default' => getenv('CACHE_DRIVER') ?: 'file',
    'stores'  => [
        'file'  => [
            'driver' => 'file',
            'path'   => runtime_path('cache'),
        ],
        'redis' => [
            'driver'     => 'redis',
            'connection' => 'default',
        ],
        // 进程内数组缓存无淘汰机制，常驻内存下持续写入会导致内存增长，仅用于单元测试
        'array' => [
            'driver' => 'array',
        ],
    ],
];
