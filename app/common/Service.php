<?php

declare(strict_types=1);

namespace app\common;

/**
 * 应用服务基类（Webman 应用层实现，由 bootstrap / 启动流程调用）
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
