<?php

declare(strict_types=1);

namespace think\facade;

use think\Facade;

/**
 * @see \think\Log
 */
class Log extends Facade
{
    protected static function getFacadeClass(): string
    {
        return \think\Log::class;
    }
}
