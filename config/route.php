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

// ==================== BuildAdmin API（ThinkPHP 风格 pathinfo 分发） ====================

Route::any('/admin[/{controller}[/{action}]]', function (support\Request $request, string $controller = '', string $action = '') {
    return \app\Dispatch::handle('admin', $request, $controller, $action);
});

// 多级控制器：/admin/{module}/{controller}/{action}，如 /admin/auth/admin/index、/admin/routine/config/edit
Route::any('/admin/{module}/{controller}/{action}', function (support\Request $request, string $module, string $controller, string $action) {
    return \app\Dispatch::handle('admin', $request, $module . '.' . $controller, $action);
});

Route::any('/api[/{controller}[/{action}]]', function (support\Request $request, string $controller = '', string $action = '') {
    return \app\Dispatch::handle('api', $request, $controller, $action);
});

Route::any('/api/{module}/{controller}/{action}', function (support\Request $request, string $module, string $controller, string $action) {
    return \app\Dispatch::handle('api', $request, $module . '.' . $controller, $action);
});

// 自定义后台入口（如 /admin_xxxx.php/auth/admin/index），统一按 admin 应用分发
Route::any('/{entry:[a-zA-Z0-9_\-]+\.php}[/{controller}[/{action}]]', function (support\Request $request, string $entry, string $controller = '', string $action = '') {
    if ($entry === 'index.php') {
        return new Response(404, [], 'Not Found');
    }
    return \app\Dispatch::handle('admin', $request, $controller, $action);
});

Route::any('/{entry:[a-zA-Z0-9_\-]+\.php}/{module}/{controller}/{action}', function (support\Request $request, string $entry, string $module, string $controller, string $action) {
    if ($entry === 'index.php') {
        return new Response(404, [], 'Not Found');
    }
    return \app\Dispatch::handle('admin', $request, $module . '.' . $controller, $action);
});

// ==================== 兜底 404（JSON，便于前端排查） ====================

Route::fallback(function (support\Request $request) {
    $path = '/' . ltrim((string)$request->path(), '/');
    if (str_starts_with($path, '/admin/') || str_starts_with($path, '/api/')) {
        $body = json_encode(['code' => 0, 'msg' => '404 Not Found: ' . $path, 'time' => time(), 'data' => null], JSON_UNESCAPED_UNICODE);
        return new Response(404, ['Content-Type' => 'application/json; charset=utf-8'], $body);
    }
    return new Response(404, ['Content-Type' => 'text/plain; charset=utf-8'], '404 Not Found');
});
