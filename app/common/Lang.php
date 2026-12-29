<?php

declare(strict_types=1);

namespace app\common;

use support\Context;

/**
 * ThinkPHP Lang 兼容层
 *
 * 常驻内存约束：语言集合属于请求级状态，统一存放在 Webman Context 中，
 * 由框架在请求结束后自动销毁，不使用静态属性跨请求保存。
 */
class Lang
{
    protected const CONTEXT_KEY = 'think.lang';

    /**
     * 读取当前请求的语言状态（不存在时初始化）
     */
    protected static function state(): array
    {
        $state = Context::get(self::CONTEXT_KEY);
        if (!is_array($state)) {
            $state = static::freshState();
            Context::set(self::CONTEXT_KEY, $state);
        }
        return $state;
    }

    protected static function freshState(): array
    {
        return [
            'langSet'   => (string)config('lang.default_lang', 'zh-cn'),
            'langArray' => [],
            'loaded'    => [],
        ];
    }

    protected static function save(array $state): void
    {
        Context::set(self::CONTEXT_KEY, $state);
    }

    public static function getLangSet(): string
    {
        return (string)(static::state()['langSet'] ?? 'zh-cn');
    }

    public static function setLangSet(string $lang): void
    {
        $state            = static::state();
        $state['langSet'] = $lang;
        static::save($state);
    }

    /**
     * 加载语言包文件
     */
    public static function load(array|string $files): void
    {
        $files = is_array($files) ? $files : [$files];
        $state = static::state();
        $dirty = false;
        foreach ($files as $file) {
            if (!$file || !is_file($file) || isset($state['loaded'][$file])) {
                continue;
            }
            $state['loaded'][$file] = true;
            $data = include $file;
            if (is_array($data)) {
                $state['langArray'] = array_merge($state['langArray'], $data);
            }
            $dirty = true;
        }
        if ($dirty) {
            static::save($state);
        }
    }

    /**
     * 获取翻译
     */
    public static function get(string $name = '', array $vars = [], string $lang = ''): mixed
    {
        if ($name === '') {
            return $name;
        }
        $state = static::state();
        $value = $state['langArray'][$name] ?? null;
        if ($value === null) {
            return $name;
        }
        if ($vars) {
            try {
                return vsprintf((string)$value, $vars);
            } catch (\Throwable) {
                return str_replace('%s', (string)reset($vars), (string)$value);
            }
        }
        return $value;
    }

    /**
     * 直接设置翻译键值
     */
    public static function set(array $array): void
    {
        $state              = static::state();
        $state['langArray'] = array_merge($state['langArray'], $array);
        static::save($state);
    }

    /**
     * 重置当前请求的语言状态
     */
    public static function reset(): void
    {
        static::save(static::freshState());
    }
}
