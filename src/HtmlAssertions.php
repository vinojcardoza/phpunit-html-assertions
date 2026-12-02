<?php

declare(strict_types=1);

namespace HtmlAssertions;

use HtmlAssertions\Assertions\AssertAttributeEquals;
use HtmlAssertions\Assertions\AssertAttributeExists;
use HtmlAssertions\Assertions\AssertElementContains;
use HtmlAssertions\Assertions\AssertElementContentEquals;
use HtmlAssertions\Assertions\AssertElementContentNotEquals;
use HtmlAssertions\Assertions\AssertElementCount;
use HtmlAssertions\Assertions\AssertElementCountGreaterThan;
use HtmlAssertions\Assertions\AssertElementCountLessThan;
use HtmlAssertions\Assertions\AssertElementExists;
use HtmlAssertions\Assertions\AssertElementNotContains;
use HtmlAssertions\Assertions\AssertElementNotExists;
use HtmlAssertions\Assertions\AssertValidHtml;
use HtmlAssertions\Exceptions\InvalidHtmlException;
use HtmlAssertions\Exceptions\InvalidSelectorException;

/**
 * Entry point for the library's HTML assertions.
 *
 * Create an instance in a PHPUnit test and call its methods to assert on
 * rendered HTML. Selectors are CSS selectors, or XPath expressions
 * prefixed with "xpath:". The HTML can be a whole document or a snippet.
 *
 * @package HtmlAssertions
 */
final class HtmlAssertions
{
    /**
     * Assert that an HTML string contains at least one element matching a selector.
     *
     * @param string $html     The HTML to search.
     * @param string $selector A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param string $message  A custom failure message. When empty, a default message naming the selector is used.
     *
     * @throws InvalidHtmlException     If the HTML cannot be parsed.
     * @throws InvalidSelectorException If the selector is invalid or matches something other than elements.
     */
    public function assertElementExists(string $html, string $selector, string $message = ''): void
    {
        (new AssertElementExists($html, $selector, $message))->assert();
    }

    /**
     * Assert that an HTML string contains no element matching a selector.
     *
     * @param string $html     The HTML to search.
     * @param string $selector A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param string $message  A custom failure message. When empty, a default message naming the
     *                         selector and the number of elements found is used.
     *
     * @throws InvalidHtmlException     If the HTML cannot be parsed.
     * @throws InvalidSelectorException If the selector is invalid or matches something other than elements.
     */
    public function assertElementNotExists(string $html, string $selector, string $message = ''): void
    {
        (new AssertElementNotExists($html, $selector, $message))->assert();
    }

    /**
     * Assert that an HTML string contains exactly the given number of elements matching a selector.
     *
     * @param string $html     The HTML to search.
     * @param string $selector A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param int    $expected The exact number of elements the selector must match. Zero is allowed.
     * @param string $message  A custom failure message. When empty, a default message naming the
     *                         selector and both counts is used.
     *
     * @throws \InvalidArgumentException If the expected count is negative.
     * @throws InvalidHtmlException      If the HTML cannot be parsed.
     * @throws InvalidSelectorException  If the selector is invalid or matches something other than elements.
     */
    public function assertElementCount(string $html, string $selector, int $expected, string $message = ''): void
    {
        (new AssertElementCount($html, $selector, $expected, $message))->assert();
    }

    /**
     * Assert that an HTML string contains more than the given number of elements matching a selector.
     *
     * @param string $html     The HTML to search.
     * @param string $selector A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param int    $limit    The number of elements the selector must match more than. Zero is allowed.
     * @param string $message  A custom failure message. When empty, a default message naming the
     *                         selector, the limit and the number found is used.
     *
     * @throws \InvalidArgumentException If the limit is negative.
     * @throws InvalidHtmlException      If the HTML cannot be parsed.
     * @throws InvalidSelectorException  If the selector is invalid or matches something other than elements.
     */
    public function assertElementCountGreaterThan(
        string $html,
        string $selector,
        int $limit,
        string $message = ''
    ): void {
        (new AssertElementCountGreaterThan($html, $selector, $limit, $message))->assert();
    }

    /**
     * Assert that an HTML string contains fewer than the given number of elements matching a selector.
     *
     * @param string $html     The HTML to search.
     * @param string $selector A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param int    $limit    The number of elements the selector must match fewer than. Must be at least one.
     * @param string $message  A custom failure message. When empty, a default message naming the
     *                         selector, the limit and the number found is used.
     *
     * @throws \InvalidArgumentException If the limit is less than one, which no count could be below.
     * @throws InvalidHtmlException      If the HTML cannot be parsed.
     * @throws InvalidSelectorException  If the selector is invalid or matches something other than elements.
     */
    public function assertElementCountLessThan(string $html, string $selector, int $limit, string $message = ''): void
    {
        (new AssertElementCountLessThan($html, $selector, $limit, $message))->assert();
    }

    /**
     * Assert that at least one element matching a selector contains the given text.
     *
     * The comparison is case-sensitive and uses each element's text, including
     * its descendants', with whitespace normalised.
     *
     * @param string $html     The HTML to search.
     * @param string $selector A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param string $expected The text a matching element must contain, with words separated by single spaces.
     * @param string $message  A custom failure message. When empty, a default message naming the
     *                         selector, the expected text and the text found is used.
     *
     * @throws \InvalidArgumentException If the expected text is empty.
     * @throws InvalidHtmlException      If the HTML cannot be parsed.
     * @throws InvalidSelectorException  If the selector is invalid or matches something other than elements.
     */
    public function assertElementContains(string $html, string $selector, string $expected, string $message = ''): void
    {
        (new AssertElementContains($html, $selector, $expected, $message))->assert();
    }

