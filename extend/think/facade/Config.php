<?php

declare(strict_types=1);

namespace think\facade;

use think\Facade;

/**
 * @see \think\Config
 */
class Config extends Facade
{
    protected static function getFacadeClass(): string
    {
        return \think\Config::class;
    }
}
