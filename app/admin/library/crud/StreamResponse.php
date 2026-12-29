<?php

namespace app\admin\library\crud;

use Closure;
use Psr\Http\Message\StreamInterface;
use support\Response;
use Throwable;
use Workerman\Timer;

/**
 * Server-Sent Events 流式响应（Webman 版）
 *
 * 通过 Webman 响应返回 SSE 响应头，再在事件循环的延迟回调中把上游数据
 * 逐行写入当前请求连接，不使用 echo/ob_flush/flush 直接输出。
 */
class StreamResponse extends Response
{
    public function __construct(?Closure $callback = null, int $code = 200)
    {
        parent::__construct($code, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache',
            'Connection'        => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ], '');

        if ($callback === null) {
            return;
        }

        $request    = function_exists('request') ? request() : null;
        $connection = $request?->connection;
        if (!$connection) {
            return;
        }

        // 延迟执行，确保 Webman 已把 SSE 响应头写回连接
        Timer::add(0.001, static function () use ($callback, $connection) {
            try {
                $callback($connection);
            } catch (Throwable $e) {
                $payload = json_encode(['message' => $e->getMessage()], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
                $connection->send("event: error\n");
                $connection->send('data: ' . $payload . "\n\n");
            } finally {
                $connection->close();
            }
        }, [], false);
    }

    /**
     * 将上游 SSE 响应体转发给客户端
     */
    public static function body(StreamInterface $body): static
    {
        return new static(static function ($connection) use ($body) {
            try {
                $buffer = '';
                while (!$body->eof()) {
                    $chunk = $body->read(8192);
                    if ($chunk === '') {
                        break;
                    }
                    $buffer .= $chunk;
                    while (($position = strpos($buffer, "\n")) !== false) {
                        $line   = substr($buffer, 0, $position);
                        $buffer = substr($buffer, $position + 1);
                        if (($filtered = self::filterLine($line)) !== '') {
                            $connection->send($filtered . "\n");
                        }
                    }
                }
                if ($buffer !== '' && ($filtered = self::filterLine($buffer)) !== '') {
                    $connection->send($filtered . "\n");
                }
            } finally {
                $body->close();
            }
        });
    }

    /**
     * 发送一条错误事件，不改变 HTTP 状态码
     */
    public static function error(string $message): static
    {
        return new static(static function ($connection) use ($message) {
            $payload = json_encode(['message' => $message], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            $connection->send("event: error\n");
            $connection->send('data: ' . $payload . "\n\n");
        });
    }

    /**
     * 只转发 SSE 事件行
     */
    protected static function filterLine(string $line): string
    {
        $line = rtrim($line, "\r");
        if ($line !== '' && !str_starts_with($line, 'event:') && !str_starts_with($line, 'data:')) {
            return '';
        }
        return $line;
    }
}
