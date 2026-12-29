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
 * 全局中间件
 * BuildAdmin 的 ThinkPHP 风格中间件链由 app\middleware\ThinkPipeline 统一驱动：
 * Throttle → AllowCrossDomain → AdminLog（仅 admin）→ LoadLangPack
 */
return [
    '' => [
        \app\middleware\ThinkPipeline::class,
    ],
];
