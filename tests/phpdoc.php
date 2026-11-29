<?php
declare(strict_types=1);

use Cake\ApiDocs\Reflection\DocBlock;
use Cake\ApiDocs\Util\DocUtil;

require dirname(__DIR__) . '/vendor/autoload.php';

$type = 'array{foo: int, bar?: list<string>}';
if ((string)DocUtil::parseType($type) !== $type) {
    throw new RuntimeException('Structured PHPDoc types must retain their fields and types.');
}
$doc = new DocBlock('/** @return array{foo: int} Valid return description. */');
if ((string)$doc->tags['return']->type !== 'array{foo: int}') {
    throw new RuntimeException('Valid return types must still be documented.');
}
foreach (['return', 'var'] as $tag) {
    $doc = new DocBlock('/** @' . $tag . ' array{foo: int}} */');
    if (isset($doc->tags[$tag])) {
        throw new RuntimeException('Malformed PHPDoc tags must be ignored so native types can be used.');
    }
}
if (DocUtil::parseBlock(null)->children !== []) {
    throw new RuntimeException('Missing docblocks must remain supported.');
}
echo "PHPDoc parser regression checks passed.\n";
