<?php

declare(strict_types=1);

namespace app\middleware;

use support\Cache;
use Webman\MiddlewareInterface;
use Webman\Http\Request;
use Webman\Http\Response;

/**
 * ThinkPHP Throttle 中间件兼容实现（固定窗口计数）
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

        [$max, $window] = $this->parseRate((string)$rate);
        if ($max <= 0 || $window <= 0) {
            return $handler($request);
        }

        $prefix = (string)($config['prefix'] ?? 'throttle_');
        $key    = $prefix . $request->getRealIp();
        $now    = time();
        $bucket = (int)floor($now / $window);

        $data = Cache::get($key);
        if (!is_array($data) || ($data['bucket'] ?? null) !== $bucket) {
            $data = ['bucket' => $bucket, 'count' => 0];
        }
        $data['count']++;
        Cache::set($key, $data, $window * 2);

        if ($data['count'] > $max) {
            $wait = max(1, ($bucket + 1) * $window - $now);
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
            $remaining = max(0, $max - $data['count']);
            $response = $response->withHeader('X-RateLimit-Limit', (string)$max)
                ->withHeader('X-RateLimit-Remaining', (string)$remaining)
                ->withHeader('X-RateLimit-Reset', (string)(($bucket + 1) * $window));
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
