<?php

declare(strict_types=1);

namespace app\middleware;

use app\common\middleware\AdminLog;
use app\common\middleware\AllowCrossDomain;
use think\middleware\LoadLangPack;
use think\middleware\Throttle;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

/**
 * 将 BuildAdmin（ThinkPHP 风格）中间件链适配到 Webman 中间件管道
 *
 * 顺序对齐 BuildAdmin：
 * - 全局：Throttle
 * - admin：AllowCrossDomain → AdminLog → LoadLangPack
 * - api：AllowCrossDomain → LoadLangPack
 */
class ThinkPipeline implements MiddlewareInterface
{
    public function process(Request $request, callable $handler): Response
    {
        $path = trim((string)$request->path(), '/');
        $app  = explode('/', $path)[0] ?? '';

        if (!in_array($app, ['admin', 'api'], true)) {
            return $handler($request);
        }

        $middlewares = [new Throttle(), new AllowCrossDomain()];
        if ($app === 'admin') {
            $middlewares[] = new AdminLog();
        }
        $middlewares[] = new LoadLangPack();

        $pipeline = array_reduce(
            array_reverse($middlewares),
            function (callable $next, object $middleware): callable {
                return function (Request $request) use ($middleware, $next): Response {
                    if ($middleware instanceof MiddlewareInterface) {
                        return $middleware->process($request, $next);
                    }
                    $response = $middleware->handle($request, $next);
                    return self::normalize($response);
                };
            },
            function (Request $request) use ($handler): Response {
                return self::normalize($handler($request));
            }
        );

        return $pipeline($request);
    }

    /**
     * 统一转换为 support\Response（具备 ThinkPHP 风格 header(array) 等方法）
     */
    public static function normalize(mixed $response): Response
    {
        if ($response instanceof \think\Response) {
            return $response;
        }
        if ($response instanceof Response) {
            return new \support\Response(
                $response->getStatusCode(),
                $response->getHeaders(),
                $response->rawBody()
            );
        }
        if (is_string($response)) {
            return new \support\Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $response);
        }
        if (is_array($response)) {
            return new \support\Response(200, ['Content-Type' => 'application/json; charset=utf-8'], json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
        if ($response === null) {
            return new \support\Response(200, [], '');
        }
        return new \support\Response(200, [], (string)$response);
    }
}
