<?php
return (new PhpCsFixer\Config())
    ->setRules(['@Symfony' => true, 'declare_strict_types' => true])
    ->setRiskyAllowed(true)
    ->setFinder(PhpCsFixer\Finder::create()->in([__DIR__.'/src',__DIR__.'/tests',__DIR__.'/migrations'])->name('*.php'));
