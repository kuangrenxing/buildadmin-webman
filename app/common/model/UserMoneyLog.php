<?php

namespace app\common\model;

class UserMoneyLog extends BaseModel
{
    protected function getOptions(): array
    {
        return [
            'name' => 'user_money_log',
        ];
    }

    public function getMoneyAttr($value): string
    {
        return bcdiv((string)($value ?? 0), 100, 2);
    }

    public function setMoneyAttr($value): string
    {
        return bcmul((string)($value ?? 0), 100, 2);
    }

    public function getBeforeAttr($value): string
    {
        return bcdiv((string)($value ?? 0), 100, 2);
    }

    public function setBeforeAttr($value): string
    {
        return bcmul((string)($value ?? 0), 100, 2);
    }

    public function getAfterAttr($value): string
    {
        return bcdiv((string)($value ?? 0), 100, 2);
    }

    public function setAfterAttr($value): string
    {
        return bcmul((string)($value ?? 0), 100, 2);
    }
}