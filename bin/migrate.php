<?php
/**
 * BuildAdmin Webman 数据库迁移脚本
 *
 * 用法：
 *   php bin/migrate.php            # 执行全部待执行迁移
 *   php bin/migrate.php status     # 查看迁移状态
 *   php bin/migrate.php rollback   # 回滚最近一批迁移
 *   php bin/migrate.php target 20250412134127  # 迁移到指定版本
 */

declare(strict_types=1);

use Phinx\Migration\Manager;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Console\Output\OutputInterface;

$baseDir = dirname(__DIR__);

require $baseDir . '/vendor/autoload.php';

// 加载 .env（Webman 官方 vlucas/phpdotenv 组件）
if (class_exists(\Dotenv\Dotenv::class) && is_file($baseDir . '/.env')) {
    \Dotenv\Dotenv::createUnsafeMutable($baseDir)->load();
}

// 加载 Webman 配置
\Webman\Config::load($baseDir . '/config', ['route', 'middleware', 'process', 'server', 'static', 'exception', 'bootstrap']);

// 初始化 ThinkORM（绑定 DbManager 到容器，供 think\facade\Db 与 Model 使用）
if (class_exists(\Webman\ThinkOrm\ThinkOrm::class)) {
    \Webman\ThinkOrm\ThinkOrm::start(null);
}

// 基础语言/时区
date_default_timezone_set((string)config('app.default_timezone', 'Asia/Shanghai'));
\app\common\Lang::setLangSet((string)config('lang.default_lang', 'zh-cn'));

$dbConfig = config('think-orm', []);
$default  = $dbConfig['default'] ?? 'mysql';
$conn     = $dbConfig['connections'][$default] ?? [];
$prefix   = (string)($conn['prefix'] ?? 'ba_');

$phinxConfig = [
    'paths' => [
        'migrations' => $baseDir . '/database/migrations',
    ],
    'environments' => [
        'default_migration_table' => $prefix . ($dbConfig['migration_table'] ?? 'migrations'),
        'default_environment' => 'default',
        'default' => [
            'adapter' => 'mysql',
            'host' => $conn['hostname'] ?? '127.0.0.1',
            'name' => $conn['database'] ?? '',
            'user' => $conn['username'] ?? 'root',
            'pass' => $conn['password'] ?? '',
            'port' => (int)($conn['hostport'] ?? 3306),
            'charset' => $conn['charset'] ?? 'utf8mb4',
            'table_prefix' => $prefix,
        ],
    ],
    'version_order' => 'creation',
];

$input  = new ArrayInput([]);
$output = new ConsoleOutput(OutputInterface::VERBOSITY_NORMAL);

$manager = new Manager(new \Phinx\Config\Config($phinxConfig), $input, $output);

$command = $argv[1] ?? 'migrate';

switch ($command) {
    case 'migrate':
    default:
        $manager->migrate('default');
        break;
    case 'status':
        $manager->printStatus('default');
        break;
    case 'rollback':
        $manager->rollback('default');
        break;
    case 'target':
        $target = $argv[2] ?? null;
        if (!$target) {
            fwrite(STDERR, "Usage: php bin/migrate.php target <version>\n");
            exit(1);
        }
        $manager->migrate('default', (int)$target);
        break;
}
