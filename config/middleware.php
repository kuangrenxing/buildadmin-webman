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

/**
 * Webman 原生多应用中间件配置
 * 执行顺序：全局中间件 -> 应用中间件（admin / api）
 */
return [
    '' => [
        \app\middleware\Throttle::class,
    ],
    'admin' => [
        \app\common\middleware\AllowCrossDomain::class,
        \app\common\middleware\AdminLog::class,
        \app\middleware\LoadLangPack::class,
    ],
    'api' => [
        \app\common\middleware\AllowCrossDomain::class,
        \app\middleware\LoadLangPack::class,
    ],
];
