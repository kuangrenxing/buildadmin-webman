<?php
/**
 * Webman ↔ ThinkPHP 兼容辅助函数
 * 通过 composer autoload.files 在框架启动早期加载，供 BuildAdmin 源码与兼容层使用。
 */

use think\helper\Str;

if (!function_exists('root_path')) {
    /**
     * 应用根目录路径（等价 ThinkPHP root_path）
     */
    function root_path(string $path = ''): string
    {
        $root = base_path() . DIRECTORY_SEPARATOR;
        return $path === '' ? $root : $root . ltrim($path, '/\\');
    }
}

if (!function_exists('env')) {
    /**
     * 读取 .env（兼容 Webman 的扁平 KEY=VALUE 与 BuildAdmin 的 [SECTION] KEY=VALUE 两种格式）
     */
    function env(string $key, mixed $default = null): mixed
    {
        static $env = null;
        if ($env === null) {
            $env = [];
            $file = base_path() . DIRECTORY_SEPARATOR . '.env';
            if (is_file($file)) {
                $parsed = @parse_ini_file($file, true, INI_SCANNER_RAW);
                if (is_array($parsed)) {
                    foreach ($parsed as $section => $item) {
                        if (is_array($item)) {
                            $prefix = strtolower((string)$section);
                            foreach ($item as $k => $v) {
                                $env[$prefix . '.' . strtolower((string)$k)] = $v;
                                $env[$prefix . '_' . strtolower((string)$k)] = $v;
                            }
                        } else {
                            $env[strtolower((string)$section)] = $item;
                        }
                    }
                }
            }
        }
        $k    = strtolower($key);
        $norm = str_replace('.', '_', $k);
        $value = $env[$k] ?? $env[$norm] ?? null;
        if ($value === null) {
            $value = getenv($key);
            if ($value === false) {
                $value = getenv(strtoupper($norm));
            }
            if ($value === false) {
                return $default;
            }
        }
        if (is_string($value)) {
            $lower = strtolower(trim($value));
            if ($lower === 'true' || $lower === '(true)') return true;
            if ($lower === 'false' || $lower === '(false)') return false;
            if ($lower === 'null' || $lower === '(null)') return null;
            if ($lower === 'empty' || $lower === '(empty)') return '';
        }
        return $value;
    }
}

if (!function_exists('app')) {
    /**
     * 获取应用实例（兼容 ThinkPHP app()）
     */
    function app(?string $name = null)
    {
        return \think\App::getInstance();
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
     * 触发事件（兼容 ThinkPHP event()）
     */
    function event(string $event, mixed $params = null): mixed
    {
        return \think\Event::trigger($event, $params);
    }
}
