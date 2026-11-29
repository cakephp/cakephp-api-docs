<?php
declare(strict_types=1);

/**
 * CakePHP(tm) : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice
 *
 * @copyright     Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link          https://cakephp.org CakePHP(tm) Project
 * @since         2.0.0
 * @license       https://opensource.org/licenses/mit-license.php MIT License
 */

namespace Cake\ApiDocs;

use Cake\ApiDocs\Reflection\ReflectedClassLike;
use FilesystemIterator;
use PhpParser\Error;
use PhpParser\NodeTraverser;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use PhpParser\PhpVersion;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

class Loader
{
    protected string $projectPath;

    protected Parser $parser;

    protected NodeTraverser $traverser;

    protected array $cache = [];

    /**
     * @param string $projectPath Project path
     * @param string|null $phpVersion PHP syntax version, or null for the newest supported version
     */
    public function __construct(string $projectPath, ?string $phpVersion = null)
    {
        $this->projectPath = $projectPath;
        $factory = new ParserFactory();
        $this->parser = $phpVersion === null
            ? $factory->createForNewestSupportedVersion()
            : $factory->createForVersion(PhpVersion::fromString($phpVersion));
    }

    /**
     * @param string $path Directory path
     * @param bool $inProject Whether directory is within project
     * @return array
     */
    public function loadDirectory(string $path, bool $inProject): array
    {
        $nodes = [];
        $directoryIterator = new RecursiveDirectoryIterator(
            $path,
            FilesystemIterator::SKIP_DOTS | FilesystemIterator::CURRENT_AS_PATHNAME,
        );
        foreach (new RecursiveIteratorIterator($directoryIterator) as $filePath) {
            if (preg_match('/\.php$/', $filePath)) {
                $nodes = array_merge($nodes, $this->loadFile($filePath, $inProject));
            }
        }

        return $nodes;
    }

    /**
     * @param string $path File path
     * @param bool $inProject Whether file is within project
     * @return array<string, \Cake\ApiDocs\Reflection\LoadedNode>
     */
    public function loadFile(string $path, bool $inProject): array
    {
        // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged -- Convert filesystem warnings into useful exceptions.
        $contents = @file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException(sprintf('Unable to read source file `%s`.', $path));
        }
        try {
            $stmts = $this->parser->parse($contents);
        } catch (Error $error) {
            throw new RuntimeException(sprintf('Unable to parse `%s`: %s', $path, $error->getMessage()), 0, $error);
        }

        $traverser = new NodeTraverser();
        $visitor = new FileVisitor(new Factory(), substr($path, strlen($this->projectPath) + 1), $inProject);
        $traverser->addVisitor($visitor);
        $traverser->traverse($stmts);

        $nodes = $visitor->getNodes();
        foreach ($nodes as $node) {
            if ($node instanceof ReflectedClassLike) {
                $this->cache[$node->qualifiedName()] = $node;
            }
        }

        return $nodes;
    }
}
