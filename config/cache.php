<?php

/**
 * Webman 缓存配置（webman/cache，基于 symfony/cache，兼容协程与非协程环境）
 * 文档：https://www.workerman.net/doc/webman/db/cache.html
 */
return [
    'default' => env('cache.driver', 'file'),
    'stores'  => [
        'file'  => [
            'driver' => 'file',
            'path'   => runtime_path('cache'),
        ],
        'array' => [
            'driver' => 'array',
        ],
    ],
];
