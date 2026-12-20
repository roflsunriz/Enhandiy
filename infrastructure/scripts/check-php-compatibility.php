<?php

/**
 * PHP実行環境のセキュリティ基準と必須拡張を検査する。
 */

declare(strict_types=1);

require_once __DIR__ . '/php-runtime-policy.php';

$isSafeVersion = \Enhandiy\Infrastructure\isSupportedPhpVersion(PHP_VERSION);

echo "=== PHP実行環境チェック ===\n";
echo '現在のPHPバージョン: ' . PHP_VERSION . "\n";

$is64Bit = PHP_INT_SIZE >= 8;
echo $is64Bit
    ? "✅ 64ビットPHP\n"
    : "❌ 64ビットPHPではありません（ポスト量子暗号に必要）\n";

if (!$isSafeVersion) {
    fwrite(
        STDERR,
        "❌ このPHP版はサポート対象外です。"
        . \Enhandiy\Infrastructure\supportedPhpVersionMessage() . "のいずれか以降へ更新してください。\n"
    );
}

$requiredExtensions = ['pdo', 'pdo_sqlite', 'sqlite3', 'openssl', 'json', 'mbstring', 'hash'];
$missingExtensions = [];

foreach ($requiredExtensions as $extension) {
    if (extension_loaded($extension)) {
        echo "✅ 拡張機能 '{$extension}' が利用可能\n";
        continue;
    }

    $missingExtensions[] = $extension;
    fwrite(STDERR, "❌ 拡張機能 '{$extension}' が利用できません\n");
}

if (!$isSafeVersion || !$is64Bit || $missingExtensions !== []) {
    exit(1);
}

echo "✅ PHP版と必須拡張はサポート条件を満たしています。\n";
