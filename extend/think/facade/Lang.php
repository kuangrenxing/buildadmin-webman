<?php

declare(strict_types=1);

namespace think\facade;

use think\Facade;

/**
 * @see \think\Lang
 */
class Lang extends Facade
{
    protected static function getFacadeClass(): string
    {
        return \think\Lang::class;
    }
}
