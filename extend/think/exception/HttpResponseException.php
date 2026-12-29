<?php

declare(strict_types=1);

namespace think\exception;

use RuntimeException;

/**
 * 响应异常：用于控制器中直接中断并输出响应（ThinkPHP 约定）
 */
class HttpResponseException extends RuntimeException
{
    protected mixed $response;

    public function __construct(mixed $response)
    {
        $this->response = $response;
        parent::__construct('HttpResponseException');
    }

    public function getResponse(): mixed
    {
        return $this->response;
    }
}
