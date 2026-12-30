<?php

declare(strict_types=1);

namespace support;

use support\UploadedFile;
use Webman\Http\Request as WebmanRequest;
use Webman\Http\UploadFile;

/**
 * ThinkPHP 风格 Request（兼容层）
 *
 * 继承 Webman\Http\Request，为 BuildAdmin 源码提供 param()/get()/post()/file()/
 * controller()/action()/server()/ip() 等 ThinkPHP 常用语义。
 * 注意：Webman 在路由分发时会为 $controller / $action 赋值，这里沿用这两个属性。
 */
class Request extends WebmanRequest
{
    /**
     * 当前控制器路径（如 auth/admin），由 BaseController 或分发器设置
     */
    public ?string $controllerPath = null;

    /**
     * 上传配置（BuildAdmin 约定）
     */
    public array $upload = [];

    /**
     * 跨域响应头暂存（AllowCrossDomain 中间件设置）
     */
    public array $allowCrossDomainHeaders = [];

    /**
     * 请求级鉴权 / 日志实例（BuildAdmin 约定，避免重复实例化）
     */
    public mixed $adminAuth = null;
    public mixed $userAuth = null;
    public mixed $adminLog = null;

    /**
     * 路由变量
     */
    public array $routeParams = [];

    /**
     * 默认输入过滤（对应 BuildAdmin app\Request 的 $filter = 'filter'）
     */
    protected string|array|false $thinkFilter = 'filter';

    /**
     * 请求时间戳
     */
    protected int $thinkRequestTime;

    public function __construct(string $buffer)
    {
        parent::__construct($buffer);
        $this->thinkRequestTime = time();
    }

    /**
     * 设置当前请求的默认过滤规则（兼容 ThinkPHP Request::filter）
     */
    public function filter(string|array|false $filter = ''): static
    {
        $this->thinkFilter = $filter;
        return $this;
    }

    /**
     * 设置路由变量
     */
    public function setRouteParams(array $params): void
    {
        $this->routeParams = $params;
    }

    /**
     * 获取路由变量
     */
    public function route(?string $name = null, mixed $default = null): mixed
    {
        if ($name === null || $name === '') {
            return $this->routeParams;
        }
        return $this->routeParams[$name] ?? $default;
    }

    /**
     * 获取请求参数（GET + POST + 路由）
     */
    public function param(?string $name = null, mixed $default = null, mixed $filter = ''): mixed
    {
        [$name, $type] = $this->parseNameType((string)$name);

        $data = array_merge($this->get(), $this->post(), $this->routeParams);

        if ($name === '') {
            return $this->applyFilter($data, $filter, $type);
        }

        if (!array_key_exists($name, $data)) {
            return $this->applyFilter($default, $filter, $type);
        }

        return $this->applyFilter($data[$name], $filter, $type);
    }

    /**
     * 获取请求参数（request 别名）
     */
    public function request(?string $name = null, mixed $default = null, mixed $filter = ''): mixed
    {
        return $this->param($name, $default, $filter);
    }

    /**
     * 获取 GET 参数
     */
    public function get(?string $name = null, mixed $default = null, mixed $filter = ''): mixed
    {
        [$name, $type] = $this->parseNameType((string)$name);
        $data = parent::get();

        if ($name === '' || $name === null) {
            return $this->applyFilter($data, $filter, $type);
        }
        if (!is_array($data) || !array_key_exists($name, $data)) {
            return $this->applyFilter($default, $filter, $type);
        }
        return $this->applyFilter($data[$name], $filter, $type);
    }

    /**
     * 获取 POST 参数（Webman 已解析 JSON / 表单 / multipart）
     */
    public function post(?string $name = null, mixed $default = null, mixed $filter = ''): mixed
    {
        [$name, $type] = $this->parseNameType((string)$name);
        $data = parent::post();

        if ($name === '' || $name === null) {
            return $this->applyFilter($data, $filter, $type);
        }
        if (!is_array($data) || !array_key_exists($name, $data)) {
            return $this->applyFilter($default, $filter, $type);
        }
        return $this->applyFilter($data[$name], $filter, $type);
    }

    /**
     * 获取上传文件（返回 think\file\UploadedFile）
     *
     * @return UploadedFile|UploadedFile[]|null
     */
    public function file(?string $name = null): array|null|UploadFile
    {
        $files = parent::file($name);
        if ($files === null) {
            return null;
        }
        if ($files instanceof UploadFile) {
            return $this->wrapUploadFile($files);
        }
        if (is_array($files)) {
            if ($name !== null && isset($files[0]) && $files[0] instanceof UploadFile) {
                return array_map(fn($f) => $this->wrapUploadFile($f), $files);
            }
            $result = [];
            foreach ($files as $key => $item) {
                if ($item instanceof UploadFile) {
                    $result[$key] = $this->wrapUploadFile($item);
                } elseif (is_array($item)) {
                    $result[$key] = array_map(fn($f) => $f instanceof UploadFile ? $this->wrapUploadFile($f) : $f, $item);
                } else {
                    $result[$key] = $item;
                }
            }
            return $result;
        }
        return $files;
    }

