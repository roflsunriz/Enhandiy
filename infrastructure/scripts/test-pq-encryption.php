<?php

/**
 * ポスト量子封筒暗号と旧形式移行の回帰テスト。
 *
 * 実環境の設定・DB・保存ファイルは読み書きせず、一時ディレクトリだけを使う。
 */

declare(strict_types=1);

// phpcs:disable PSR1.Files.SideEffects

use Enhandiy\PostQuantumCrypto;
use Enhandiy\SecurityUtils;
use Enhandiy\AppInitializer;

require_once dirname(__DIR__, 2) . '/backend/core/utils.php';
require_once dirname(__DIR__, 2) . '/backend/models/init.php';

$failures = [];

/**
 * @param mixed $actual
 * @param mixed $expected
 */
function assertSameValue($expected, $actual, string $message): void
{
    global $failures;
    if ($actual !== $expected) {
        $failures[] = $message;
    }
}

function assertTrueValue(bool $condition, string $message): void
{
    global $failures;
    if (!$condition) {
        $failures[] = $message;
    }
}

function removeTree(string $path): void
{
    if (!is_dir($path)) {
        return;
    }

    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($items as $item) {
        if ($item->isDir()) {
            rmdir($item->getPathname());
        } else {
            unlink($item->getPathname());
        }
    }

    rmdir($path);
}

$key = 'test-key-0123456789abcdef0123456789abcdef';
$wrongKey = 'wrong-key-0123456789abcdef0123456789abcdef';
$plaintext = 'replace-key-secret';

assertTrueValue(PostQuantumCrypto::isAvailable(), 'ML-KEM-768 implementation is not available');
assertTrueValue(PHP_INT_SIZE >= 8, 'test requires 64-bit PHP');

$envelope = SecurityUtils::encryptSecure($plaintext, $key);
assertTrueValue(SecurityUtils::isPostQuantumCiphertext($envelope), 'encryptSecure did not use PQ envelope');
assertSameValue($plaintext, SecurityUtils::decryptSecure($envelope, $key), 'PQ round-trip failed');

$differentEnvelope = SecurityUtils::encryptSecure($plaintext, $key);
assertTrueValue($differentEnvelope !== $envelope, 'PQ envelope reused a nonce or key encapsulation');

try {
    SecurityUtils::decryptSecure($envelope, $wrongKey);
    $failures[] = 'PQ decryption accepted the wrong key';
} catch (Exception $e) {
    // 期待どおり。
}

$payload = base64_decode(substr($envelope, strlen(PostQuantumCrypto::ENVELOPE_PREFIX)), true);
assertTrueValue(is_string($payload), 'PQ envelope payload is not valid base64');
if (is_string($payload)) {
    $payload[strlen($payload) - 1] = chr(ord($payload[strlen($payload) - 1]) ^ 1);
    $tampered = PostQuantumCrypto::ENVELOPE_PREFIX . base64_encode($payload);
    try {
        SecurityUtils::decryptSecure($tampered, $key);
        $failures[] = 'PQ decryption accepted tampered ciphertext';
    } catch (Exception $e) {
        // 期待どおり。
    }
}

$legacyIv = random_bytes(12);
$legacyTag = '';
$legacyCiphertext = openssl_encrypt(
    'legacy-gcm-value',
    'aes-256-gcm',
    $key,
    OPENSSL_RAW_DATA,
    $legacyIv,
    $legacyTag
);
$legacyGcm = base64_encode($legacyIv . $legacyTag . $legacyCiphertext);
assertSameValue('legacy-gcm-value', SecurityUtils::decryptSecure($legacyGcm, $key), 'legacy GCM read failed');
assertSameValue(
    'legacy-gcm-value',
    SecurityUtils::decryptLegacyGcm($legacyGcm, $key),
    'decryptLegacyGcm failed'
);

$legacyEcb = openssl_encrypt('legacy-ecb-value', 'aes-256-ecb', $key);
assertSameValue('legacy-ecb-value', SecurityUtils::decryptSecure($legacyEcb, $key), 'legacy ECB read failed');

$migrated = SecurityUtils::migrateEncryptedValue($legacyGcm, $key);
assertSameValue(true, $migrated['migrated'], 'legacy GCM was not marked for migration');
assertTrueValue(
    SecurityUtils::isPostQuantumCiphertext($migrated['value']),
    'migrated value is not a PQ envelope'
);
assertSameValue(
    'legacy-gcm-value',
    SecurityUtils::decryptSecure($migrated['value'], $key),
    'migrated value lost plaintext'
);

