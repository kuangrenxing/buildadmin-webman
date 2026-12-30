<?php

namespace app\admin\model;

use app\common\model\BaseModel;

/**
 * DataRecycle 模型
 */
class DataRecycle extends BaseModel
{
    protected function getOptions(): array
    {
        return [
            'name' => 'security_data_recycle',
        ];
    }
}