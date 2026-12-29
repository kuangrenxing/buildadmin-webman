<?php

declare(strict_types=1);

namespace think\facade;

use think\Facade;

/**
 * @see \think\Event
 */
class Event extends Facade
{
    protected static function getFacadeClass(): string
    {
        return \think\Event::class;
    }
}
