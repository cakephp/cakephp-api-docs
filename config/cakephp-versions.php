<?php

$releases = require __DIR__ . '/releases.php';
$versions = [];
foreach (['cakephp6', 'cakephp5', 'cakephp4', 'cakephp3'] as $group) {
    foreach (array_reverse($releases[$group]) as $release) {
        $version = $release['version'];
        $versions[$version] = '../' . $version . '/';
    }
}

// Older documentation is served by the legacy API application.
foreach (['2.10', '2.9', '2.8', '2.7', '2.6', '2.5', '2.4', '2.3', '2.2', '2.1', '2.0', '1.3', '1.2'] as $version) {
    $versions[$version] = '../' . $version . '/';
}

return $versions;
