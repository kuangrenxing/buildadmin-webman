<?php
/**
 * Webman ↔ ThinkPHP 兼容辅助函数
 * 通过 composer autoload.files 在框架启动早期加载，供 BuildAdmin 源码与兼容层使用。
 */

use think\helper\Str;

if (!function_exists('root_path')) {
    /**
     * 应用根目录路径（委托 Webman 原生 base_path，保留尾随分隔符以兼容 BuildAdmin 拼接）
     */
    function root_path(string $path = ''): string
    {
        return rtrim(base_path($path), '/\\') . DIRECTORY_SEPARATOR;
    }
}

if (!function_exists('parse_name')) {
    /**
     * 字符串命名风格转换（兼容 ThinkPHP parse_name）
     * type=0 驼峰转下划线；type=1 下划线转驼峰（小驼峰）
     */
    function parse_name(string $name, int $type = 0, string|bool $delimiter = '_'): string
    {
        if ($type) {
            return Str::camel($name);
        }
        return Str::snake($name);
    }
}

if (!function_exists('event')) {
    /**
     * 触发事件（委托 Webman 官方事件组件 webman/event）
     */
    function event(string $event, mixed $params = null): array|null
    {
        return \Webman\Event\Event::emit($event, $params);
    }
}
