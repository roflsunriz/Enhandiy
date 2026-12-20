<?php

/**
 * PHP実行環境で許可するセキュリティ更新済みの最小版を定義する。
 */

declare(strict_types=1);

namespace Enhandiy\Infrastructure;

/**
 * @return array<string, string>
 */
function minimumPhpVersions(): array
{
    return [
        '8.2' => '8.2.37',
        '8.3' => '8.3.38',
        '8.4' => '8.4.29',
        '8.5' => '8.5.14',
        '8.6' => '8.6.1',
    ];
}

function isSupportedPhpVersion(string $version): bool
{
    if (preg_match('/^(?<major>\d+)\.(?<minor>\d+)\./', $version, $matches) !== 1) {
        return false;
    }

    if ((int)$matches['major'] !== 8) {
        return false;
    }

    $minorVersion = (int)$matches['minor'];
    $minor = '8.' . $minorVersion;
    $minimumVersion = minimumPhpVersions()[$minor] ?? null;

    if ($minimumVersion !== null) {
        return version_compare($version, $minimumVersion, '>=');
    }

    return $minorVersion > 6;
}

function supportedPhpVersionMessage(): string
{
    return 'PHP 8.2.37、8.3.38、8.4.29、8.5.14、8.6.1';
}
