<?php

declare(strict_types=1);

namespace HtmlAssertions\Assertions;

use Dom\HTMLDocument;
use HtmlAssertions\Abstracts\AssertionsAbstract;
use HtmlAssertions\Exceptions\InvalidHtmlException;
use PHPUnit\Framework\Assert;
use Throwable;

/**
 * Asserts that an HTML string is not blank and that PHP's HTML5 parser reports no errors in it.
 *
 * The HTML may be a whole document or a snippet, so a missing doctype is
 * not an error, and neither is a table part such as "<tr>" without its
 * table at the start of a snippet. This is a syntax check, not full conformance checking: the
 * parser doesn't report everything the HTML standard forbids, such as an
 * unclosed div, duplicate attributes or ids, or unknown elements.
 *
 * The HTML is parsed when the assertion is created; assert() then checks
 * the result.
 *
 * @package HtmlAssertions\Assertions
 */
final class AssertValidHtml extends AssertionsAbstract
{
    /**
     * The parser's error for content before any doctype, which every snippet causes.
     */
    private const MISSING_DOCTYPE = 'unexpected-token-in-initial-mode';

    /**
     * Descriptions of the errors found, in the order the parser reported them.
     *
     * @var list<string>
     */
    private array $errors;

    /**
     * Parse the HTML and collect the parser's errors.
     *
     * @param string $html    The HTML to check: a document or a snippet.
     * @param string $message A custom failure message. When empty, a default message listing the errors is used.
     *
     * @throws InvalidHtmlException If the HTML cannot be loaded at all.
     */
    public function __construct(private string $html, private string $message = "")
    {
        $this->errors = trim($this->html) === '' ? ['the HTML is blank'] : $this->findErrors();
    }

    /**
     * Assert that the HTML is not blank and has no parse errors.
     *
     * Fails the current test through PHPUnit otherwise, listing each error
     * with its line and column.
     */
    public function assert(): void
    {
        Assert::assertTrue(
            $this->errors === [],
            $this->message ?: sprintf(
                "Failed asserting that HTML is valid; found %d error(s):\n- %s",
                count($this->errors),
                implode("\n- ", $this->errors)
            )
        );
    }

    /**
     * Parse the HTML and describe each error the parser reports, except a missing doctype.
     *
     * libxml errors are collected internally so they don't surface as PHP
     * warnings. Errors the caller had already collected are left in place.
     *
     * @return list<string> The descriptions, such as "line 2, column 5: tree error unexpected-closed-token".
     *
     * @throws InvalidHtmlException If the HTML cannot be loaded at all.
     */
    private function findErrors(): array
    {
        $context = $this->getSnippetContext($this->html);
        $previous = libxml_use_internal_errors(true);
        $existingErrors = count(libxml_get_errors());
        try {
            HTMLDocument::createFromString($context . $this->html);
            $libxmlErrors = array_slice(libxml_get_errors(), $existingErrors);
        } catch (Throwable $error) {
            throw new InvalidHtmlException('Unable to parse the supplied HTML: ' . $error->getMessage(), 0, $error);
        } finally {
            if ($previous === false) {
                libxml_clear_errors();
            }
            libxml_use_internal_errors($previous);
        }

        $errors = [];
        foreach ($libxmlErrors as $libxmlError) {
            if (str_contains($libxmlError->message, self::MISSING_DOCTYPE)) {
                continue;
            }

            // The parser repeats the position at the end of its message: "... in Entity, line: 1, column: 2-5".
            $errors[] = sprintf(
                'line %d, column %d: %s',
                $libxmlError->line,
                $libxmlError->line === 1 ? $libxmlError->column - strlen($context) : $libxmlError->column,
                trim(explode(' in Entity, line:', $libxmlError->message)[0])
            );
        }

        return $errors;
    }
}
