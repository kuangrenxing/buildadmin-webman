<?php

namespace app\admin\model;

use app\common\model\BaseModel;

/**
 * Log
 */
class CrudLog extends BaseModel
{
    protected function getOptions(): array
    {
        return [
            'name' => 'crud_log',
            'type' => [
                'table'  => 'array',
                'fields' => 'array',
            ],
        ];
    }
}