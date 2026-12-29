<?php

declare(strict_types=1);

namespace support\think;

use DateInterval;
use DateTimeInterface;
use think\CacheTag;

/**
 * webman/think-orm 的 ThinkCache 适配器所依赖的缓存实现。
 *
 * 底层统一使用 Webman 官方缓存组件 support\Cache（webman/cache，基于 symfony/cache），
 * 不再自行实现文件缓存，也不在进程内保存缓存数据。
 */
class Cache
{
    public static function get(string $key, mixed $default = null): mixed
    {
        return \support\Cache::get($key, $default);
    }

    public static function set(string $key, mixed $value, mixed $ttl = null): bool
    {
        return (bool)\support\Cache::set($key, $value, static::normalizeTtl($ttl));
    }

    public static function has(string $key): bool
    {
        return (bool)\support\Cache::has($key);
    }

    public static function delete(string $key): bool
    {
        return (bool)\support\Cache::delete($key);
    }

    public static function clear(): bool
    {
        return (bool)\support\Cache::clear();
    }

    public static function tag(string $name): CacheTag
    {
        return new CacheTag($name);
    }

    public static function inc(string $name, int|float $step = 1): mixed
    {
        $value = static::get($name, 0);
        $value = is_numeric($value) ? $value + $step : $step;
        static::set($name, $value);
        return $value;
    }

    public static function dec(string $name, int|float $step = 1): mixed
    {
        return static::inc($name, -$step);
    }

    public static function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $result = [];
        foreach ($keys as $key) {
            $result[$key] = static::get((string)$key, $default);
        }
        return $result;
    }

    public static function setMultiple(iterable $values, mixed $ttl = null): bool
    {
        foreach ($values as $key => $value) {
            static::set((string)$key, $value, $ttl);
        }
        return true;
    }

    public static function deleteMultiple(iterable $keys): bool
    {
        foreach ($keys as $key) {
            static::delete((string)$key);
        }
        return true;
    }

    /**
     * PSR-16 中 ttl=0 表示立即过期；ThinkPHP 中 expire=0 表示永久有效。
     * 这里将 0 归一化为 null（使用存储默认值，永久有效）。
     */
    protected static function normalizeTtl(mixed $ttl): mixed
    {
        if ($ttl instanceof DateInterval || $ttl instanceof DateTimeInterface) {
            return $ttl;
        }
        if ($ttl === null || $ttl === '' || (int)$ttl === 0) {
            return null;
        }
        return (int)$ttl;
    }
}
