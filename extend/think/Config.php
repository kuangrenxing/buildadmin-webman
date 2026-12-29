<?php

declare(strict_types=1);

namespace think;

use support\Context;
use Webman\Config as WebmanConfig;

/**
 * ThinkPHP Config 兼容层
 *
 * 读取 Webman 配置（config/*.php）；运行时覆盖（如 set_timezone / 安装期数据库配置）
 * 保存在 Webman Context 中，仅对当前请求生效，不污染后续请求，也不会无限增长。
 */
class Config
{
    protected const CONTEXT_KEY = 'think.config.overrides';

    protected static function overrides(): array
    {
        $overrides = Context::get(self::CONTEXT_KEY);
        return is_array($overrides) ? $overrides : [];
    }

    protected static function save(array $overrides): void
    {
        Context::set(self::CONTEXT_KEY, $overrides);
    }

    public static function get(?string $key = null, mixed $default = null): mixed
    {
        $overrides = static::overrides();
        if ($key === null || $key === '') {
            return array_replace_recursive(WebmanConfig::get() ?: [], $overrides);
        }
        if (static::hasOverride($overrides, $key)) {
            return static::getOverride($overrides, $key, $default);
        }
        return WebmanConfig::get($key, $default);
    }

    public static function set(array $config, string $name = ''): void
    {
        if ($name !== '') {
            $config = [$name => $config];
        }
        $overrides = static::overrides();
        foreach ($config as $key => $value) {
            $overrides[$key] = is_array($value) && isset($overrides[$key]) && is_array($overrides[$key])
                ? array_replace_recursive($overrides[$key], $value)
                : $value;
        }
        static::save($overrides);
    }

    public static function has(string $key): bool
    {
        return static::get($key, '__think_config_missing__') !== '__think_config_missing__';
    }

    public static function reset(): void
    {
        static::save([]);
    }

    protected static function hasOverride(array $overrides, string $key): bool
    {
        $value = $overrides;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return false;
            }
            $value = $value[$segment];
        }
        return true;
    }

    protected static function getOverride(array $overrides, string $key, mixed $default): mixed
    {
        $value = $overrides;
        foreach (explode('.', $key) as $segment) {
            $value = $value[$segment];
        }
        return $value;
    }
}
