<?php

declare(strict_types=1);

namespace think;

/**
 * ThinkPHP Log 兼容层
 *
 * 转发到 Webman 日志（support\Log），支持 record($msg, $level)。
 */
class Log
{
    public static function record(mixed $msg, string $type = 'info'): void
    {
        static::write($msg, $type);
    }

    public static function write(mixed $msg, string $level = 'info'): void
    {
        if (!is_string($msg)) {
            $msg = var_export($msg, true);
        }
        $level = strtolower($level);
        $map   = [
            'notice'    => 'notice',
            'warning'   => 'warning',
            'error'     => 'error',
            'critical'  => 'critical',
            'alert'     => 'alert',
            'emergency' => 'emergency',
            'debug'     => 'debug',
            'sql'       => 'debug',
        ];
        $method = $map[$level] ?? 'info';
        try {
            if (class_exists(\support\Log::class)) {
                \support\Log::channel('default')->{$method}($msg);
                return;
            }
        } catch (\Throwable) {
            // ignore
        }
        @error_log('[think-log] ' . $msg);
    }

    public static function info(mixed $msg): void
    {
        static::write($msg, 'info');
    }

    public static function error(mixed $msg): void
    {
        static::write($msg, 'error');
    }

    public static function warning(mixed $msg): void
    {
        static::write($msg, 'warning');
    }

    public static function debug(mixed $msg): void
    {
        static::write($msg, 'debug');
    }

    public static function save(): void
    {
    }
}
