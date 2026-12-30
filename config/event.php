<?php

/**
 * Webman 官方事件组件配置（webman/event）
 * 文档：https://www.workerman.net/doc/webman/components/event.html
 *
 * 替代 BuildAdmin 原 app/admin/event.php 的 listen 定义；
 * 事件分发统一使用 Webman\Event\Event::emit() / dispatch() / on()。
 */
return [
    'AppInit'             => [],
    'backendInit'         => [
        [\app\common\event\Security::class, 'handle'],
    ],
    'frontendInit'        => [],
    'cacheClearAfter'     => [],
    'uploadConfigInit'    => [],
    'userRegisterSuccess' => [],
    'AttachmentInsert'    => [],
    'AttachmentDel'       => [],
];
