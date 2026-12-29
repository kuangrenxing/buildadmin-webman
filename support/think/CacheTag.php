<?php

declare(strict_types=1);

namespace support\think;

/**
 * 缓存标签兼容包装：底层使用 Webman 官方缓存 support\Cache
 */
class CacheTag
{
    protected string $tag;

    public function __construct(string $tag)
    {
        $this->tag = $tag;
    }

    public function set(string $key, mixed $value, mixed $ttl = null): bool
    {
        return \support\think\Cache::set($key, $value, $ttl);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return \support\think\Cache::get($key, $default);
    }

    public function delete(string $key): bool
    {
        return \support\think\Cache::delete($key);
    }

    public function clear(): bool
    {
        return \support\Cache::clear();
    }

    public function getTag(): string
    {
        return $this->tag;
    }
}
