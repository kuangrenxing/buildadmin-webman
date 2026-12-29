<?php

declare(strict_types=1);

namespace think;

/**
 * ThinkPHP 缓存标签（兼容实现：clear 时清空文件缓存，保证配置缓存必然失效）
 */
class CacheTag
{
    protected string $tag;

    public function __construct(string $tag)
    {
        $this->tag = $tag;
    }

    public function clear(): bool
    {
        return Cache::clear();
    }

    public function append(string $key): void
    {
    }

    public function getTag(): string
    {
        return $this->tag;
    }
}
