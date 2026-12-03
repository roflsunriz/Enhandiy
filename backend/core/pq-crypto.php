<?php

declare(strict_types=1);

// phpcs:disable PSR1.Files.SideEffects

namespace Enhandiy;

use ParagonIE\PQCrypto\MLKem768;
use ParagonIE\PQCrypto\MLKem768\DecapsulationKey;
use ParagonIE\PQCrypto\MLKem768\EncapsulationKey;
use RuntimeException;

require_once __DIR__ . '/../lib/pqcrypto-compat/autoload.php';

/**
 * ポスト量子封筒暗号（ML-KEM-768 + AES-256-GCM）
 *
 * 保存する認証キーを、NIST FIPS 203 の ML-KEM-768 で共有鍵へ封入し、
 * その共有鍵から導出した AES-256-GCM 鍵で暗号化します。ML-KEM の
 * 鍵ペアは設定ファイルの `key` から HKDF-SHA256 で決定的に導出するため、
 * 追加の鍵ファイルや DB 内の秘密鍵は不要です。
 *
 * 保存形式:
 *   enhandiy:pq:1:<base64(version | ML-KEM ciphertext | nonce | tag | ciphertext)>
 */
final class PostQuantumCrypto
{
    public const ENVELOPE_PREFIX = 'enhandiy:pq:1:';

    private const ENVELOPE_VERSION = 1;
    private const KEM_CIPHERTEXT_BYTES = 1088;
    private const GCM_NONCE_BYTES = 12;
    private const GCM_TAG_BYTES = 16;

    /** @var array<string, array{0: DecapsulationKey, 1: EncapsulationKey}> */
    private static array $keypairs = [];

    /**
     * この PHP 環境で ML-KEM-768 を利用できるか。
     */
    public static function isAvailable(): bool
    {
        if (PHP_INT_SIZE < 8) {
            return false;
        }

        return class_exists(MLKem768::class);
    }

    /**
     * 保存値がポスト量子封筒形式か。
     */
    public static function isEnvelope(string $value): bool
    {
        return str_starts_with($value, self::ENVELOPE_PREFIX);
    }

    /**
     * 文字列をポスト量子封筒で暗号化する。
     */
    public static function encrypt(string $plaintext, string $secret): string
    {
        self::assertAvailable();

        [, $encapsulationKey] = self::deriveKeypair($secret);
        $encapsulated = MLKem768::encapsulate($encapsulationKey);

        $nonce = random_bytes(self::GCM_NONCE_BYTES);
        $key = self::deriveAesKey($encapsulated['sharedKey'], $nonce);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            '',
            self::GCM_TAG_BYTES
        );

        if ($ciphertext === false || strlen($tag) !== self::GCM_TAG_BYTES) {
            throw new RuntimeException('ポスト量子暗号化に失敗しました');
        }

        $payload = chr(self::ENVELOPE_VERSION)
            . $encapsulated['ciphertext']
            . $nonce
            . $tag
            . $ciphertext;

        return self::ENVELOPE_PREFIX . base64_encode($payload);
    }

    /**
     * ポスト量子封筒を復号する。
     */
    public static function decrypt(string $envelope, string $secret): string
    {
        self::assertAvailable();

        if (!self::isEnvelope($envelope)) {
            throw new RuntimeException('ポスト量子暗号の保存形式ではありません');
        }

        $encoded = substr($envelope, strlen(self::ENVELOPE_PREFIX));
        $payload = base64_decode($encoded, true);
        $minimumLength = 1 + self::KEM_CIPHERTEXT_BYTES + self::GCM_NONCE_BYTES + self::GCM_TAG_BYTES;

        if ($payload === false || strlen($payload) < $minimumLength) {
            throw new RuntimeException('ポスト量子暗号の保存データが不正です');
        }

        $version = ord($payload[0]);
        if ($version !== self::ENVELOPE_VERSION) {
            throw new RuntimeException('未対応のポスト量子暗号バージョンです');
        }

        $offset = 1;
        $kemCiphertext = substr($payload, $offset, self::KEM_CIPHERTEXT_BYTES);
        $offset += self::KEM_CIPHERTEXT_BYTES;
        $nonce = substr($payload, $offset, self::GCM_NONCE_BYTES);
        $offset += self::GCM_NONCE_BYTES;
        $tag = substr($payload, $offset, self::GCM_TAG_BYTES);
        $offset += self::GCM_TAG_BYTES;
        $ciphertext = substr($payload, $offset);

        [$decapsulationKey] = self::deriveKeypair($secret);
        $sharedSecret = MLKem768::decapsulate($decapsulationKey, $kemCiphertext);
        $key = self::deriveAesKey($sharedSecret, $nonce);

        $plaintext = openssl_decrypt(
            $ciphertext,
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag
        );

        if ($plaintext === false) {
            throw new RuntimeException('ポスト量子暗号の復号に失敗しました');
        }

        return $plaintext;
    }

    private static function assertAvailable(): void
    {
        if (!self::isAvailable()) {
            throw new RuntimeException(
                'ポスト量子暗号には64ビットPHPと同梱のML-KEM-768実装が必要です'
            );
        }
    }

    /**
     * 設定キーから決定的に ML-KEM-768 の鍵ペアを導出する。
     *
     * @return array{0: DecapsulationKey, 1: EncapsulationKey}
     */
    private static function deriveKeypair(string $secret): array
    {
        $cacheKey = hash('sha256', $secret);
        if (isset(self::$keypairs[$cacheKey])) {
            return self::$keypairs[$cacheKey];
        }

        $seed = hash_hkdf(
            'sha256',
            $secret,
            64,
            'Enhandiy ML-KEM-768 keypair seed v1',
            'Enhandiy PQ envelope v1'
        );

        $keypair = MLKem768::keyGenInternal(substr($seed, 0, 32), substr($seed, 32, 32));
        $derived = [
            new DecapsulationKey($keypair['decapsulationKey']),
            new EncapsulationKey($keypair['encapsulationKey']),
        ];

        self::$keypairs[$cacheKey] = $derived;

        return $derived;
    }

    private static function deriveAesKey(string $sharedSecret, string $nonce): string
    {
        return hash_hkdf(
            'sha256',
            $sharedSecret,
            32,
            'Enhandiy AES-256-GCM key v1',
            $nonce
        );
    }
}
