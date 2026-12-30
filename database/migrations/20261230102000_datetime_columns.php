<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * 将所有 BuildAdmin 表中原 Unix 时间戳（bigint）时间字段转换为 DATETIME。
 *
 * - create_time : DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
 * - update_time : DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
 * - 其余 *time 字段 : DATETIME DEFAULT NULL（如 expire_time / last_login_time / join_time / last_upload_time）
 *
 * 采用「临时列 + FROM_UNIXTIME」方式迁移，兼容已有历史数据，且对全新安装同样生效。
 */
class DatetimeColumns extends AbstractMigration
{
    /**
     * 需要转换的时间字段（对应数据库列名）
     */
    private const TIME_COLUMNS = [
        'create_time',
        'update_time',
        'last_login_time',
        'join_time',
        'last_upload_time',
        'expire_time',
    ];

    private const TMP_COLUMN = '_ba_datetime_tmp';

    public function up(): void
    {
        $db = $this->getAdapter()->getConnection();
        $prefix = (string)(config('think-orm.connections.mysql.prefix') ?? 'ba_');

        $tables = $this->query(
            "SELECT TABLE_NAME FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE " . $db->quote($prefix . '%') . "
             ORDER BY TABLE_NAME"
        )->fetchAll(\PDO::FETCH_COLUMN);

        // 与 PHP 应用时区保持一致，避免 FROM_UNIXTIME 产生时区偏差
        $this->syncTimezone();

        foreach ($tables as $table) {
            if ($table === $prefix . 'migrations') {
                continue;
            }

            $columns = $this->query(
                "SELECT COLUMN_NAME, COLUMN_TYPE, DATA_TYPE, ORDINAL_POSITION, COLUMN_COMMENT
                 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = " . $db->quote($table) . "
                 ORDER BY ORDINAL_POSITION"
            )->fetchAll(\PDO::FETCH_ASSOC);

            $byName = [];
            foreach ($columns as $column) {
                $byName[$column['COLUMN_NAME']] = $column;
            }

            foreach ($columns as $column) {
                $name = $column['COLUMN_NAME'];
                if (!in_array($name, self::TIME_COLUMNS, true) || !in_array($column['DATA_TYPE'], ['bigint', 'int'], true)) {
                    continue;
                }

                $quotedTable = $this->quoteIdentifier($table);
                $quotedName  = $this->quoteIdentifier($name);
                $quotedTmp   = $this->quoteIdentifier(self::TMP_COLUMN);
                $comment     = $db->quote((string)$column['COLUMN_COMMENT']);

                // 1. 新增临时 DATETIME 列
                $this->execute("ALTER TABLE {$quotedTable} ADD COLUMN {$quotedTmp} DATETIME NULL");

                // 2. 用 FROM_UNIXTIME 转换原时间戳；0 / NULL 对 create_time、update_time 填当前时间，其余置 NULL
                $fallback = in_array($name, ['create_time', 'update_time'], true) ? 'NOW()' : 'NULL';
                $this->execute(
                    "UPDATE {$quotedTable} SET {$quotedTmp} = " .
                    "CASE WHEN {$quotedName} IS NOT NULL AND {$quotedName} > 0 THEN FROM_UNIXTIME({$quotedName}) ELSE {$fallback} END"
                );

                // 3. 删除原列，将临时列改名为原列并设置默认值/ON UPDATE，保持原列顺序
                $definition = 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP';
                if ($name === 'update_time') {
                    $definition .= ' ON UPDATE CURRENT_TIMESTAMP';
                } elseif ($name !== 'create_time') {
                    $definition = 'DATETIME DEFAULT NULL';
                }

                $previous = $this->prevColumnName($columns, (int)$column['ORDINAL_POSITION']);
                $after = $previous ? ' AFTER ' . $this->quoteIdentifier($previous) : '';

                $this->execute(
                    "ALTER TABLE {$quotedTable}
                     DROP COLUMN {$quotedName},
                     CHANGE COLUMN {$quotedTmp} {$quotedName} {$definition} COMMENT {$comment}{$after}"
                );
            }
        }
    }

    public function down(): void
    {
        $db = $this->getAdapter()->getConnection();
        $prefix = (string)(config('think-orm.connections.mysql.prefix') ?? 'ba_');

        $tables = $this->query(
            "SELECT TABLE_NAME FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME LIKE " . $db->quote($prefix . '%') . "
             ORDER BY TABLE_NAME"
        )->fetchAll(\PDO::FETCH_COLUMN);

        $this->syncTimezone();

        foreach ($tables as $table) {
            if ($table === $prefix . 'migrations') {
                continue;
            }

            $columns = $this->query(
                "SELECT COLUMN_NAME, DATA_TYPE, ORDINAL_POSITION, COLUMN_COMMENT
                 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = " . $db->quote($table) . "
                 ORDER BY ORDINAL_POSITION"
            )->fetchAll(\PDO::FETCH_ASSOC);

            $byName = [];
            foreach ($columns as $column) {
                $byName[$column['COLUMN_NAME']] = $column;
            }

            foreach ($columns as $column) {
                $name = $column['COLUMN_NAME'];
                if (!in_array($name, self::TIME_COLUMNS, true) || $column['DATA_TYPE'] !== 'datetime') {
                    continue;
                }

                $quotedTable = $this->quoteIdentifier($table);
                $quotedName  = $this->quoteIdentifier($name);
                $quotedTmp   = $this->quoteIdentifier(self::TMP_COLUMN);
                $comment     = $db->quote((string)$column['COLUMN_COMMENT']);

                $this->execute("ALTER TABLE {$quotedTable} ADD COLUMN {$quotedTmp} BIGINT(16) UNSIGNED NULL");
                $this->execute(
                    "UPDATE {$quotedTable} SET {$quotedTmp} = " .
                    "CASE WHEN {$quotedName} IS NULL THEN NULL ELSE UNIX_TIMESTAMP({$quotedName}) END"
                );

                $previous = $this->prevColumnName($columns, (int)$column['ORDINAL_POSITION']);
                $after = $previous ? ' AFTER ' . $this->quoteIdentifier($previous) : '';

                $this->execute(
                    "ALTER TABLE {$quotedTable}
                     DROP COLUMN {$quotedName},
                     CHANGE COLUMN {$quotedTmp} {$quotedName} BIGINT(16) UNSIGNED NULL COMMENT {$comment}{$after}"
                );
            }
        }
    }

    private function syncTimezone(): void
    {
        $offset = (int)date('Z');
        $sign   = $offset >= 0 ? '+' : '-';
        $abs    = abs($offset);
        $tz     = sprintf('%s%02d:%02d', $sign, intdiv($abs, 3600), intdiv($abs % 3600, 60));
        $this->execute("SET time_zone = '" . $tz . "'");
    }

    private function prevColumnName(array $columns, int $position): ?string
    {
        foreach ($columns as $column) {
            if ((int)$column['ORDINAL_POSITION'] === $position - 1) {
                return (string)$column['COLUMN_NAME'];
            }
        }
        return null;
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
}
