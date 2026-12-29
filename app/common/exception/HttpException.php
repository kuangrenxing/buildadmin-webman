<?php

declare(strict_types=1);

namespace app\common\exception;

/**
 * HTTP 异常（Webman 应用层实现）
 */
class HttpException extends \RuntimeException
{
    protected int $statusCode;

    protected array $headers;

    public function __construct(int $statusCode = 500, string $message = '', array $headers = [])
    {
        parent::__construct($message, $statusCode);
        $this->statusCode = $statusCode;
        $this->headers    = $headers;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }
}
