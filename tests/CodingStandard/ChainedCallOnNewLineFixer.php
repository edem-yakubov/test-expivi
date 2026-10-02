<?php

declare(strict_types=1);

namespace Tests\CodingStandard;

use PhpCsFixer\AbstractFixer;
use PhpCsFixer\Fixer\WhitespacesAwareFixerInterface;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
use PhpCsFixer\Tokenizer\Tokens;
use SplFileInfo;

/**
 * Puts every call made on the result of another call on its own line: `Post::query()->latest()->get()` becomes
 * three lines. The first call of a chain stays where it is, because its object is a variable, a property, a class
 * or a `new` expression, not a call.
 *
 * One exception keeps short expressions readable: a chain nested in a one-line argument list, array or condition
 * (`$this->page($query->latest()->get(), $limit)`) stays inline while the line fits. When LineLengthFixer splits
 * that list over lines, the next run splits the chain too.
 *
 * Symplify's MethodChainingNewlineFixer can't enforce this: it skips static and function-call chains and chains
 * after `])`. Runs inside ECS (see ecs.php), which brings PHP-CS-Fixer; the application never loads it.
 */
final class ChainedCallOnNewLineFixer extends AbstractFixer implements WhitespacesAwareFixerInterface
{
    private const ARROWS = [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR];

    private const NAMES = [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED, T_NAME_RELATIVE];

    public function getName(): string
    {
        return 'App/chained_call_on_new_line';
    }

    public function getDefinition(): FixerDefinitionInterface
    {
        return new FixerDefinition(
            'A method called on the result of another call starts on its own line.',
            [new CodeSample("<?php\n\$posts = Post::query()->latest()->get();\n")],
        );
    }

    /**
     * Before LineLengthFixer (5): broken chains often make a long line short enough to keep its arguments together.
     */
    public function getPriority(): int
    {
        return 40;
    }

    public function isCandidate(Tokens $tokens): bool
    {
        return $tokens->isAnyTokenKindsFound(self::ARROWS);
    }

    protected function applyFix(SplFileInfo $file, Tokens $tokens): void
    {
        $insideStrings = $this->indexesInsideStrings($tokens);

        // Backwards, so inserting whitespace never moves a token that is still to be visited
        for ($arrow = $tokens->count() - 1; $arrow > 0; $arrow--) {
            if (! $tokens[$arrow]->isGivenKind(self::ARROWS) || isset($insideStrings[$arrow])) {
                continue;
            }

            $object = $tokens->getPrevMeaningfulToken($arrow);

            if ($object === null
                || ! $this->callsMethodOnCallResult($tokens, $arrow, $object)
                || $tokens->isPartialCodeMultiline($object, $arrow)
                || $this->isInsideOneLineList($tokens, $arrow)) {
                continue;
            }

            $tokens->ensureWhitespaceAtIndex(
                $arrow - 1,
                1,
                $this->whitespacesConfig->getLineEnding().$this->indentation($tokens, $arrow),
            );
        }
    }

    /**
     * True for the arrow of `->name(` (or `?->name(`) whose object closes a call: `foo()`, `$x->foo()`, `X::foo()`,
     * `$fn()` or `foo()()`, but not `new Foo()` or a parenthesised expression.
     */
    private function callsMethodOnCallResult(Tokens $tokens, int $arrow, int $object): bool
    {
        $name = $tokens->getNextMeaningfulToken($arrow);
        $parenthesis = $name === null ? null : $tokens->getNextMeaningfulToken($name);

        if ($parenthesis === null
            || ! $tokens[$name]->isGivenKind(T_STRING)
            || ! $tokens[$parenthesis]->equals('(')
            || ! $tokens[$object]->equals(')')) {
            return false;
        }

        $callee = $tokens->getPrevMeaningfulToken(
            $tokens->findBlockStart(Tokens::BLOCK_TYPE_PARENTHESIS_BRACE, $object)
        );

        if ($callee === null) {
            return false;
        }

        if ($tokens[$callee]->isGivenKind(self::NAMES)) {
            $beforeCallee = $tokens->getPrevMeaningfulToken($callee);

            return $beforeCallee === null || ! $tokens[$beforeCallee]->isGivenKind(T_NEW);
        }

        return $tokens[$callee]->isGivenKind(T_VARIABLE) || $tokens[$callee]->equals(')') || $tokens[$callee]->equals(
            ']'
        );
    }

    /**
     * True when the innermost bracket around the arrow opens a list (arguments, array, condition) that continues on
     * the same line. A chain in a statement or a block, or in a list already split over lines, is not inside one.
     */
    private function isInsideOneLineList(Tokens $tokens, int $arrow): bool
    {
        for ($index = $arrow - 1; $index >= 0; $index--) {
            $block = Tokens::detectBlockType($tokens[$index]);

            if ($block === null) {
                if ($tokens[$index]->equals(';')) {
                    return false;
                }

                continue;
            }

            if (! $block['isStart']) {
                $index = $tokens->findBlockStart($block['type'], $index);

                continue;
            }

            if ($block['type'] === Tokens::BLOCK_TYPE_CURLY_BRACE) {
                return false;
            }

            $next = $tokens[$index + 1];

            return ! $next->isWhitespace() || ! str_contains($next->getContent(), "\n");
        }

        return false;
    }

    /**
     * A chain that already has calls on their own lines gets their indentation; otherwise the call is indented one
     * level deeper than the line it leaves. Pint's method_chaining_indentation settles the final indentation.
     */
    private function indentation(Tokens $tokens, int $arrow): string
    {
        for ($index = $arrow - 1; $index >= 0; $index--) {
            $content = $tokens[$index]->getContent();
            $newline = strrpos($content, "\n");

            if (! $tokens[$index]->isWhitespace() || $newline === false) {
                continue;
            }

            $lineIndentation = substr($content, $newline + 1);
            $lineStart = $tokens->getNextMeaningfulToken($index);

            return $lineStart !== null && $tokens[$lineStart]->isGivenKind(self::ARROWS)
                ? $lineIndentation
                : $lineIndentation.$this->whitespacesConfig->getIndent();
        }

        return $this->whitespacesConfig->getIndent();
    }

    /**
     * Calls inside an interpolated string or heredoc (`"{$post->author()->name()}"`) must stay on one line.
     *
     * @return array<int, true>
     */
    private function indexesInsideStrings(Tokens $tokens): array
    {
        $inside = [];
        $depth = 0;

        foreach ($tokens as $index => $token) {
            if ($token->isGivenKind(T_START_HEREDOC) || ($token->equals('"') && $depth === 0)) {
                $depth++;
            } elseif ($token->isGivenKind(T_END_HEREDOC) || $token->equals('"')) {
                $depth--;
            } elseif ($depth > 0) {
                $inside[$index] = true;
            }
        }

        return $inside;
    }
}
