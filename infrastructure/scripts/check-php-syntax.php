<?php

/**
 * 管理対象のPHPファイルだけを、実行せずに構文検査する。
 */

declare(strict_types=1);

$root = dirname(__DIR__, 2);
$excludedPaths = [
    $root . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR,
    $root . DIRECTORY_SEPARATOR . 'backend' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php',
];
$directories = new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS);
$filteredDirectories = new RecursiveCallbackFilterIterator(
    $directories,
    static function (SplFileInfo $entry): bool {
        return !$entry->isDir()
            || !in_array($entry->getFilename(), ['.git', 'node_modules', 'vendor'], true);
    },
);
$iterator = new RecursiveIteratorIterator(
    $filteredDirectories,
);

foreach ($iterator as $file) {
    if (!$file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }

    $path = $file->getPathname();
    if (in_array($path, $excludedPaths, true)) {
        continue;
    }

    if (str_starts_with($path, $excludedPaths[0])) {
        continue;
    }

    $process = proc_open(
        [PHP_BINARY, '-l', $path],
        [
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ],
        $pipes,
    );

    if (!is_resource($process)) {
        fwrite(STDERR, "PHP構文検査プロセスを開始できませんでした: {$path}\n");
        exit(1);
    }

    $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    if (proc_close($process) === 0) {
        continue;
    }

    fwrite(STDERR, $output);
    exit(1);
}

echo "管理対象のPHP構文検査が成功しました。\n";
