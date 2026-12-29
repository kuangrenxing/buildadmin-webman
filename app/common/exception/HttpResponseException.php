<?php

declare(strict_types=1);

namespace app\common\exception;

use Webman\Http\Response;

/**
 * 以 Response 中断当前请求处理（Webman 分布式实现）
 */
class HttpResponseException extends \RuntimeException
{
    protected Response $response;

    public function __construct(Response $response)
    {
        parent::__construct('HTTP response interruption');
        $this->response = $response;
    }

    public function getResponse(): Response
    {
        return $this->response;
    }
}
