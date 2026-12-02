<?php

declare(strict_types=1);

namespace HtmlAssertions\Tests\Assertions;

use HtmlAssertions\Abstracts\AssertionsAbstract;
use HtmlAssertions\Assertions\AssertElementContentEquals;
use HtmlAssertions\Assertions\AssertElementCount;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * Tests that the shared parsing in AssertionsAbstract accepts HTML snippets,
 * including table parts without their table, and adds no table elements of
 * its own to what selectors can match.
 *
 * @package HtmlAssertions\Tests\Assertions
 */
#[CoversClass(AssertionsAbstract::class)]
#[UsesClass(AssertElementContentEquals::class)]
#[UsesClass(AssertElementCount::class)]
final class SnippetTest extends TestCase
{
    /**
     * Snippets with a selector and the exact number of elements it matches.
     *
     * @return array<string, array{string, string, int}>
     */
    public static function snippets(): array
    {
        return [
            'several top-level elements' => ['<p>One</p><p>Two</p>', 'body > p', 2],
            'list item' => ['<li>One</li>', 'li', 1],
            'option' => ['<option>One</option>', 'option', 1],
            'caption' => ['<caption>One</caption>', 'body > caption', 1],
            'colgroup' => ['<colgroup><col></colgroup>', 'body > colgroup > col', 1],
            'col' => ['<col><col>', 'body > col', 2],
            'thead' => ['<thead><tr><th>One</th></tr></thead>', 'body > thead > tr > th', 1],
            'tbody' => ['<tbody></tbody><tbody></tbody>', 'body > tbody', 2],
            'tfoot' => ['<tfoot></tfoot>', 'body > tfoot', 1],
            'tr' => ['<tr class="a"></tr><tr></tr>', 'body > tr', 2],
            'td' => ['<td>One</td><td>Two</td>', 'body > td', 2],
            'th' => ['<th scope="row">One</th><td>Two</td>', 'body > th[scope]', 1],
            'upper case' => ['<TR><TD>One</TD></TR>', 'tr > td', 1],
            'after whitespace and comments' => ["\n <!-- a --> <!-- <p> -->\n<tr></tr>", 'tr', 1],
            'row then section' => ['<tr></tr><tbody><tr></tr></tbody>', 'tr', 2],
            'nested table kept' => ['<td><table><tr><td>One</td></tr></table></td>', 'table', 1],
            'no table added to row' => ['<tr></tr>', 'table, tbody', 0],
            'no row added to cell' => ['<td></td>', 'table, tbody, tr', 0],
            'no colgroup added to col' => ['<col>', 'table, colgroup', 0],
            'similar tag name' => ['<track>', 'track', 1],
        ];
    }

    /**
     * A selector matches exactly the snippet's own elements.
     *
     * @param string $html     The snippet.
     * @param string $selector A CSS selector.
     * @param int    $expected The number of elements it matches.
     */
    #[DataProvider('snippets')]
    public function testFindsElementsInSnippet(string $html, string $selector, int $expected): void
    {
        (new AssertElementCount($html, $selector, $expected))->assert();
    }

    /**
     * Text can be read from a table row without its table.
     */
    public function testReadsTextInTableRow(): void
    {
        (new AssertElementContentEquals('<tr><td>One</td> <td>Two</td></tr>', 'tr', 'One Two'))->assert();
    }
}
