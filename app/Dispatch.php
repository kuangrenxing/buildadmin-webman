<?php

declare(strict_types=1);

namespace app;

use ReflectionMethod;
use support\Request;
use Webman\Http\Response;
use think\db\exception\DataNotFoundException;
use think\db\exception\ModelNotFoundException;
use think\db\exception\PDOException;
use app\common\exception\HttpException;
use app\common\exception\HttpResponseException;
use think\exception\ValidateException;
use Throwable;

/**
 * ThinkPHP 多应用风格分发器
 *
 * URL 约定（与 BuildAdmin 前端一致）：
 *   /admin/{controller}/{action}   controller 支持 module.Controller（如 auth.AdminLog）或单级（如 ajax）
 *   /api/{controller}/{action}
 */
class Dispatch
{
    public static function admin(Request $request, string $controller = '', string $action = ''): Response
    {
        return self::handle('admin', $request, $controller, $action);
    }

    public static function api(Request $request, string $controller = '', string $action = ''): Response
    {
        return self::handle('api', $request, $controller, $action);
    }

    public static function handle(string $app, Request $request, string $controller = '', string $action = ''): Response
    {
        $controller = trim($controller, '/');
        $action     = trim($action, '/');
        if ($controller === '') {
            $controller = 'Index';
        }
        if ($action === '') {
            $action = 'index';
        }

        $class = self::resolveClass($app, $controller);
        if (!$class || !class_exists($class)) {
            return self::notFound("Controller not found: {$app}/{$controller}");
        }

        if (!self::isValidAction($class, $action)) {
            return self::notFound("Action not found: {$app}/{$controller}/{$action}");
        }

        // 写入请求级属性（请求对象随本次请求回收；不写入单例/静态存储）
        $request->controller = $controller;
        $request->action     = $action;

        try {
            /** @var object $instance */
            $instance = new $class();
            $result   = $instance->$action();
            return \app\middleware\ThinkPipeline::normalize($result);
        } catch (HttpResponseException $e) {
            return \app\middleware\ThinkPipeline::normalize($e->getResponse());
        } catch (ValidateException $e) {
            return self::jsonError($e->getError() ?: $e->getMessage(), 0, 200);
        } catch (HttpException $e) {
            return self::jsonError($e->getMessage(), 0, $e->getStatusCode());
        } catch (ModelNotFoundException|DataNotFoundException $e) {
            return self::jsonError($e->getMessage(), 0, 200);
        } catch (PDOException $e) {
            self::logError($e);
            return self::jsonError($e->getMessage(), 0, 200);
        } catch (Throwable $e) {
            self::logError($e);
            $msg = $e->getMessage();
            if (config('app.debug', false)) {
                $msg .= ' (' . $e->getFile() . ':' . $e->getLine() . ')';
            }
            return self::jsonError($msg, 0, 500);
        }
    }

    /**
     * 解析控制器类名
     */
    public static function resolveClass(string $app, string $controller): ?string
    {
        $segments = explode('.', $controller);
        $classPart = array_pop($segments);
        $classPart = ucfirst($classPart);
        $sub       = array_map(fn($part) => strtolower($part), $segments);

        $namespace = 'app\\' . $app . '\\controller';
        if ($sub) {
            $namespace .= '\\' . implode('\\', $sub);
        }
        return $namespace . '\\' . $classPart;
    }

    protected static function isValidAction(string $class, string $action): bool
    {
        if ($action === '' || str_starts_with($action, '__')) {
            return false;
        }
        if (!method_exists($class, $action)) {
            return false;
        }
        try {
            $method = new ReflectionMethod($class, $action);
        } catch (Throwable) {
            return false;
        }
        return $method->isPublic() && !$method->isAbstract() && !$method->isStatic();
    }

    protected static function notFound(string $msg): Response
    {
        return self::jsonError($msg, 0, 404);
    }

    protected static function jsonError(string $msg, int $code = 0, int $status = 200): Response
    {
        $body = json_encode([
            'code' => $code,
            'msg'  => $msg,
            'time' => time(),
            'data' => null,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($body === false) {
            $body = '{"code":' . $code . ',"msg":"Internal Server Error","time":' . time() . ',"data":null}';
        }
        return new Response($status, ['Content-Type' => 'application/json; charset=utf-8'], $body);
    }

    protected static function logError(Throwable $e): void
    {
        try {
            \support\Log::channel('default')->error('[Dispatch] ' . $e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        } catch (Throwable) {
            @error_log('[Dispatch] ' . $e->getMessage());
        }
    }
}
