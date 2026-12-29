<?php

declare(strict_types=1);

namespace app\common;

/**
 * Webman 应用层路径/上下文对象
 *
 * 用于替代 ThinkPHP App 实例作为事件参数或路径解析入口。
 * 无状态、每次实例化，不保存 Request 或请求级数据。
 */
class AppContext
{
    public function getBasePath(): string
    {
        return app_path() . DIRECTORY_SEPARATOR;
    }

    public function getRootPath(): string
    {
        return base_path() . DIRECTORY_SEPARATOR;
    }

    public function getRuntimePath(): string
    {
        return runtime_path() . DIRECTORY_SEPARATOR;
    }

    public function isDebug(): bool
    {
        return (bool)config('app.debug', false);
    }

    /**
     * 解析应用类（如 validate.auth.Admin）
     */
    public function parseClass(string $layer, string $name): string
    {
        $name  = str_replace('.', '\\', $name);
        $parts = array_map(fn($part) => ucfirst($part), explode('\\', $name));
        $app   = $this->currentAppName();
        return 'app\\' . $app . '\\' . $layer . '\\' . implode('\\', $parts);
    }

    public function currentAppName(): string
    {
        $request = function_exists('request') ? request() : null;
        $path    = $request ? trim((string)$request->path(), '/') : '';
        $first   = explode('/', $path)[0] ?? '';
        return in_array($first, ['admin', 'api'], true) ? $first : 'api';
    }
}
