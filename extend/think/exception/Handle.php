<?php

declare(strict_types=1);

namespace think\exception;

use Throwable;

/**
 * ThinkPHP 异常处理基类占位（BuildAdmin 的 app\ExceptionHandle 继承它；Webman 下由自身异常处理器接管）
 */
class Handle
{
    protected mixed $app;

    protected array $ignoreReport = [];

    public function report(Throwable $exception): void
    {
    }

    public function render(mixed $request, Throwable $e): mixed
    {
        return null;
    }
}