    protected function wrapUploadFile(UploadFile $file): UploadedFile
    {
        return new UploadedFile(
            $file->getPathname(),
            (string)$file->getUploadName(),
            (string)$file->getUploadMimeType(),
            (int)$file->getUploadErrorCode()
        );
    }

    /**
     * 获取客户端 IP
     */
    public function ip(): string
    {
        return $this->getRealIp();
    }

    /**
     * 获取请求路径（Webman 原生默认路由使用此值解析控制器）
     *
     * BuildAdmin 前端存在两类 ThinkPHP 风格的路径，这里在请求入口归一化为
     * Webman 多应用默认路由可识别的多级路径，避免自建分发器：
     *   /admin/auth.AdminLog/index        -> /admin/auth/AdminLog/index
     *   /admin_xxxx.php/auth.Rule/index   -> /admin/auth/Rule/index
     * 原始 URI 仍由 uri() 保留，供访问日志等使用。
     */
    public function path(): string
    {
        $path = parent::path();
        $segments = explode('/', trim($path, '/'));
        if (!$segments || $segments[0] === '') {
            return $path;
        }

        // 自定义后台入口：xxx.php 统一映射到 admin 应用
        if (preg_match('/^[a-zA-Z0-9_\-]+\.php$/', $segments[0]) && $segments[0] !== 'index.php') {
            $segments[0] = 'admin';
        }

        if (($segments[0] === 'admin' || $segments[0] === 'api') && isset($segments[1]) && str_contains($segments[1], '.')) {
            $segments[1] = str_replace('.', '/', $segments[1]);
        }

        return '/' . implode('/', $segments);
    }

    /**
     * 获取控制器名（Webman 默认路由赋值为 FQCN，转换为 BuildAdmin 风格）
     *
     * app\admin\controller\Ajax            -> Ajax
     * app\admin\controller\auth\AdminLog   -> auth.AdminLog
     * $convert=true 时返回小写
     */
    public function controller(bool $convert = false): string
    {
        $controller = is_string($this->controller) ? $this->controller : '';
        if (str_contains($controller, '\\controller\\')) {
            $relative = explode('\\controller\\', $controller, 2)[1];
            $parts    = explode('\\', $relative);
            $class    = array_pop($parts);
            $controller = ($parts ? implode('.', $parts) . '.' : '') . ucfirst($class);
        }
        return $convert ? strtolower($controller) : $controller;
    }

    /**
     * 获取操作名（$convert=true 时返回小写）
     */
    public function action(bool $convert = false): string
    {
        $action = is_string($this->action) ? $this->action : '';
        return $convert ? strtolower($action) : $action;
    }

    /**
     * 获取 $_SERVER 风格数据
     */
    public function server(?string $name = null, mixed $default = null): mixed
    {
        if ($name === null || $name === '') {
            return $this->buildServerArray();
        }
        $key = strtoupper($name);
        if (str_starts_with($key, 'HTTP_')) {
            $header = strtolower(str_replace('_', '-', substr($key, 5)));
            $value  = $this->header($header);
            return $value ?? $default;
        }
        return match ($key) {
            'REQUEST_METHOD'   => $this->method(),
            'REQUEST_URI'      => '/' . ltrim($this->uri(), '/'),
            'REQUEST_TIME'     => $this->thinkRequestTime,
            'REQUEST_TIME_FLOAT' => (float)$this->thinkRequestTime,
            'QUERY_STRING'     => $this->queryString(),
            'SERVER_PROTOCOL'  => 'HTTP/1.1',
            'SERVER_SOFTWARE'  => 'Workerman/Webman',
            'SERVER_NAME'      => (string)($this->host(true) ?? 'localhost'),
            'HTTP_HOST'        => (string)($this->header('host') ?? ''),
            'REMOTE_ADDR'      => $this->getRemoteIp(),
            'REMOTE_PORT'      => $this->getRemotePort(),
            'SERVER_PORT'      => $this->getLocalPort(),
            'CONTENT_TYPE'     => (string)($this->header('content-type') ?? ''),
            'CONTENT_LENGTH'   => (string)($this->header('content-length') ?? ''),
            'HTTPS'            => $this->isSsl() ? 'on' : 'off',
            default            => $default,
        };
    }

