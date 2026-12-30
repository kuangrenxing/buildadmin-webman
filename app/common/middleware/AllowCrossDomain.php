<?php

declare(strict_types=1);

namespace app\common\middleware;

use support\Request;
use support\Response;
use Webman\Http\Request as WebmanRequest;
use Webman\Http\Response as WebmanResponse;
use Webman\MiddlewareInterface;

/**
 * 跨域请求支持（Webman 原生中间件）
 * 安全起见，只支持配置中的域名
 */
class AllowCrossDomain implements MiddlewareInterface
{
    protected array $header = [
        'Access-Control-Allow-Credentials' => 'true',
        'Access-Control-Max-Age'           => 1800,
        'Access-Control-Allow-Methods'     => '*',
        'Access-Control-Allow-Headers'     => '*',
    ];

    public function process(WebmanRequest $request, callable $handler): WebmanResponse
    {
        $header = $this->header;

        $origin = $request->header('origin');
        if ($origin && !isset($header['Access-Control-Allow-Origin'])) {
            $info = parse_url($origin);

            // 获取跨域配置
            $corsDomain   = explode(',', (string)config('buildadmin.cors_request_domain'));
            $corsDomain[] = $request->host(true);

            if (in_array('*', $corsDomain) || in_array($origin, $corsDomain) || (isset($info['host']) && in_array($info['host'], $corsDomain))) {
                $header['Access-Control-Allow-Origin'] = $origin;
            }
        }

        if ($request->method() === 'OPTIONS') {
            return new Response(204, $header, '');
        }

        if ($request instanceof Request) {
            $request->allowCrossDomainHeaders = $header;
        }

        /** @var WebmanResponse $response */
        $response = $handler($request);
        return $response->withHeaders($header);
    }
}
