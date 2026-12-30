<?php

declare(strict_types=1);

namespace app;

use Webman\Bootstrap;
use Webman\Event\Event;

/**
 * BuildAdmin 在 Webman 下的启动引导
 *
 * 负责：ThinkORM v4 时间戳适配、注册模块服务、触发 AppInit。
 * 事件监听由官方 webman/event 通过 config/event.php 加载。
 */
class ThinkBootstrap implements Bootstrap
{
    public static function start($worker): void
    {
        // 所有时间字段已统一为 DATETIME，并由数据库维护默认值与自动更新：
        // create_time DEFAULT CURRENT_TIMESTAMP、update_time DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        // 关闭 ThinkORM 自动时间戳，避免 ORM 写入 int 或带微秒的字符串覆盖数据库默认值（仅在 worker 启动时注册一次）
        \think\Model::maker(function (\think\Model $model): void {
            $model->setOption('autoWriteTimestamp', false);
        });

        // 注册模块服务（AppInit 监听等）
        try {
            if (class_exists(\app\common\service\moduleService::class)) {
                (new \app\common\service\moduleService())->register();
            }
        } catch (\Throwable $e) {
            \support\Log::channel('default')->warning('[ThinkBootstrap] moduleService register failed: ' . $e->getMessage());
        }

        // 触发应用初始化事件
        try {
            Event::emit('AppInit', null);
        } catch (\Throwable $e) {
            \support\Log::channel('default')->warning('[ThinkBootstrap] AppInit failed: ' . $e->getMessage());
        }
    }
}
