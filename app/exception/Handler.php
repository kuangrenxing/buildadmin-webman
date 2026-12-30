<?php

declare(strict_types=1);

namespace app\exception;

use app\common\exception\HttpException;
use app\common\exception\HttpResponseException;
use support\exception\Handler as WebmanHandler;
use support\Response;
use think\db\exception\DataNotFoundException;
use think\db\exception\ModelNotFoundException;
use think\db\exception\PDOException;
use think\exception\ValidateException;
use Throwable;
use Webman\Http\Request;

/**
 * BuildAdmin JSON 异常渲染器（Webman 原生异常处理入口）
 *
 * 由 config/exception.php 注册，承接 Webman 默认路由与中间件的异常，
 * 替代原 app\Dispatch 中的 try/catch，使用统一的 BuildAdmin 响应格式。
 */
class Handler extends WebmanHandler
{
    public $dontReport = [
        HttpResponseException::class,
        HttpException::class,
        ValidateException::class,
        DataNotFoundException::class,
        ModelNotFoundException::class,
        \Webman\Exception\BusinessException::class,
    ];

    public function render(Request $request, Throwable $exception): \Webman\Http\Response
    {
        if ($exception instanceof HttpResponseException) {
            return $exception->getResponse();
        }

        $path = '/' . ltrim((string)$request->path(), '/');
        if (!str_starts_with($path, '/admin/') && !str_starts_with($path, '/api/')) {
            return parent::render($request, $exception);
        }

        if ($exception instanceof ValidateException) {
            return $this->jsonError($exception->getError() ?: $exception->getMessage());
        }
        if ($exception instanceof HttpException) {
            return $this->jsonError($exception->getMessage(), 0, $exception->getStatusCode(), $exception->getHeaders());
        }
        if ($exception instanceof ModelNotFoundException || $exception instanceof DataNotFoundException) {
            return $this->jsonError($exception->getMessage());
        }
        if ($exception instanceof PDOException) {
            return $this->jsonError($exception->getMessage());
        }

        $message = $exception->getMessage();
        if ($this->debug) {
            $message .= ' (' . $exception->getFile() . ':' . $exception->getLine() . ')';
        }
        return $this->jsonError($message, 0, 500);
    }

    protected function jsonError(string $msg, int $code = 0, int $status = 200, array $headers = []): Response
    {
        $body = json_encode([
            'code' => $code,
            'msg'  => $msg,
            'time' => time(),
            'data' => null,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($body === false) {
            $body = '{"code":' . $code . ',"msg":"Internal Server Error","time":' . time() . ',"data":null}';
        }
        return new Response($status, array_merge(['Content-Type' => 'application/json; charset=utf-8'], $headers), $body);
    }
}
