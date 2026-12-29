<?php

declare(strict_types=1);

namespace think\file;

use Webman\Http\UploadFile;

/**
 * ThinkPHP UploadedFile 兼容层
 *
 * 继承 Webman\Http\UploadFile，补充 ThinkPHP 上传文件常用方法，
 * 使 BuildAdmin 的上传校验/保存驱动与 think-validate 文件规则可直接工作。
 */
class UploadedFile extends UploadFile implements \think\File
{
    /**
     * 文件后缀（小写，不含点）
     */
    public function extension(): string
    {
        return strtolower((string)$this->getUploadExtension());
    }

    /**
     * 原始文件名
     */
    public function getOriginalName(): string
    {
        return (string)$this->getUploadName();
    }

    /**
     * MIME 类型
     */
    public function getMime(): string
    {
        $pathname = $this->getPathname();
        if ($pathname && is_file($pathname) && function_exists('mime_content_type')) {
            $mime = @mime_content_type($pathname);
            if ($mime) {
                return $mime;
            }
        }
        return (string)$this->getUploadMimeType();
    }

    /**
     * 文件 sha1
     */
    public function sha1(): string
    {
        $pathname = $this->getPathname();
        return $pathname && is_file($pathname) ? (string)sha1_file($pathname) : '';
    }

    /**
     * 移动文件到目标目录（ThinkPHP move($path, $name) 语义）
     */
    public function moveTo(string $path, string $name = ''): bool
    {
        $dir    = rtrim($path, '/\\');
        $target = $name !== '' ? $dir . DIRECTORY_SEPARATOR . $name : $dir;
        $this->move($target);
        return true;
    }

    public function getError(): int
    {
        return (int)$this->getUploadErrorCode();
    }

    public function isValid(): bool
    {
        return $this->getUploadErrorCode() === UPLOAD_ERR_OK;
    }
}
