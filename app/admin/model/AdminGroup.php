<?php

namespace app\admin\model;

use app\common\model\BaseModel;

/**
 * AdminGroup模型
 */
class AdminGroup extends BaseModel
{
    protected function getOptions(): array
    {
        return [
            'name' => 'admin_group',
        ];
    }
}