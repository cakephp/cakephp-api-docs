<?php
declare(strict_types=1);

// Standalone: cache lookup must work before loading the generator's dependencies.
$files = ['composer.json', 'composer.lock'];
foreach (['src', 'templates', 'static', 'config', 'bin'] as $directory) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $files[] = $file->getPathname();
        }
    }
}
sort($files, SORT_STRING);
$hash = hash_init('sha256');
foreach ($files as $file) {
    $digest = hash_file('sha256', $file);
    if ($digest === false) {
        throw new RuntimeException(sprintf('Unable to fingerprint `%s`.', $file));
    }
    hash_update($hash, $file . "\0" . $digest . "\0");
}
hash_update($hash, json_encode(array_slice($argv, 1), JSON_THROW_ON_ERROR));
hash_update($hash, PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION);
echo hash_final($hash), "\n";
