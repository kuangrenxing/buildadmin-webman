<?php

namespace app\admin\model;

use app\common\model\BaseModel;
use think\model\relation\BelongsTo;

/**
 * DataRecycleLog 模型
 */
class DataRecycleLog extends BaseModel
{
    protected function getOptions(): array
    {
        return [
            'name' => 'security_data_recycle_log',
        ];
    }

    public function recycle(): BelongsTo
    {
        return $this->belongsTo(DataRecycle::class, 'recycle_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }
}