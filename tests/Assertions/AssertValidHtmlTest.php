<?php

declare(strict_types=1);

namespace HtmlAssertions\Tests\Assertions;

use HtmlAssertions\Assertions\AssertValidHtml;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests for AssertValidHtml: passing on documents and snippets without
 * parse errors, failing (with default or custom messages, listing each
 * error) on malformed or blank HTML, and leaving libxml's state alone.
 *
 * @package HtmlAssertions\Tests\Assertions
 */
#[CoversClass(AssertValidHtml::class)]
final class AssertValidHtmlTest extends TestCase
{
    /**
     * HTML in which the parser reports no errors.
     *
     * @return array<string, array{string}>
     */
    public static function validHtml(): array
    {
        return [
            'document' => ['<!DOCTYPE html><html><head><title>Hi</title></head><body><p>Hi</p></body></html>'],
            'document without doctype' => ['<html><head><title>Hi</title></head><body><p>Hi</p></body></html>'],
            'snippet' => ['<div class="card"><p>Fish &amp; chips</p><br></div>'],
            'several top-level elements' => ['<h2>Hi</h2><p>One</p><p>Two</p>'],
            'list item' => ['<li>One</li>'],
            'table row' => ['<tr><td>One</td></tr>'],
            'table cells' => ['<td>One</td><td>Two</td>'],
            'table sections' => ["\n<!-- rows -->\n<THEAD><tr><th>One</th></tr></THEAD><tbody></tbody>"],
            'table columns' => ['<col><col>'],
            'text' => ['Crème brûlée'],
            'optional end tags' => ['<ul><li>One<li>Two</ul>'],
            'custom element' => ['<my-card>Hi</my-card>'],
            'svg' => ['<svg viewBox="0 0 1 1"><path d="M0 0"/></svg>'],
            'script' => ['<script>if (a < b && c) {}</script>'],
            'long document' => [str_repeat("<p>Crème &amp; <b>co</b></p>\n", 2000)],
        ];
    }

    /**
     * The assertion passes when the parser reports no errors.
     *
     * @param string $html The HTML to check.
     */
    #[DataProvider('validHtml')]
    public function testPassesOnValidHtml(string $html): void
    {
        (new AssertValidHtml($html))->assert();
    }

    /**
     * Mistakes the parser is known not to report, as documented in the README.
     *
     * @return array<string, array{string}>
     */
    public static function unreportedMistakes(): array
    {
        return [
            'unclosed div' => ['<div><p>Hi</p>'],
            'stray formatting end tag' => ['<p>Hi</p></em>'],
            'duplicate attribute' => ['<p id="a" id="b">Hi</p>'],
            'duplicate id' => ['<p id="a">Hi</p><p id="a">Hi</p>'],
            'unknown element' => ['<foo>Hi</foo>'],
        ];
    }

    /**
     * The assertion passes on mistakes the parser doesn't report. If this
     * starts failing, the parser has become stricter: update the README.
     *
     * @param string $html The HTML to check.
     */
    #[DataProvider('unreportedMistakes')]
    public function testPassesOnMistakesTheParserDoesNotReport(string $html): void
    {
        (new AssertValidHtml($html))->assert();
    }

    /**
     * HTML that fails, with the errors listed in the default message.
     *
     * @return array<string, array{string, list<string>}>
     */
    public static function invalidHtml(): array
    {
        return [
            'empty' => ['', ['the HTML is blank']],
            'whitespace' => [" \n ", ['the HTML is blank']],
            'stray end tag' => [
                "<div>\n  <p>Hi</p>\n  </span>\n</div>",
                ['line 3, column 5: tree error unexpected-closed-token'],
            ],
            'error on the first line of a table row' => [
                '<tr><td>Hi</span></td></tr>',
                ['line 1, column 13: tree error unexpected-closed-token'],
            ],
            'error on a later line of a table row' => [
                "<tr>\n<td>Hi</span></td></tr>",
                ['line 2, column 9: tree error unexpected-closed-token'],
            ],
            'div in paragraph' => [
                '<p><div>Hi</div></p>',
                ['line 1, column 19: tree error unexpected-closed-token'],
            ],
            'unknown entity' => [
                '<p>&nosuch;</p>',
                ['line 1, column 11: tokenizer error unknown-named-character-reference'],
            ],
            'late in a long document' => [
                str_repeat("<p>Crème &amp; <b>co</b></p>\n", 2000) . '</span>',
                ['line 2001, column 3: tree error unexpected-closed-token'],
            ],
            'several errors' => [
                "<p>Hi</p>\n</span>\n</section>",
                [
                    'line 2, column 3: tree error unexpected-closed-token',
                    'line 3, column 3: tree error unexpected-closed-token',
                ],
            ],
        ];
    }

    /**
     * The assertion fails with the default message, listing every error but
     * a missing doctype. PHPUnit appends its own assertTrue() detail.
     *
     * @param string       $html   The HTML to check.
     * @param list<string> $errors The errors the message lists.
     */
    #[DataProvider('invalidHtml')]
    public function testFailsOnInvalidHtml(string $html, array $errors): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(sprintf(
            "Failed asserting that HTML is valid; found %d error(s):\n- %s\n"
            . 'Failed asserting that false is true.',
            count($errors),
            implode("\n- ", $errors)
        ));

        (new AssertValidHtml($html))->assert();
    }

    /**
     * A table row inside an element that can't hold one fails.
     */
    public function testFailsOnTableRowOutsideTable(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('unexpected-token');

        (new AssertValidHtml('<div><tr><td>Hi</td></tr></div>'))->assert();
    }

    /**
     * Misnested formatting elements fail.
     */
    public function testFailsOnMisnestedElements(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('unexpected-element-in-open-elements-stack');

        (new AssertValidHtml('<p><b><i>Hi</b></i></p>'))->assert();
    }

    /**
     * A custom message replaces the default failure message. PHPUnit still
     * appends its own assertTrue() detail.
     */
    public function testFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The page should be valid.\n"
            . 'Failed asserting that false is true.'
        );

        (new AssertValidHtml('</span>', 'The page should be valid.'))->assert();
    }

    /**
     * Errors the caller had already collected are neither reported nor cleared.
     */
    public function testIgnoresAndKeepsExistingLibxmlErrors(): void
    {
        $previous = libxml_use_internal_errors(true);
        try {
            simplexml_load_string('<broken');
            $existing = count(libxml_get_errors());
            self::assertGreaterThan(0, $existing);

            (new AssertValidHtml('<!DOCTYPE html><title>Hi</title>'))->assert();

            self::assertCount($existing, libxml_get_errors());
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