$alreadyMigrated = SecurityUtils::migrateEncryptedValue($migrated['value'], $key);
assertSameValue(false, $alreadyMigrated['migrated'], 'PQ value was migrated again');
assertSameValue($migrated['value'], $alreadyMigrated['value'], 'PQ value changed during recheck');

$token = SecurityUtils::generateShareToken('share-source', $key);
assertTrueValue(SecurityUtils::verifyShareToken($token, 'share-source', $key), 'new share token failed');
assertTrueValue(
    !SecurityUtils::verifyShareToken($token, 'other-source', $key),
    'new share token accepted a different source'
);
$legacyHashToken = hash('sha256', 'share-source' . '|' . $key);
assertTrueValue(
    SecurityUtils::verifyLegacyShareToken($legacyHashToken, 'share-source', $key),
    'legacy SHA-256 share token failed'
);
$legacyEcbToken = bin2hex(openssl_encrypt('share-source', 'aes-256-ecb', $key, OPENSSL_RAW_DATA));
assertTrueValue(
    SecurityUtils::verifyLegacyShareToken($legacyEcbToken, 'share-source', $key),
    'legacy ECB share token failed'
);

$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'enhandiy-pq-test-' . bin2hex(random_bytes(4));
mkdir($root . DIRECTORY_SEPARATOR . 'db', 0777, true);
mkdir($root . DIRECTORY_SEPARATOR . 'data', 0777, true);
mkdir($root . DIRECTORY_SEPARATOR . 'logs', 0777, true);

$config = [
    'master' => 'test-master-key-0123456789',
    'key' => $key,
    'session_salt' => 'test-session-salt-0123456789',
    'db_directory' => $root . DIRECTORY_SEPARATOR . 'db',
    'data_directory' => $root . DIRECTORY_SEPARATOR . 'data',
    'log_directory' => $root . DIRECTORY_SEPARATOR . 'logs',
];

try {
    $db = (new AppInitializer($config))->initialize();
    $insert = $db->prepare(
        'INSERT INTO uploaded (origin_file_name, size, input_date, replace_key) VALUES (?, ?, ?, ?)'
    );
    $insert->execute(['gcm.txt', 1, time(), $legacyGcm]);
    $insert->execute(['ecb.txt', 1, time(), $legacyEcb]);

    $insertTus = $db->prepare(
        'INSERT INTO tus_uploads '
        . '(id, file_size, offset, metadata, chunk_path, created_at, updated_at, dl_key, del_key, replace_key) '
        . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insertTus->execute(['test-tus', 1, 0, '', '', time(), time(), $legacyGcm, $legacyEcb, $legacyGcm]);

    $db->exec("DELETE FROM app_meta WHERE meta_key = 'pq_encryption_migration_v1'");
    $db = (new AppInitializer($config))->initialize();

    $rows = $db->query('SELECT id, replace_key FROM uploaded ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    assertSameValue(2, count($rows), 'unexpected uploaded row count after migration');
    foreach ($rows as $row) {
        assertTrueValue(
            SecurityUtils::isPostQuantumCiphertext((string)$row['replace_key']),
            'uploaded.replace_key was not migrated'
        );
    }

    $tus = $db->query('SELECT dl_key, del_key, replace_key FROM tus_uploads')->fetch(PDO::FETCH_ASSOC);
    foreach (['dl_key', 'del_key', 'replace_key'] as $column) {
        assertTrueValue(
            SecurityUtils::isPostQuantumCiphertext((string)$tus[$column]),
            "tus_uploads.{$column} was not migrated"
        );
    }

    $flag = $db->query(
        "SELECT meta_value FROM app_meta WHERE meta_key = 'pq_encryption_migration_v1'"
    )->fetchColumn();
    assertSameValue('complete', $flag, 'migration completion flag was not written');

    $snapshot = $db->query('SELECT id, replace_key FROM uploaded ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    $db = (new AppInitializer($config))->initialize();
    $second = $db->query('SELECT id, replace_key FROM uploaded ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    assertSameValue($snapshot, $second, 'migration was not idempotent');
} finally {
    $insert = null;
    $insertTus = null;
    $db = null;
    gc_collect_cycles();
    removeTree($root);
}

if ($failures !== []) {
    fwrite(STDERR, "Post-quantum encryption tests failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, " - {$failure}\n");
    }
    exit(1);
}

echo "Post-quantum encryption tests passed.\n";
