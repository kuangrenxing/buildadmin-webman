<?php

namespace app\common\middleware;

use Closure;
use Throwable;

use app\admin\model\AdminLog as AdminLogModel;

class AdminLog
{
    /**
     * 写入管理日志
     * @throws Throwable
     */
    public function handle($request, Closure $next)
    {
        $response = $next($request);
        if (($request->isPost() || $request->isDelete()) && config('buildadmin.auto_write_admin_log')) {
            AdminLogModel::instance()->record();
        }
        return $response;
    }
}