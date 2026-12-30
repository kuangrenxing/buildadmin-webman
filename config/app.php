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

use support\Request;

return [
    'debug' => filter_var(getenv('APP_DEBUG') ?: 'true', FILTER_VALIDATE_BOOLEAN),
    'error_reporting' => E_ALL,
    'default_timezone' => getenv('APP_DEFAULT_TIMEZONE') ?: 'Asia/Shanghai',
    'request_class' => Request::class,
    'public_path' => base_path() . DIRECTORY_SEPARATOR . 'public',
    'runtime_path' => base_path(false) . DIRECTORY_SEPARATOR . 'runtime',
    // BuildAdmin 控制器类名无 Controller 后缀，交由 Webman 原生默认路由解析
    'controller_suffix' => '',
    'controller_reuse' => false,

    // BuildAdmin 后台入口配置页会读写 app_map；Webman 路由不依赖此键，
    // 任意 xxx.php 后台入口由 support\Request::path() 归一化到 admin 应用。
    'app_map' => [],
];
