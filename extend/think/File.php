<?php

declare(strict_types=1);

namespace think;

/**
 * ThinkPHP File 契约（兼容 think-validate 的文件校验规则）
 *
 * think-validate 的 fileSize/fileExt/fileMime/image 规则要求对象为 think\File 实例。
 * Webman 的 support\Request 上传对象为 Webman\Http\UploadFile，
 * 因此这里用接口作为契约，由 think\file\UploadedFile 实现。
 */
interface File
{
    public function extension();

    public function getSize();

    public function getMime();
}
