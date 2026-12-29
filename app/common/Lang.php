<?php

declare(strict_types=1);

namespace app\common;

use support\Context;

/**
 * BuildAdmin 语言包适配层（基于 Webman 原生 support\Translation）
 *
 * 常驻内存约束：
 * - 语言资源目录（静态配置数据）由 Webman 原生 support\Translation::instance() 持有；
 * - 当前请求的语言集合与语言集名称存放于 Webman Context，随请求结束销毁；
 * - 不同语言使用独立 domain（ba:<locale>）避免 Symfony 回退目录串扰。
 */
class Lang
{
    protected const CONTEXT_KEY = 'think.lang';

    /**
     * 已注册到原生 Translation 的语言包文件（进程级静态配置，只登记一次，避免重复 addResource 造成内存增长）
     * @var array<string,true>
     */
    protected static array $registeredFiles = [];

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
     * 当前语言对应的 Webman 原生 Translation domain
     */
    protected static function domain(string $locale): string
    {
        return 'ba:' . $locale;
    }

    /**
     * 从语言包文件路径推断 locale（支持 zh-cn.php 与 zh-cn/auth/group.php）
     */
    protected static function localeFromFile(string $file): string
    {
        $allow = (array)config('lang.allow_lang_list', ['zh-cn', 'en']);
        $name  = pathinfo($file, PATHINFO_FILENAME);
        if (in_array($name, $allow, true)) {
            return $name;
        }
        $parts  = explode(DIRECTORY_SEPARATOR, dirname($file));
        $parent = end($parts);
        return in_array($parent, $allow, true) ? (string)$parent : '';
    }

    /**
     * 加载语言包文件：注册到 Webman 原生 support\Translation，并保留请求级兜底字典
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
            $locale = static::localeFromFile((string)$file);
            if ($locale !== '' && !isset(static::$registeredFiles[$file])) {
                \support\Translation::instance()->addResource('phpfile', (string)$file, $locale, static::domain($locale));
                static::$registeredFiles[$file] = true;
            }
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
     * 获取翻译：优先读取 Webman 原生 Translation 目录，兜底请求级字典
     */
    public static function get(string $name = '', array $vars = [], string $lang = ''): mixed
    {
        if ($name === '') {
            return $name;
        }
        $state    = static::state();
        $langSet  = $lang ?: (string)($state['langSet'] ?? 'zh-cn');
        $value    = null;
        $domain   = static::domain($langSet);
        try {
            $catalogue = \support\Translation::instance()->getCatalogue($langSet);
            if ($catalogue->has($name, $domain)) {
                $value = $catalogue->get($name, $domain);
            }
        } catch (\Throwable) {
            // 原生目录不可用时回退到请求级字典
        }
        if ($value === null) {
            $value = $state['langArray'][$name] ?? null;
        }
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