    protected function buildServerArray(): array
    {
        $headers = $this->header();
        $server  = [];
        if (is_array($headers)) {
            foreach ($headers as $k => $v) {
                $server['HTTP_' . strtoupper(str_replace('-', '_', $k))] = $v;
            }
        }
        return array_merge($server, [
            'REQUEST_METHOD'  => $this->method(),
            'REQUEST_URI'     => '/' . ltrim($this->uri(), '/'),
            'QUERY_STRING'    => $this->queryString(),
            'REQUEST_TIME'    => $this->thinkRequestTime,
            'SERVER_SOFTWARE' => 'Workerman/Webman',
            'SERVER_NAME'     => (string)($this->host(true) ?? 'localhost'),
            'SERVER_PORT'     => $this->getLocalPort(),
            'REMOTE_ADDR'     => $this->getRemoteIp(),
            'REMOTE_PORT'     => $this->getRemotePort(),
            'HTTPS'           => $this->isSsl() ? 'on' : 'off',
            'CONTENT_TYPE'    => (string)($this->header('content-type') ?? ''),
            'CONTENT_LENGTH'  => (string)($this->header('content-length') ?? ''),
        ]);
    }

    public function isOptions(): bool
    {
        return $this->method() === 'OPTIONS';
    }

    public function isDelete(): bool
    {
        return $this->method() === 'DELETE';
    }

    public function isPut(): bool
    {
        return $this->method() === 'PUT';
    }

    public function isHead(): bool
    {
        return $this->method() === 'HEAD';
    }

    public function isPatch(): bool
    {
        return $this->method() === 'PATCH';
    }

    public function isJson(): bool
    {
        $contentType = (string)($this->header('content-type') ?? '');
        return str_contains(strtolower($contentType), 'json');
    }

    /**
     * Webman 常驻进程不经过 CGI/FPM
     */
    public function isCgi(): bool
    {
        return false;
    }

    public function isSsl(): bool
    {
        $proto = strtolower((string)($this->header('x-forwarded-proto') ?? ''));
        if ($proto === 'https') {
            return true;
        }
        return $this->header('x-forwarded-ssl') === 'on';
    }

    /**
     * 当前请求根地址，如 http://localhost:8787
     */
    public function root(bool $domain = false): string
    {
        $scheme = $this->isSsl() ? 'https' : 'http';
        $host   = $this->host() ?: 'localhost';
        return $scheme . '://' . $host;
    }

    public function contentType(): string
    {
        return (string)($this->header('content-type') ?? '');
    }

    public function pathinfo(): string
    {
        return $this->path();
    }

    /**
     * 解析 name/type 语法，例如 quickSearch/s、limit/d、search/a
     *
     * @return array{0:string,1:string}
     */
    protected function parseNameType(string $name): array
    {
        $type = '';
        if ($name !== '' && str_contains($name, '/')) {
            [$name, $type] = explode('/', $name, 2);
        }
        return [$name, $type];
    }

    protected function castType(mixed $value, string $type): mixed
    {
        if ($type === '') {
            return $value;
        }
        return match ($type) {
            's'     => is_scalar($value) || $value === null ? (string)$value : $value,
            'd', 'i' => (int)$value,
            'f'     => (float)$value,
            'b'     => (bool)$value,
            'a'     => is_array($value) ? $value : (is_string($value) && is_array($decoded = json_decode($value, true)) ? $decoded : (array)$value),
            default => $value,
        };
    }

    /**
     * 应用输入过滤（默认使用 BuildAdmin 的 filter() 函数）
     */
    protected function applyFilter(mixed $value, mixed $filter = '', string $type = ''): mixed
    {
        if ($type !== '') {
            $value = $this->castType($value, $type);
        }

        if ($filter === null || $filter === '') {
            $filter = $this->thinkFilter;
        }
        if ($filter === false || $filter === '' || $filter === null) {
            return $value;
        }

        $filters = is_array($filter) ? $filter : explode(',', (string)$filter);
        foreach ($filters as $fn) {
            $fn = trim((string)$fn);
            if ($fn === '' || $fn === '0') {
                continue;
            }
            if ($fn === 'filter' && !function_exists('filter')) {
                continue;
            }
            if (is_callable($fn)) {
                $value = $this->filterRecursive($value, $fn);
            }
        }
        return $value;
    }

    protected function filterRecursive(mixed $value, callable $fn): mixed
    {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $value[$k] = $this->filterRecursive($v, $fn);
            }
            return $value;
        }
        if (is_string($value)) {
            return $fn($value);
        }
        return $value;
    }
}
