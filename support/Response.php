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

namespace support;

/**
 * Class Response
 * @package support
 *
 * 继承 think\Response 兼容层，使 response() 助手返回的响应满足 ThinkPHP 类型约束，
 * 并支持 header(array)/contentType()/options() 等 ThinkPHP 风格调用。
 */
class Response extends \think\Response
{

}
