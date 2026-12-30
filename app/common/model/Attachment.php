<?php

namespace app\common\model;

use Throwable;
use Webman\Event\Event;
use app\admin\model\Admin;
use app\common\library\Upload;
use think\model\relation\BelongsTo;

/**
 * Attachment模型
 * @property string url              文件物理路径
 * @property int    quote            上传(引用)次数
 * @property string last_upload_time 最后上传时间
 */
class Attachment extends BaseModel
{
    protected function getOptions(): array
    {
        return [
            'name'   => 'attachment',
            'append' => [
                'suffix',
                'full_url',
            ],
        ];
    }

    /**
     * 上传类实例（模型实例级，避免常驻进程中静态属性持有请求期对象）
     */
    protected ?Upload $upload = null;

    protected function init(): void
    {
        $this->upload = new Upload();
    }

    protected function getUpload(): Upload
    {
        return $this->upload ??= new Upload();
    }

    public function getSuffixAttr($value, $row): string
    {
        if ($row['name']) {
            $suffix = strtolower(pathinfo($row['name'], PATHINFO_EXTENSION));
            return $suffix && preg_match("/^[a-zA-Z0-9]+$/", $suffix) ? $suffix : 'file';
        }
        return 'file';
    }

    public function getFullUrlAttr($value, $row): string
    {
        $driver = $this->getUpload()->getDriver($row['storage'], false);
        return $driver ? $driver->url($row['url']) : full_url($row['url']);
    }

    /**
     * 新增前
     * @throws Throwable
     */
    protected static function onBeforeInsert($model): bool
    {
        $repeat = $model->where([
            ['sha1', '=', $model->sha1],
            ['topic', '=', $model->topic],
            ['storage', '=', $model->storage],
        ])->find();
        if ($repeat) {
            $driver = $model->getUpload()->getDriver($repeat->storage, false);
            if ($driver && !$driver->exists($repeat->url)) {
                $repeat->delete();
                return true;
            } else {
                $repeat->quote++;
                $repeat->last_upload_time = date('Y-m-d H:i:s');
                $repeat->save();
                return false;
            }
        }
        return true;
    }

    /**
     * 新增后
     */
    protected static function onAfterInsert($model): void
    {
        Event::emit('AttachmentInsert', $model);

        if (!$model->last_upload_time) {
            $model->quote            = 1;
            $model->last_upload_time = date('Y-m-d H:i:s');
            $model->save();
        }
    }

    /**
     * 删除后
     */
    protected static function onAfterDelete($model): void
    {
        Event::emit('AttachmentDel', $model);

        $driver = $model->getUpload()->getDriver($model->storage, false);
        if ($driver && $driver->exists($model->url)) {
            $driver->delete($model->url);
        }
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}