<?php

declare(strict_types=1);

namespace app;

use think\Event;
use think\Lang;
use Webman\Bootstrap;

/**
 * BuildAdmin 在 Webman 下的启动引导
 *
 * 负责：加载事件监听、注册模块服务、触发 AppInit、预热语言设置。
 */
class ThinkBootstrap implements Bootstrap
{
    public static function start($worker): void
    {
        // 默认语言（写入 Context；每个请求会由 LoadLangPack 重新设置）
        $defaultLang = config('lang.default_lang', 'zh-cn');
        Lang::reset();
        Lang::setLangSet((string)$defaultLang);

        // 加载应用事件（admin / api）
        foreach (['admin', 'api'] as $appName) {
            $eventFile = base_path() . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . $appName . DIRECTORY_SEPARATOR . 'event.php';
            if (!is_file($eventFile)) {
                continue;
            }
            $eventConfig = include $eventFile;
            if (!is_array($eventConfig)) {
                continue;
            }
            foreach (($eventConfig['listen'] ?? []) as $event => $listeners) {
                foreach ((array)$listeners as $listener) {
                    Event::listen((string)$event, $listener);
                }
            }
        }

        // ThinkORM v4 按字段类型决定自动时间戳格式，BuildAdmin 表结构统一使用 biginteger 时间戳，
        // 这里通过模型 maker 将 create_time / update_time 的写入类型统一为 int（仅在 worker 启动时注册一次）
        \think\Model::maker(function (\think\Model $model): void {
            // think-orm v4 默认开启自动时间戳；BuildAdmin 仅在显式声明 autoWriteTimestamp 的模型启用
            if (!property_exists($model, 'autoWriteTimestamp')) {
                $model->setOption('autoWriteTimestamp', false);
            }

            $type = $model->getOption('type', []);
            if (!is_array($type)) {
                $type = [];
            }
            foreach (['create_time', 'update_time'] as $field) {
                if (!isset($type[$field])) {
                    $type[$field] = 'int';
                }
            }
            $model->setOption('type', $type);
        });

        // 注册模块服务（AppInit 监听等）
        try {
            if (class_exists(\app\common\service\moduleService::class)) {
                (new \app\common\service\moduleService())->register();
            }
        } catch (\Throwable $e) {
            \think\Log::record('[ThinkBootstrap] moduleService register failed: ' . $e->getMessage(), 'warning');
        }

        // 触发应用初始化事件
        try {
            Event::trigger('AppInit');
        } catch (\Throwable $e) {
            \think\Log::record('[ThinkBootstrap] AppInit failed: ' . $e->getMessage(), 'warning');
        }
    }
}
