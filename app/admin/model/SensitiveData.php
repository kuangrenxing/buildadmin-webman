<?php

namespace app\admin\model;

use app\common\model\BaseModel;

/**
 * SensitiveData 模型
 */
class SensitiveData extends BaseModel
{
    protected function getOptions(): array
    {
        return [
            'name' => 'security_sensitive_data',
            'type' => [
                'data_fields' => 'array',
            ],
        ];
    }
}