<?php

namespace app\process;

use Psr\Log\LoggerInterface;
use Webman\App;
use Workerman\Worker;

/**
 * HTTP 进程：在 Webman\App 基础上增加请求数回收（类似 PHP-FPM max_requests）
 *
 * Workerman 主进程会在子进程 Worker::stopAll() 退出后立即拉起全新进程，
 * 用于兜底防御常驻内存下第三方扩展或业务代码的缓慢内存增长。
 * Windows 下无主进程自动拉起机制，因此仅在 Linux 启用。
 */
class Http extends App
{
    private int $requestCount = 0;

    private int $maxRequests = 0;

    public function __construct(string $requestClass, LoggerInterface $logger, string $appPath, string $publicPath)
    {
        parent::__construct($requestClass, $logger, $appPath, $publicPath);

        if (DIRECTORY_SEPARATOR === '/') {
            $this->maxRequests = max(0, (int)(config('process.webman.max_requests', 0) ?: 0));
        }
    }

    public function onMessage($connection, $request)
    {
        $result = parent::onMessage($connection, $request);

        if ($this->maxRequests > 0 && ++$this->requestCount >= $this->maxRequests) {
            Worker::stopAll();
        }

        return $result;
    }
}
