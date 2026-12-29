<?php

declare(strict_types=1);

namespace think;

/**
 * ThinkPHP Cache 兼容入口
 *
 * 统一委托给 support\think\Cache，底层为 Webman 官方缓存组件 support\Cache（webman/cache）。
 */
class Cache extends \support\think\Cache
{
}
