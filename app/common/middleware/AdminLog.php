<?php

declare(strict_types=1);

namespace app\common\middleware;

use app\admin\model\AdminLog as AdminLogModel;
use Throwable;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

/**
 * 写入管理日志（Webman 原生中间件）
 */
class AdminLog implements MiddlewareInterface
{
    public function process(Request $request, callable $handler): Response
    {
        /** @var Response $response */
        $response = $handler($request);
        if (($request->method() === 'POST' || $request->method() === 'DELETE') && config('buildadmin.auto_write_admin_log')) {
            try {
                AdminLogModel::instance()->record();
            } catch (Throwable $e) {
                \support\Log::channel('default')->error('[AdminLog] ' . $e->getMessage());
            }
        }
        return $response;
    }
}
