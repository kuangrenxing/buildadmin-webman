<?php

declare(strict_types=1);

namespace think\migration;

use Phinx\Migration\AbstractMigration;

/**
 * ThinkPHP Migration（基于 Phinx）兼容基类
 *
 * BuildAdmin 的迁移文件继承本类，直接使用 Phinx 的 table()/hasTable()/execute() 等 API。
 */
abstract class Migrator extends AbstractMigration
{
}
