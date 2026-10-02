<?php

declare(strict_types=1);

use Symplify\CodingStandard\Fixer\LineLength\LineLengthFixer;
use Symplify\EasyCodingStandard\Config\ECSConfig;
use Tests\CodingStandard\ChainedCallOnNewLineFixer;
use Tests\CodingStandard\MaxLineLengthSniff;

// ECS loads this file more than once, so the project's own checkers live in their own files
require_once __DIR__.'/tests/CodingStandard/ChainedCallOnNewLineFixer.php';
require_once __DIR__.'/tests/CodingStandard/MaxLineLengthSniff.php';

$maxLineLength = 120;

/*
 * Layout rules that Pint's rule set lacks, and nothing else, so the two tools never disagree (D14.1):
 * - a method called on the result of another call starts on its own line (ChainedCallOnNewLineFixer);
 * - lines are at most 120 characters (D14.2): LineLengthFixer splits long argument, parameter and array lists,
 *   and MaxLineLengthSniff fails on any line that is still too long.
 *
 * `make pint` runs these fixers before Pint, which then indents the chains; `make lint` checks both.
 */

return ECSConfig::configure()
    ->withPaths([
        __DIR__.'/app',
        __DIR__.'/bootstrap',
        __DIR__.'/config',
        __DIR__.'/database',
        __DIR__.'/modules',
        __DIR__.'/routes',
        __DIR__.'/tests',
    ])
    ->withRootFiles()
    ->withSkip([
        __DIR__.'/bootstrap/cache',
    ])
    ->withRules([
        ChainedCallOnNewLineFixer::class,
    ])
    ->withConfiguredRule(LineLengthFixer::class, [
        LineLengthFixer::LINE_LENGTH => $maxLineLength,
        LineLengthFixer::INLINE_SHORT_LINES => false,
    ])
    ->withConfiguredRule(MaxLineLengthSniff::class, [
        'lineLimit' => $maxLineLength,
        'absoluteLineLimit' => $maxLineLength,
    ]);
