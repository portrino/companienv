<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\ValueObject\PhpVersion;

return RectorConfig::configure()
    ->withPaths([
        dirname(__DIR__) . '/src',
        dirname(__DIR__) . '/tests',
    ])
    // The lowest supported PHP version (composer.json), newer sets would introduce syntax PHP 8.3 lacks
    ->withPhpVersion(PhpVersion::PHP_83)
    ->withPhpSets(php83: true)
    ->withRules([
    ]);
