<?php
declare(strict_types=1);

$releases = require dirname(__DIR__) . '/config/releases.php';
$group = $argv[1] ?? '';
if (!isset($releases[$group])) {
    fwrite(STDERR, sprintf("Unknown release group `%s`.\n", $group));
    exit(1);
}
foreach ($releases[$group] as $release) {
    echo implode('|', [$release['version'], $release['tag'], $release['mode']]), ' ';
}
echo "\n";
