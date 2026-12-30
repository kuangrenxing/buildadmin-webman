<?php

declare(strict_types=1);

namespace app\middleware;

use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;
use Webman\Limiter\Limiter;

/**
 * 访问频率限制（基于 Webman 官方限流器 webman/limiter）
 * 文档：https://www.workerman.net/doc/webman/components/rate-limiter.html
 *
 * 保留 BuildAdmin config/throttle.php 的配置语义，计数与窗口管理委托官方 Limiter。
 */
class Throttle implements MiddlewareInterface
{
    public function process(Request $request, callable $handler): Response
    {
        $config = config('throttle', []);
        if (!is_array($config)) {
            $config = [];
        }

        $rate = $config['visit_rate'] ?? null;
        if ($rate === null || $rate === '') {
            return $handler($request);
        }

        $methods = $config['visit_method'] ?? [];
        if (is_array($methods) && $methods && !in_array($request->method(), $methods, true)) {
            return $handler($request);
        }

        [$max, $window] = $this->parseRate((string)$rate);
        if ($max <= 0 || $window <= 0) {
            return $handler($request);
        }

        $ip     = $request->getRealIp() ?: 'unknown';
        if (Limiter::isIpWhiteListed($ip)) {
            return $handler($request);
        }

        $prefix = (string)($config['prefix'] ?? 'throttle_');
        $key    = $prefix . $ip;
        $now    = time();

        if (!Limiter::attempt($key, $max, $window)) {
            $wait = max(1, (int)(ceil($now / $window) * $window - $now));
            $fail = $config['visit_fail_response'] ?? null;
            if (is_callable($fail)) {
                $response = $fail($this, $request, $wait);
                if ($response instanceof Response) {
                    return $response;
                }
            }
            return new Response(429, ['Content-Type' => 'application/json; charset=utf-8'], json_encode([
                'code' => 0,
                'msg'  => 'Please do not request frequently. Try again in ' . $wait . ' seconds.',
                'time' => time(),
                'data' => null,
            ], JSON_UNESCAPED_UNICODE));
        }

        /** @var Response $response */
        $response = $handler($request);

        if (!empty($config['visit_enable_show_rate_limit'])) {
            $response = $response->withHeader('X-RateLimit-Limit', (string)$max)
                ->withHeader('X-RateLimit-Reset', (string)(ceil($now / $window) * $window));
        }

        return $response;
    }

    /**
     * 解析速率，如 120/m、20/h、300/d、200/300
     *
     * @return array{0:int,1:int}
     */
    protected function parseRate(string $rate): array
    {
        if (!str_contains($rate, '/')) {
            return [(int)$rate, 60];
        }
        [$max, $period] = explode('/', $rate, 2);
        $period = strtolower(trim($period));
        $window = match ($period) {
            's' => 1,
            'm' => 60,
            'h' => 3600,
            'd' => 86400,
            default => max(1, (int)$period),
        };
        return [(int)$max, $window];
    }
}
