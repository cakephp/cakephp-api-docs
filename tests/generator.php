<?php
declare(strict_types=1);

use Cake\ApiDocs\Generator;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

require dirname(__DIR__) . '/vendor/autoload.php';

$directory = sys_get_temp_dir() . '/cakephp-api-docs-' . bin2hex(random_bytes(8));
mkdir($directory);
$originalDirectory = getcwd();
$twig = new Environment(new ArrayLoader(['pages/overview.twig' => 'Generated overview']));

try {
    chdir($directory);
    foreach (['relative/nested', $directory . '/absolute/nested'] as $output) {
        (new Generator($twig, $output))->renderOverview();
        if (file_get_contents($output . '/index.html') !== 'Generated overview') {
            throw new RuntimeException('The overview must be written into the requested directory.');
        }
    }

    file_put_contents('blocked', 'file');
    try {
        new Generator($twig, 'blocked/nested');
        throw new LogicException('Creating a directory under a file must fail.');
    } catch (RuntimeException $error) {
        if (!str_contains($error->getMessage(), 'blocked/nested')) {
            throw $error;
        }
    }

    mkdir('unwritable/index.html', 0777, true);
    try {
        (new Generator($twig, 'unwritable'))->renderOverview();
        throw new LogicException('Writing a page over a directory must fail.');
    } catch (RuntimeException $error) {
        if (!str_contains($error->getMessage(), '/unwritable/index.html')) {
            throw $error;
        }
    }

    echo "Generator regression checks passed.\n";
} finally {
    chdir($originalDirectory);
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );
    foreach ($files as $file) {
        if ($file->isDir()) {
            rmdir($file->getPathname());
        } else {
            unlink($file->getPathname());
        }
    }
    rmdir($directory);
}
