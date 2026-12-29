<?php

declare(strict_types=1);

namespace think\facade;

use think\Facade;

/**
 * @see \think\Cache
 */
class Cache extends Facade
{
    protected static function getFacadeClass(): string
    {
        return \think\Cache::class;
    }
}
