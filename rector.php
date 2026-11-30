<?php

declare(strict_types=1);

use Rector\CodeQuality\Rector\Catch_\ThrowWithPreviousExceptionRector;
use Rector\Config\RectorConfig;
use Rector\Symfony\CodeQuality\Rector\Class_\EventSubscriberToAttributeRector;
use Rector\ValueObject\PhpVersion;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/src',
        __DIR__ . '/tests',
    ])
    ->withPhpVersion(PhpVersion::PHP_82)
    ->withComposerBased(symfony: true)
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
    )
    ->withSkip([
        __DIR__ . '/vendor',
        __DIR__ . '/tests/Fixtures',
        // Literal copies of the v1.17.1 write path (equivalence tests): never rewritten.
        __DIR__ . '/tests/Support/Legacy',
        __DIR__ . '/demo',
        // Subscribers wired explicitly in the bundle's service config (the worker-state subscriber gets an iterator of
        // IGNORE_ON_UNINITIALIZED references and subscribes optional Messenger events by name).
        // 1.20 (REQ-RUNTIME-004 rule 7): the HttpClient exception is not chained on purpose, its message may quote
        // the API key (Google's ?key=); the rethrown message is redacted instead.
        ThrowWithPreviousExceptionRector::class => [
            __DIR__ . '/src/MachineTranslation/DeeplMachineTranslator.php',
            __DIR__ . '/src/MachineTranslation/GoogleTranslateMachineTranslator.php',
            __DIR__ . '/src/MachineTranslation/LibreTranslateMachineTranslator.php',
        ],
        EventSubscriberToAttributeRector::class => [
            __DIR__ . '/src/EventSubscriber/MissingLogUiAccessSubscriber.php',
            __DIR__ . '/src/TextOverride/EventSubscriber/TranslationOverridesClearSubscriber.php',
            __DIR__ . '/src/EventSubscriber/EntityManagerBoundarySubscriber.php',
        ],
    ]);
