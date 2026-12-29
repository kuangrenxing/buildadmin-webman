<?php

declare(strict_types=1);

namespace app\common;

use ReflectionFunction;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionUnionType;

/**
 * ThinkPHP Event 兼容层
 *
 * 支持 listen()/trigger()，并按 ThinkPHP 容器习惯为监听器注入 Request。
 */
class Event
{
    protected static array $listeners = [];

    public static function listen(string|array $event, mixed $listener = null): void
    {
        if (is_array($event)) {
            foreach ($event as $evt => $list) {
                static::listen($evt, $list);
            }
            return;
        }
        if ($listener === null) {
            return;
        }
        // 监听器仅在 worker 启动期注册，这里做去重，防止重复触发导致闭包/实例累积
        if (in_array($listener, static::$listeners[$event] ?? [], true)) {
            return;
        }
        static::$listeners[$event][] = $listener;
    }

    public static function trigger(string $event, mixed $params = null): mixed
    {
        $listeners = static::$listeners[$event] ?? [];
        $result    = null;
        foreach ($listeners as $listener) {
            $result = static::dispatch($listener, $params);
            if ($result === false) {
                break;
            }
        }
        return $result;
    }

    public static function has(string $event): bool
    {
        return !empty(static::$listeners[$event]);
    }

    public static function clear(): void
    {
        static::$listeners = [];
    }

    protected static function dispatch(mixed $listener, mixed $params): mixed
    {
        if ($listener instanceof \Closure || (is_array($listener) && is_callable($listener))) {
            $args = is_array($params) ? $params : [$params];
            return $listener(...array_values($args));
        }

        if (is_string($listener)) {
            if (!class_exists($listener)) {
                return null;
            }
            $instance = new $listener();
            $method   = method_exists($instance, 'handle') ? 'handle' : (method_exists($instance, '__invoke') ? '__invoke' : null);
            if ($method === null) {
                return null;
            }
            return static::invoke([$instance, $method], $params);
        }

        if (is_object($listener)) {
            $method = method_exists($listener, 'handle') ? 'handle' : (method_exists($listener, '__invoke') ? '__invoke' : null);
            if ($method === null) {
                return null;
            }
            return static::invoke([$listener, $method], $params);
        }
        return null;
    }

    /**
     * 调用监听器：如果参数类型是 Request 且传入参数不匹配，则注入当前请求
     */
    protected static function invoke(callable $callable, mixed $params): mixed
    {
        try {
            $ref = is_array($callable) ? new ReflectionMethod($callable[0], $callable[1]) : new ReflectionFunction($callable);
        } catch (\Throwable) {
            return $callable(...(is_array($params) ? array_values($params) : [$params]));
        }

        $provided = is_array($params) ? array_values($params) : [$params];
        $args     = [];
        $index    = 0;
        foreach ($ref->getParameters() as $parameter) {
            $type = $parameter->getType();
            $typeName = null;
            if ($type instanceof ReflectionNamedType) {
                $typeName = $type->getName();
            } elseif ($type instanceof ReflectionUnionType) {
                foreach ($type->getTypes() as $t) {
                    if ($t instanceof ReflectionNamedType) {
                        $typeName = $t->getName();
                        break;
                    }
                }
            }

            if ($typeName && (is_a($typeName, \Webman\Http\Request::class, true) || is_a($typeName, self::class, true))) {
                $args[] = function_exists('request') ? request() : null;
                continue;
            }

            if (array_key_exists($index, $provided)) {
                $args[] = $provided[$index];
                $index++;
            } elseif ($parameter->isDefaultValueAvailable()) {
                $args[] = $parameter->getDefaultValue();
            } else {
                $args[] = null;
            }
        }
        return $callable(...$args);
    }
}
