<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

return (new Configuration())
    ->addPathToScan(__DIR__ . '/../src', isDev: false)
    ->addPathToScan(__DIR__ . '/../tests', isDev: true)
    // The Composer integration only runs inside Composer, which provides these classes,
    // so composer/composer must not become a runtime dependency of every project.
    ->ignoreErrorsOnPackageAndPath(
        'composer/composer',
        __DIR__ . '/../src/Companienv/Composer',
        [ErrorType::DEV_DEPENDENCY_IN_PROD]
    );
