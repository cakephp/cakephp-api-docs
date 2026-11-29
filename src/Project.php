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

use Cake\ApiDocs\Reflection\ReflectedClass;
use Cake\ApiDocs\Reflection\ReflectedClassLike;
use Cake\ApiDocs\Reflection\ReflectedInterface;
use Cake\ApiDocs\Util\MergeUtil;
use Cake\Core\InstanceConfigTrait;
use Cake\Log\LogTrait;
use Composer\Autoload\ClassLoader;
use RuntimeException;

class Project
{
    use InstanceConfigTrait;

    use LogTrait;

    /**
     * @var array<string, \Cake\ApiDocs\ProjectNamespace>
     */
    public array $namespaces;

    protected Loader $loader;

    protected ?ClassLoader $classLoader;

    protected array $cache = [];

    protected array $_defaultConfig = [];

    /**
     * Loads projects.
     *
     * @param string $projectPath Project path
     * @param array $config Project config
     */
    public function __construct(string $projectPath, array $config)
    {
        $this->setConfig($config);

        foreach ((array)$this->_config['namespaces'] as $namespace) {
            $this->namespaces[$namespace] = new ProjectNamespace($namespace, $namespace);
        }

        $this->loader = new Loader($projectPath, $config['phpVersion'] ?? null);
        $this->classLoader = $this->createClassLoader($projectPath);

        foreach ($this->_config['sourceDirs'] as $dir) {
            $this->log(sprintf('Loading sources from `%s`', $dir), 'info');
            $nodes = $this->loader->loadDirectory($projectPath . DIRECTORY_SEPARATOR . $dir, true);

            foreach ($nodes as $node) {
                if ($node instanceof ReflectedClassLike) {
                    $this->cache[$node->qualifiedName()] = $node;

                    if (in_array($node->qualifiedName(), $config['exclude']['classes'] ?? [], true)) {
                        continue;
                    }
                }

                if (in_array($node->context->namespace, $config['exclude']['namespaces'] ?? [], true)) {
                    continue;
                }

                $namespace = $this->getNamespace($node->context->namespace);
                $namespace->addNode($node);
            }
        }
        ksort($this->namespaces);

        $this->mergeInherited();
    }

    /**
     * @return void
     */
    protected function mergeInherited(): void
    {
        $classLikeMerger = function (ReflectedClassLike $ref) use (&$classLikeMerger): void {
            foreach ($ref->uses as $use) {
                $trait = $this->findClassLike($ref->context->resolveClassLike($use));
                if (!$trait) {
                    continue;
                }
                $classLikeMerger($trait);
                MergeUtil::mergeClassLike($ref, $trait);
            }

            if ($ref instanceof ReflectedClass) {
                foreach ($ref->implements as $implement) {
                    $interface = $this->findClassLike($ref->context->resolveClassLike($implement));
                    if (!$interface) {
                        continue;
                    }
                    $classLikeMerger($interface);
                    MergeUtil::mergeClassLike($ref, $interface);
                }
            }

            if ($ref instanceof ReflectedInterface || $ref instanceof ReflectedClass) {
                foreach ((array)$ref->extends ?? [] as $extend) {
                    $interface = $this->findClassLike($ref->context->resolveClassLike($extend));
                    if (!$interface) {
                        continue;
                    }
                    $classLikeMerger($interface);
                    MergeUtil::mergeClassLike($ref, $interface);
                }
            }
        };

        $namespaceMerger = function (ProjectNamespace $ns) use (&$namespaceMerger, $classLikeMerger): void {
            foreach ($ns->children as $child) {
                $namespaceMerger($child);
            }

            foreach ($ns->interfaces as $interface) {
                $classLikeMerger($interface);
            }
            foreach ($ns->traits as $trait) {
                $classLikeMerger($trait);
            }
            foreach ($ns->classes as $class) {
                $classLikeMerger($class);
            }
        };

        array_walk($this->namespaces, fn($namespace) => $namespaceMerger($namespace));
    }

    /**
     * @param string $qualifiedName Qualified name
     * @return \Cake\ApiDocs\Reflection\ReflectedClassLike|null
     */
    protected function findClassLike(string $qualifiedName): ?ReflectedClassLike
    {
        if (array_key_exists($qualifiedName, $this->cache)) {
            return $this->cache[$qualifiedName];
        }

        if (!$this->classLoader) {
            return null;
        }

        $path = $this->classLoader->findFile($qualifiedName);
        if ($path === false) {
            return null;
        }

        $nodes = $this->loader->loadFile($path, false);
        foreach ($nodes as $node) {
            if ($node instanceof ReflectedClassLike && $node->qualifiedName() === $qualifiedName) {
                return $node;
            }
        }

        return $this->cache[$qualifiedName] = null;
    }

    /**
     * @param string $projectPath Project path
     * @return \Composer\Autoload\ClassLoader|null
     */
    protected function createClassLoader(string $projectPath): ?ClassLoader
    {
        // try to find vendor/ relative to sourceDir
        $vendorDir = $projectPath . DIRECTORY_SEPARATOR . 'vendor';

        $autoloadPath = $vendorDir . DIRECTORY_SEPARATOR . 'autoload.php';
        if (!file_exists($autoloadPath)) {
            $this->log("Unable to find class loader at `$autoloadPath`", 'warning');

            return null;
        }

        $this->log("Found class loader at `$autoloadPath`", 'info');
        $loader = new ClassLoader($vendorDir);

        // Get geneated class name from autoload_static.php
        $staticPath = $vendorDir . DIRECTORY_SEPARATOR . 'composer' . DIRECTORY_SEPARATOR . 'autoload_static.php';
        $contents = file_get_contents($staticPath);
        if ($contents === false) {
            $this->log("Unable to load `$staticPath`", 'error');

            return false;
        }

        if (preg_match('/class (.*)\n/', $contents, $matches) === false) {
            $this->log("Unable to find class in `$staticPath`", 'error');

            return false;
        }

        require $staticPath;

        $staticClass = '\\Composer\\Autoload\\' . $matches[1];
        call_user_func($staticClass::getInitializer($loader));

        return $loader;
    }

    /**
     * Finds or creates project namespace.
     *
     * @param string|null $qualifiedName Qualified name
     * @return self|null
     */
    protected function getNamespace(?string $qualifiedName): ProjectNamespace
    {
        if ($qualifiedName === null) {
            return $this->namespaces[''] ??= new ProjectNamespace('Global', null);
        }

        $namespace = null;
        foreach ($this->namespaces as $root) {
            if (str_starts_with($qualifiedName, $root->qualifiedName)) {
                $namespace = $root;
                break;
            }
        }

        if ($namespace === null) {
            throw new RuntimeException(sprintf('Namespace `%s` is part of the project namespaces.', $qualifiedName));
        }

        if ($namespace->qualifiedName === $qualifiedName) {
            return $namespace;
        }

        $names = explode('\\', substr($qualifiedName, strlen($namespace->qualifiedName) + 1));
        foreach ($names as $name) {
            if (isset($namespace->children[$name])) {
                $namespace = $namespace->children[$name];
                continue;
            }

            $child = new ProjectNamespace($name, $namespace->qualifiedName . '\\' . $name);
            $namespace->children[$name] = $child;
            ksort($namespace->children);

            $namespace = $child;
        }

        return $namespace;
    }
}
