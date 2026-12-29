<?php

declare(strict_types=1);

namespace think;

/**
 * ThinkPHP App 兼容层（最小实现）
 *
 * 常驻内存约束：
 * - 本类为进程级单例，只保存无请求状态的共享对象（Lang / Config 访问器）。
 * - 当前请求一律通过 Webman 请求上下文读取（request() 助手），不在单例中保存 Request 引用，
 *   避免跨请求污染与内存滞留。
 */
class App
{
    protected static ?App $instance = null;

    /**
     * 语言管理器（内部状态存于 Webman Context，随请求销毁）
     */
    public Lang $lang;

    /**
     * 配置对象（提供 get()）
     */
    public object $config;

    public static function getInstance(): static
    {
        if (static::$instance === null) {
            static::$instance = new static();
        }
        return static::$instance;
    }

    public function __construct()
    {
        $this->lang   = new Lang();
        $this->config = new class {
            public function get(string $key = '', mixed $default = null): mixed
            {
                return Config::get($key, $default);
            }
        };
    }

    /**
     * 获取当前请求（来自 Webman 请求上下文，请求结束自动回收）
     */
    public function getRequest(): ?\Webman\Http\Request
    {
        if (function_exists('request')) {
            $request = request();
            if ($request instanceof \Webman\Http\Request) {
                return $request;
            }
        }
        return null;
    }

    /**
     * 兼容 ThinkPHP 的 setRequest 调用
     *
     * Webman 由框架维护请求上下文，这里不保存任何引用。
     */
    public function setRequest(mixed $request): void
    {
    }

    public function __get(string $name): mixed
    {
        if ($name === 'request') {
            return $this->getRequest();
        }
        return null;
    }

    public function __isset(string $name): bool
    {
        return $name === 'request' && $this->getRequest() !== null;
    }

    /**
     * 应用目录（app/）
     */
    public function getBasePath(): string
    {
        return app_path() . DIRECTORY_SEPARATOR;
    }

    /**
     * 项目根目录
     */
    public function getRootPath(): string
    {
        return base_path() . DIRECTORY_SEPARATOR;
    }

    /**
     * 运行时目录
     */
    public function getRuntimePath(): string
    {
        return runtime_path() . DIRECTORY_SEPARATOR;
    }

    /**
     * ThinkPHP 框架目录（兼容占位）
     */
    public function getThinkPath(): string
    {
        return base_path() . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR;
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
        $parts = explode('\\', $name);
        $parts = array_map(fn($part) => ucfirst($part), $parts);
        $app   = $this->currentAppName();
        return 'app\\' . $app . '\\' . $layer . '\\' . implode('\\', $parts);
    }

    public function currentAppName(): string
    {
        $request = $this->getRequest();
        $path    = $request ? trim((string)$request->path(), '/') : '';
        $first   = explode('/', $path)[0] ?? '';
        return in_array($first, ['admin', 'api'], true) ? $first : 'api';
    }

    public function exists(string $name): bool
    {
        return false;
    }
}
