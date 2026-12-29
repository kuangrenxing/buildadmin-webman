<?php
return [
    \app\common\middleware\AllowCrossDomain::class,
    \app\common\middleware\AdminLog::class,
    \app\middleware\LoadLangPack::class,
];
