<?php

declare(strict_types=1);

namespace think;

/**
 * ThinkPHP Service 基类兼容（BuildAdmin 的 AppService / moduleService 继承它）
 */
abstract class Service
{
    public function register(): void
    {
    }

    public function boot(): void
    {
    }
}
