<?php

declare(strict_types=1);

use Phinx\Migration\AbstractMigration;

/**
 * 为高频查询条件补充索引，避免常驻内存多进程下数据库全表扫描。
 */
class AddIndexes extends AbstractMigration
{
    /**
     * 表名（不含前缀）=> [[索引名, 字段列表], ...]
     */
    private const INDEXES = [
        'admin'                       => [
            ['idx_create_time', ['create_time']],
            ['idx_last_login_time', ['last_login_time']],
        ],
        'admin_log'                   => [
            ['idx_create_time', ['create_time']],
            ['idx_admin_id', ['admin_id']],
            ['idx_username', ['username']],
        ],
        'admin_group_access'          => [
            ['uk_uid_group_id', ['uid', 'group_id']],
        ],
        'attachment'                  => [
            ['idx_sha1_topic_storage', ['sha1', 'topic', 'storage']],
            ['idx_last_upload_time', ['last_upload_time']],
        ],
        'captcha'                     => [
            ['idx_expire_time', ['expire_time']],
        ],
        'token'                       => [
            ['idx_expire_time', ['expire_time']],
            ['idx_type_user_id', ['type', 'user_id']],
        ],
        'config'                      => [
            ['idx_group', ['group']],
        ],
        'crud_log'                    => [
            ['idx_table_connection_time', ['table_name', 'connection', 'create_time']],
        ],
        'user'                        => [
            ['idx_email', ['email']],
            ['idx_mobile', ['mobile']],
            ['idx_join_time', ['join_time']],
        ],
        'user_money_log'              => [
            ['idx_user_create_time', ['user_id', 'create_time']],
        ],
        'user_score_log'              => [
            ['idx_user_create_time', ['user_id', 'create_time']],
        ],
        'security_data_recycle'       => [
            ['idx_create_time', ['create_time']],
            ['idx_status_create_time', ['status', 'create_time']],
        ],
        'security_data_recycle_log'   => [
            ['idx_create_time', ['create_time']],
            ['idx_recycle_id', ['recycle_id']],
            ['idx_admin_id', ['admin_id']],
        ],
        'security_sensitive_data'     => [
            ['idx_create_time', ['create_time']],
            ['idx_status_create_time', ['status', 'create_time']],
        ],
        'security_sensitive_data_log' => [
            ['idx_create_time', ['create_time']],
            ['idx_sensitive_id', ['sensitive_id']],
            ['idx_admin_id', ['admin_id']],
        ],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $tableName => $definitions) {
            $table = $this->table($tableName);
            $changed = false;
            foreach ($definitions as [$name, $columns]) {
                if (!$table->hasIndexByName($name)) {
                    $table->addIndex($columns, ['name' => $name, 'unique' => str_starts_with($name, 'uk_')]);
                    $changed = true;
                }
            }
            if ($changed) {
                $table->update();
            }
        }

        // username 为登录唯一标识，将原普通索引升级为唯一索引
        $this->upgradeUsernameUnique();
    }

    public function down(): void
    {
        foreach (array_keys(self::INDEXES) as $tableName) {
            $table = $this->table($tableName);
            $changed = false;
            foreach (self::INDEXES[$tableName] as [$name]) {
                if ($table->hasIndexByName($name)) {
                    $table->removeIndexByName($name);
                    $changed = true;
                }
            }
            if ($changed) {
                $table->update();
            }
        }

        $this->downgradeUsernameUnique();
    }

    private function upgradeUsernameUnique(): void
    {
        foreach (['admin', 'user'] as $table) {
            $tableName = 'ba_' . $table;
            $row = $this->query(
                "SELECT INDEX_NAME, NON_UNIQUE FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$tableName}' AND COLUMN_NAME = 'username' LIMIT 1"
            )->fetch(\PDO::FETCH_ASSOC);
            if ($row && (int)$row['NON_UNIQUE'] === 1) {
                $this->execute(
                    "ALTER TABLE `{$tableName}` DROP INDEX `{$row['INDEX_NAME']}`, ADD UNIQUE KEY `uk_username` (`username`)"
                );
            }
        }
    }

    private function downgradeUsernameUnique(): void
    {
        foreach (['admin', 'user'] as $table) {
            $tableName = 'ba_' . $table;
            $exists = $this->query(
                "SELECT COUNT(*) FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$tableName}' AND INDEX_NAME = 'uk_username'"
            )->fetchColumn();
            if ($exists) {
                $this->execute("ALTER TABLE `{$tableName}` DROP INDEX `uk_username`, ADD KEY `username` (`username`)");
            }
        }
    }
}
