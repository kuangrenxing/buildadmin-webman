<?php

namespace app\common\model;

use think\Model;

/**
 * 模型基类（ThinkORM v4 写法）
 *
 * 公共选项通过 getBaseOptions() 定义，会与子类 getOptions() 合并（子类同名键覆盖基类）。
 * 时间字段统一由数据库维护（create_time DEFAULT CURRENT_TIMESTAMP，
 * update_time DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP），
 * 因此关闭 ORM 自动时间戳写入，仅保留字段映射与统一输出格式。
 */
abstract class BaseModel extends Model
{
    protected function getBaseOptions(): array
    {
        return [
            'autoWriteTimestamp' => false,
            'createTime'         => 'create_time',
            'updateTime'         => 'update_time',
            'dateFormat'         => 'Y-m-d H:i:s',
        ];
    }
}
