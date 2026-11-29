<?php
declare(strict_types=1);

$releases = require dirname(__DIR__) . '/config/releases.php';
$versions = require dirname(__DIR__) . '/config/cakephp-versions.php';
foreach (['cakephp3', 'cakephp4', 'cakephp5', 'cakephp6'] as $group) {
    $config = require dirname(__DIR__) . '/config/' . $group . '.php';
    if ($config['Twig']['globals']['versions'] !== $versions) {
        throw new RuntimeException('CakePHP configurations must share the same version selector.');
    }
    foreach ($releases[$group] as $release) {
        $version = $release['version'];
        if (($versions[$version] ?? null) !== '../' . $version . '/') {
            throw new RuntimeException('Every built release must appear in the version selector.');
        }
    }
}
$ordered = array_keys($versions);
$expectedOrder = $ordered;
usort($expectedOrder, fn(string $a, string $b): int => version_compare($b, $a));
if ($ordered !== $expectedOrder || !isset($versions['1.2'], $versions['2.10'])) {
    throw new RuntimeException('The selector must retain descending versions and legacy documentation links.');
}
echo "Release manifest checks passed.\n";
