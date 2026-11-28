<?php

declare(strict_types=1);

use Behat\Config\Config;
use Behat\Config\Extension;
use Behat\Config\Profile;
use Behat\Config\Suite;
use DVDoug\Behat\CodeCoverage\Extension as CodeCoverageExtension;

// %paths.base% is this build/ directory, so all paths point one level up.
return (new Config())
    ->withProfile((new Profile('default', ['autoload' => ['' => '%paths.base%/../features/bootstrap']]))
        ->withSuite((new Suite('default'))
            ->withContexts('FeatureContext')
            ->withPaths('%paths.base%/../features'))
        ->withExtension(new Extension(CodeCoverageExtension::class, [
            'cache' => '%paths.base%/../.build/behat-code-coverage-cache',
            'filter' => [
                'include' => [
                    'directories' => [
                        '%paths.base%/../src' => null,
                    ],
                ],
                'includeUncoveredFiles' => true,
            ],
            'reports' => [
                // "php" writes the serialized coverage with php-code-coverage < 14 ("serialized" only from 14 on).
                'php' => [
                    'target' => '%paths.base%/../.build/coverage/behat.cov',
                ],
                'text' => [
                    'showColors' => false,
                    'showUncoveredFiles' => true,
                ],
            ],
        ])));
