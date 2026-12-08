<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

// Style PSR-12 + suppression des imports (use) inutilisés.
$finder = Finder::create()
    ->in([__DIR__ . '/app', __DIR__ . '/public'])
    ->exclude(['Views', 'ThirdParty'])
    ->name('*.php');

return (new Config())
    ->setRiskyAllowed(false)
    ->setRules([
        '@PSR12'           => true,
        'no_unused_imports' => true,
    ])
    ->setFinder($finder);
