<?php

declare(strict_types=1);

namespace Tests\CodingStandard;

use PHP_CodeSniffer\Standards\Generic\Sniffs\Files\LineLengthSniff;

/**
 * Reports every line over the limit (D14.2). ECS drops its LineLengthSniff whenever Symplify's LineLengthFixer is
 * registered, as if they were duplicates, but the fixer only splits argument, parameter and array lists: long
 * comments, strings and conditions still have to be reported. Under another name the sniff stays.
 *
 * Runs inside ECS (see ecs.php), which brings PHP_CodeSniffer; the application never loads it.
 */
final class MaxLineLengthSniff extends LineLengthSniff {}
