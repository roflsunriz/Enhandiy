<?php

/**
 * 稼働DBのポスト量子暗号移行状態を確認する。
 *
 * 秘密値や復号結果は表示せず、対象件数と失敗件数だけを報告する。
 * `--migrate` を付けるとアプリ初期化と同じ移行処理を先に実行する。
 */

declare(strict_types=1);

// phpcs:disable PSR1.Files.SideEffects

use Enhandiy\SecurityUtils;

$root = dirname(__DIR__, 2);
$configPath = $root . '/backend/config/config.php';

if (!is_file($configPath)) {
    fwrite(STDERR, "backend/config/config.php が見つかりません。\n");
    exit(1);
}

require_once $configPath;

if (!class_exists('config')) {
    fwrite(STDERR, "config クラスを読み込めませんでした。\n");
    exit(1);
}

$config = (new config())->index();

$arguments = $_SERVER['argv'] ?? [];
if (in_array('--migrate', $arguments, true)) {
    require_once $root . '/backend/core/utils.php';
    require_once $root . '/backend/models/init.php';
    Enhandiy\initializeApp($config);
    echo "移行処理を実行しました。\n";
}

$dbPath = $config['db_directory'] . '/uploader.db';
if (!is_file($dbPath)) {
    fwrite(STDERR, "データベースが見つかりません: {$dbPath}\n");
    exit(1);
}

$db = new PDO('sqlite:' . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

$targets = [
    'uploaded' => ['replace_key'],
    'tus_uploads' => ['dl_key', 'del_key', 'replace_key'],
];
$total = 0;
$quantum = 0;
$legacy = 0;
$failed = 0;

foreach ($targets as $table => $columns) {
    $tableColumns = array_column(
        $db->query("PRAGMA table_info({$table})")->fetchAll(),
        'name'
    );

    foreach ($columns as $column) {
        if (!in_array($column, $tableColumns, true)) {
            continue;
        }

        $rows = $db->query(
            "SELECT id, {$column} FROM {$table} WHERE {$column} IS NOT NULL AND {$column} <> ''"
        )->fetchAll();

        foreach ($rows as $row) {
            $total++;
            $value = (string)$row[$column];

            if (SecurityUtils::isPostQuantumCiphertext($value)) {
                $quantum++;
            } else {
                $legacy++;
            }

            try {
                SecurityUtils::decryptSecure($value, $config['key']);
            } catch (Exception $e) {
                $failed++;
                fwrite(STDERR, "復号失敗: {$table}.{$column} id={$row['id']}\n");
            }
        }
    }
}

$flag = null;
try {
    $stmt = $db->query(
        "SELECT meta_value FROM app_meta WHERE meta_key = 'pq_encryption_migration_v1'"
    );
    $flag = $stmt->fetchColumn();
} catch (PDOException $e) {
    // 旧DBでは app_meta がまだ無い。
}

echo "対象: {$total} 件\n";
echo "ポスト量子形式: {$quantum} 件\n";
echo "旧形式: {$legacy} 件\n";
echo "復号失敗: {$failed} 件\n";
echo '移行フラグ: ' . ($flag === false || $flag === null ? '未設定' : (string)$flag) . "\n";

$db = null;

if ($legacy > 0 || $failed > 0 || $flag !== 'complete') {
    exit(1);
}

echo "ポスト量子暗号への移行は完了しています。\n";
