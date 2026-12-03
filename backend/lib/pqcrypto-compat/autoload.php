<?php

/**
 * PSR-4 autoloader for the vendored ParagonIE\PQCrypto\MLKem768 implementation.
 *
 * Enhandiy ships only the ML-KEM-768 subset of paragonie/pqcrypto_compat so the
 * release archive works without Composer or a PHP extension.
 */

declare(strict_types=1);

$prefix = 'ParagonIE\\PQCrypto\\';
$prefixLength = strlen($prefix);

spl_autoload_register(
    static function (string $class) use ($prefix, $prefixLength): void {
        if (strncmp($class, $prefix, $prefixLength) !== 0) {
            return;
        }

        $relative = substr($class, $prefixLength);
        $path = __DIR__ . '/src/' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($path)) {
            require_once $path;
        }
    }
);
