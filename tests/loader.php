<?php
declare(strict_types=1);

use Cake\ApiDocs\Loader;
use Cake\ApiDocs\Project;
use PhpParser\Error;

require dirname(__DIR__) . '/vendor/autoload.php';

$directory = sys_get_temp_dir() . '/cakephp-api-docs-' . bin2hex(random_bytes(8));
mkdir($directory);

try {
    file_put_contents($directory . '/legacy.php', <<<'SOURCE'
<?php
namespace Example;
class Legacy
{
    public function first($value)
    {
        return $value{0};
    }
}
SOURCE);
    $config = require dirname(__DIR__) . '/config/cakephp3.php';
    $config['Project']['namespaces'] = 'Example';
    $config['Project']['sourceDirs'] = ['.'];
    $project = new Project($directory, $config['Project']);
    $legacy = $project->namespaces['Example']->classes['Legacy'] ?? null;
    if ($legacy === null || !isset($legacy->methods['first'])) {
        throw new RuntimeException('Legacy string offsets must be parsed and reflected.');
    }

    file_put_contents($directory . '/modern.php', <<<'SOURCE'
<?php
namespace Example;
class Modern
{
    public const string NAME = 'example';

    public function name(): string
    {
        return new self()::NAME;
    }
}
SOURCE);
    $loader = new Loader($directory);
    $nodes = $loader->loadFile($directory . '/modern.php', true);
    if (count($nodes) !== 1 || !isset($nodes[0]->constants['NAME'], $nodes[0]->methods['name'])) {
        throw new RuntimeException('Modern syntax must still be parsed and reflected.');
    }

    file_put_contents($directory . '/invalid.php', "<?php\nclass {\n");
    try {
        $loader->loadFile($directory . '/invalid.php', true);
        throw new LogicException('Invalid source must fail.');
    } catch (RuntimeException $error) {
        if (
            !str_contains($error->getMessage(), '/invalid.php') ||
            !str_contains($error->getMessage(), 'line 2') ||
            !$error->getPrevious() instanceof Error
        ) {
            throw $error;
        }
    }

    echo "Loader regression checks passed.\n";
} finally {
    foreach (glob($directory . '/*.php') as $file) {
        unlink($file);
    }
    rmdir($directory);
}
