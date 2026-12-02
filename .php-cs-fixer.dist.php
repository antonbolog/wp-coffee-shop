<?php

$finder = PhpCsFixer\Finder::create()
    ->in([__DIR__ . '/plugins', __DIR__ . '/themes', __DIR__ . '/warehouse-mock'])
    ->exclude(['build', 'node_modules', 'vendor'])
    ->ignoreVCSIgnored(true);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(false)
    ->setRules(['@PER-CS3.0' => true])
    ->setUsingCache(false)
    ->setFinder($finder);
