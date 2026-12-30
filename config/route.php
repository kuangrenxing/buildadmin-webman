<?php
/**
 * This file is part of webman.
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the MIT-LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @author    walkor<walkor@workerman.net>
 * @copyright walkor<walkor@workerman.net>
 * @link      http://www.workerman.net/
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 */

use Webman\Route;
use support\Response;

// ==================== 前端页面 / 安装检测 ====================

$serveFrontend = function (): Response {
    $installLock = public_path('install.lock');
    $installPage = public_path('install/index.html');
    $installed   = is_file($installLock) && trim((string)@file_get_contents($installLock)) === 'install-end';

    if (!$installed && is_file($installPage)) {
        return new Response(302, ['Location' => '/install/'], '');
    }

    $index = public_path('index.html');
    if (is_file($index)) {
        return (new Response())->file($index);
    }
    return new Response(404, ['Content-Type' => 'text/plain; charset=utf-8'], 'Frontend not built. Please run pnpm build in web/ and copy dist to public/.');
};

Route::get('/', $serveFrontend);
Route::get('/index.html', $serveFrontend);

$serveInstall = function (): Response {
    $installLock = public_path('install.lock');
    $installed   = is_file($installLock) && trim((string)@file_get_contents($installLock)) === 'install-end';
    if ($installed && is_file(public_path('index.html'))) {
        return new Response(302, ['Location' => '/index.html'], '');
    }
    $file = public_path('install/index.html');
    return is_file($file) ? (new Response())->file($file) : new Response(404, [], 'Install page not found');
};
Route::get('/install', $serveInstall);
Route::get('/install/', $serveInstall);
Route::get('/install/index.html', $serveInstall);

// ==================== 多应用默认路由 ====================
// /admin/{控制器}/{方法} 与 /api/{控制器}/{方法} 由 Webman 原生多应用默认路由解析，
// 支持多级控制器目录（如 /admin/auth/AdminLog/index -> app\admin\controller\auth\AdminLog::index）。
// BuildAdmin 的点号写法（auth.AdminLog）与自定义后台入口（admin_xxxx.php）在 support\Request::path() 归一化。

// ==================== 兜底 404（JSON，便于前端排查） ====================

Route::fallback(function (support\Request $request) {
    $path = '/' . ltrim((string)$request->path(), '/');
    if (str_starts_with($path, '/admin/') || str_starts_with($path, '/api/')) {
        $body = json_encode(['code' => 0, 'msg' => '404 Not Found: ' . $path, 'time' => time(), 'data' => null], JSON_UNESCAPED_UNICODE);
        return new Response(404, ['Content-Type' => 'application/json; charset=utf-8'], $body);
    }
    return new Response(404, ['Content-Type' => 'text/plain; charset=utf-8'], '404 Not Found');
});
