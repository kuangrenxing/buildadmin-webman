<?php

declare(strict_types=1);

namespace think;

use Webman\Http\Response as WebmanResponse;

/**
 * ThinkPHP 风格 Response（兼容层）
 *
 * 继承 Webman\Http\Response，补全 ThinkPHP 的 create()/header()/contentType()/options() 等 API。
 * support\Response 继承本类，因此 response() 助手返回的对象同时满足 think\Response 类型约束。
 */
class Response extends WebmanResponse
{
    /**
     * 原始业务数据
     */
    protected mixed $data = '';

    /**
     * 响应选项
     */
    protected array $thinkOptions = [];

    /**
     * 创建响应对象
     */
    public static function create(mixed $data = '', string $type = 'html', int $code = 200, array $header = [], array $options = []): static
    {
        $body = $data;
        if ($type === 'json' || $type === 'jsonp') {
            if (!is_string($data)) {
                $body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            if (!isset($header['Content-Type']) && !isset($header['content-type'])) {
                $header['Content-Type'] = 'application/json; charset=utf-8';
            }
        } elseif ($type === 'html' || $type === '') {
            $body = is_string($data) ? $data : (string)$data;
        }

        /** @var static $response */
        $response = new static($code, $header, (string)$body);
        $response->data         = $data;
        $response->thinkOptions = $options;
        return $response;
    }

    /**
     * 设置响应头（兼容 ThinkPHP 的数组/单值两种写法）
     */
    public function header($name, $value = null): static
    {
        if (is_array($name)) {
            foreach ($name as $k => $v) {
                $this->withHeader((string)$k, (string)$v);
            }
            return $this;
        }
        return parent::header((string)$name, (string)$value);
    }

    /**
     * 设置 Content-Type
     */
    public function contentType(string $contentType): static
    {
        return $this->withHeader('Content-Type', $contentType);
    }

    /**
     * 设置响应选项（兼容 ThinkPHP，当前仅保存）
     */
    public function options(array $options = []): static
    {
        $this->thinkOptions = $options;
        return $this;
    }

    public function getData(): mixed
    {
        return $this->data;
    }

    public function getCode(): int
    {
        return $this->getStatusCode();
    }

    public function getOptions(): array
    {
        return $this->thinkOptions;
    }
}