    /**
     * Assert that the text of at least one element matching a selector equals the given text.
     *
     * The comparison is case-sensitive and uses each element's whole text,
     * including its descendants', with whitespace normalised.
     *
     * @param string $html     The HTML to search.
     * @param string $selector A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param string $expected The exact text a matching element must have, with words separated by single
     *                         spaces and no space around it. An empty string matches an element without text.
     * @param string $message  A custom failure message. When empty, a default message naming the
     *                         selector, the expected text and the text found is used.
     *
     * @throws InvalidHtmlException     If the HTML cannot be parsed.
     * @throws InvalidSelectorException If the selector is invalid or matches something other than elements.
     */
    public function assertElementContentEquals(
        string $html,
        string $selector,
        string $expected,
        string $message = ''
    ): void {
        (new AssertElementContentEquals($html, $selector, $expected, $message))->assert();
    }

    /**
     * Assert that at least one element matching a selector has the given attribute.
     *
     * The attribute may have any value, including none, and its name is
     * compared case-insensitively.
     *
     * @param string $html      The HTML to search.
     * @param string $selector  A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param string $attribute The name of the attribute a matching element must have.
     * @param string $message   A custom failure message. When empty, a default message naming the
     *                          selector, the attribute and the number of elements found is used.
     *
     * @throws \InvalidArgumentException If the attribute name is empty.
     * @throws InvalidHtmlException      If the HTML cannot be parsed.
     * @throws InvalidSelectorException  If the selector is invalid or matches something other than elements.
     */
    public function assertAttributeExists(string $html, string $selector, string $attribute, string $message = ''): void
    {
        (new AssertAttributeExists($html, $selector, $attribute, $message))->assert();
    }

    /**
     * Assert that at least one element matching a selector has the given attribute with the given value.
     *
     * The attribute's name is compared case-insensitively. Its value must be
     * identical, including case and whitespace, once entities are decoded.
     *
     * @param string $html      The HTML to search.
     * @param string $selector  A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param string $attribute The name of the attribute a matching element must have.
     * @param string $expected  The exact value the attribute must have. An empty string matches an
     *                          attribute with an empty value or no value, but not a missing attribute.
     * @param string $message   A custom failure message. When empty, a default message naming the
     *                          selector, the attribute, the expected value and what was found is used.
     *
     * @throws \InvalidArgumentException If the attribute name is empty.
     * @throws InvalidHtmlException      If the HTML cannot be parsed.
     * @throws InvalidSelectorException  If the selector is invalid or matches something other than elements.
     */
    public function assertAttributeEquals(
        string $html,
        string $selector,
        string $attribute,
        string $expected,
        string $message = ''
    ): void {
        (new AssertAttributeEquals($html, $selector, $attribute, $expected, $message))->assert();
    }

    /**
     * Assert that elements matching a selector exist and that none of them contains the given text.
     *
     * The comparison is case-sensitive and uses each element's text, including
     * its descendants', with whitespace normalised. The assertion also fails
     * when no element matches, so that a mistyped selector doesn't pass unnoticed.
     *
     * @param string $html       The HTML to search.
     * @param string $selector   A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param string $unexpected The text no matching element may contain, with words separated by single spaces.
     * @param string $message    A custom failure message. When empty, a default message naming the
     *                           selector, the unexpected text and the text containing it is used.
     *
     * @throws \InvalidArgumentException If the unexpected text is empty.
     * @throws InvalidHtmlException      If the HTML cannot be parsed.
     * @throws InvalidSelectorException  If the selector is invalid or matches something other than elements.
     */
    public function assertElementNotContains(
        string $html,
        string $selector,
        string $unexpected,
        string $message = ''
    ): void {
        (new AssertElementNotContains($html, $selector, $unexpected, $message))->assert();
    }

    /**
     * Assert that elements matching a selector exist and that the text of none of them equals the given text.
     *
     * The comparison is case-sensitive and uses each element's whole text,
     * including its descendants', with whitespace normalised. The assertion also
     * fails when no element matches, so that a mistyped selector doesn't pass unnoticed.
     *
     * @param string $html       The HTML to search.
     * @param string $selector   A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param string $unexpected The exact text no matching element may have, with words separated by single
     *                           spaces and no space around it. An empty string rejects elements without text.
     * @param string $message    A custom failure message. When empty, a default message naming the
     *                           selector, the unexpected text and the number of elements with it is used.
     *
     * @throws InvalidHtmlException     If the HTML cannot be parsed.
     * @throws InvalidSelectorException If the selector is invalid or matches something other than elements.
     */
    public function assertElementContentNotEquals(
        string $html,
        string $selector,
        string $unexpected,
        string $message = ''
    ): void {
        (new AssertElementContentNotEquals($html, $selector, $unexpected, $message))->assert();
    }

    /**
     * Assert that an HTML string is not blank and that PHP's HTML5 parser reports no errors in it.
     *
     * The HTML may be a document or a snippet, so a missing doctype is not an
     * error. This is a syntax check, not full conformance checking: the parser
     * doesn't report some mistakes, such as an unclosed div or duplicate ids.
     *
     * @param string $html    The HTML to check.
     * @param string $message A custom failure message. When empty, a default message listing the errors is used.
     *
     * @throws InvalidHtmlException If the HTML cannot be loaded at all.
     */
    public function assertValidHtml(string $html, string $message = ''): void
    {
        (new AssertValidHtml($html, $message))->assert();
    }
}
