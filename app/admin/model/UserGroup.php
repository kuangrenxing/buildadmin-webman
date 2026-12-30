<?php

namespace app\admin\model;

use app\common\model\BaseModel;

/**
 * UserGroup 模型
 */
class UserGroup extends BaseModel
{
    protected function getOptions(): array
    {
        return [
            'name' => 'user_group',
        ];
    }
}