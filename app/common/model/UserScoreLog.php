<?php

namespace app\common\model;

class UserScoreLog extends BaseModel
{
    protected function getOptions(): array
    {
        return [
            'name' => 'user_score_log',
        ];
    }
}