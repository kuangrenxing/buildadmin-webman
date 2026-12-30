<?php

declare(strict_types=1);

namespace app;

use Webman\Bootstrap;
use Webman\Event\Event;

/**
 * BuildAdmin 在 Webman 下的启动引导
 *
 * 负责：注册模块服务、触发 AppInit。
 * 模型公共选项由 app\common\model\BaseModel::getBaseOptions() 定义，事件监听由官方 webman/event 通过 config/event.php 加载。
 */
class ThinkBootstrap implements Bootstrap
{
    public static function start($worker): void
    {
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
