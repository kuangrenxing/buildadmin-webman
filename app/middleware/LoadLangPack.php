<?php

declare(strict_types=1);

namespace app\middleware;

use app\common\Lang;
use Webman\MiddlewareInterface;
use Webman\Http\Request;
use Webman\Http\Response;

/**
 * 多语言中间件（Webman 原生中间件）
 * 从请求头/查询参数解析语言，将请求级语言集合存入 support\Context，并加载对应应用语言包
 */
class LoadLangPack implements MiddlewareInterface
{
    public function process(Request $request, callable $handler): Response
    {
        $config = config('lang', []);
        if (!is_array($config)) {
            $config = [];
        }

        $allowList = $config['allow_lang_list'] ?? ['zh-cn', 'en'];
        $default   = $config['default_lang'] ?? 'zh-cn';
        $headerVar = $config['header_var'] ?? 'think-lang';
        $detectVar = $config['detect_var'] ?? 'lang';

        $lang = $request->header($headerVar);
        if (!$lang) {
            $lang = $request->get($detectVar);
        }
        if (!$lang || !in_array($lang, $allowList, true)) {
            $lang = $default;
        }

        Lang::reset();
        Lang::setLangSet((string)$lang);

        $app = is_string($request->app ?? null) ? $request->app : '';
        if ($app === '') {
            $app = explode('/', trim((string)$request->path(), '/'))[0] ?? '';
        }
        if (in_array($app, ['admin', 'api'], true)) {
            Lang::load(app_path() . DIRECTORY_SEPARATOR . $app . '/lang/' . $lang . '.php');
        }

        return $handler($request);
    }
}
