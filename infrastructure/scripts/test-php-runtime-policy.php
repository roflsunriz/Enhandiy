<?php

/**
 * PHP実行環境のセキュリティ版数ポリシーを回帰検査する。
 */

declare(strict_types=1);

require_once __DIR__ . '/php-runtime-policy.php';

$expectedMinimumVersions = [
    '8.2' => '8.2.37',
    '8.3' => '8.3.38',
    '8.4' => '8.4.29',
    '8.5' => '8.5.14',
    '8.6' => '8.6.1',
];

if (\Enhandiy\Infrastructure\minimumPhpVersions() !== $expectedMinimumVersions) {
    fwrite(STDERR, "PHPの最小安全版が想定と一致しません。\n");
    exit(1);
}

$expectations = [
    '8.2.36' => false,
    '8.2.37' => true,
    '8.3.37' => false,
    '8.3.38' => true,
    '8.4.28' => false,
    '8.4.29' => true,
    '8.5.13' => false,
    '8.5.14' => true,
    '8.6.0' => false,
    '8.6.1' => true,
    '8.7.0' => true,
    '9.0.0' => false,
    'invalid' => false,
];

foreach ($expectations as $version => $expected) {
    $actual = \Enhandiy\Infrastructure\isSupportedPhpVersion($version);
    if ($actual === $expected) {
        continue;
    }

    fwrite(STDERR, "PHP {$version} の許可判定が期待値と一致しません。\n");
    exit(1);
}

$root = dirname(__DIR__, 2);
$composer = json_decode(file_get_contents($root . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
$expectedConstraint = '>=8.2.37 <8.3 || >=8.3.38 <8.4 || >=8.4.29 <8.5 || >=8.5.14 <8.6 || >=8.6.1 <9';

if (($composer['require']['php'] ?? null) !== $expectedConstraint) {
    fwrite(STDERR, "composer.jsonのPHP制約がセキュリティポリシーと一致しません。\n");
    exit(1);
}

$dockerfile = file_get_contents($root . '/infrastructure/docker/Dockerfile');
if (!str_contains($dockerfile, 'FROM php:8.5.14-apache')) {
    fwrite(STDERR, "DockerfileがPHP 8.5.14の修正版イメージを使っていません。\n");
    exit(1);
}

echo "PHP runtime security policy tests passed.\n";
