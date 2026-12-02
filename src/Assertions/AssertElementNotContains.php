<?php

declare(strict_types=1);

namespace HtmlAssertions\Assertions;

use Dom\Element;
use HtmlAssertions\Abstracts\AssertionsAbstract;
use HtmlAssertions\Exceptions\InvalidHtmlException;
use HtmlAssertions\Exceptions\InvalidSelectorException;
use InvalidArgumentException;
use PHPUnit\Framework\Assert;

/**
 * Asserts that elements matching a selector exist and that none of them contains the given text.
 *
 * The selector is a CSS selector, or an XPath expression prefixed with
 * "xpath:". The HTML is queried when the assertion is created; assert()
 * then checks the result. The comparison is case-sensitive and uses each
 * element's text, including its descendants', with whitespace normalised.
 *
 * @package HtmlAssertions\Assertions
 */
final class AssertElementNotContains extends AssertionsAbstract
{
    /**
     * The elements matching the selector, in document order.
     *
     * @var list<Element>
     */
    private array $nodes;

    /**
     * Check the unexpected text, then parse the HTML and find the elements matching the selector.
     *
     * @param string $html       The HTML to search.
     * @param string $selector   A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param string $unexpected The text no matching element may contain, with words separated by single spaces.
     * @param string $message    A custom failure message. When empty, a default message naming the
     *                           selector, the unexpected text and the text containing it is used.
     *
     * @throws InvalidArgumentException If the unexpected text is empty.
     * @throws InvalidHtmlException     If the HTML cannot be parsed.
     * @throws InvalidSelectorException If the selector is invalid or matches something other than elements.
     */
    public function __construct(
        private string $html,
        private string $selector,
        private string $unexpected,
        private string $message = ""
    ) {
        if ($this->unexpected === '') {
            throw new InvalidArgumentException(sprintf(
                'The unexpected text for "%s" must not be empty.',
                $this->selector
            ));
        }

        $this->nodes = $this->getDomNodes($this->html, $this->selector);
    }

    /**
     * Assert that at least one element matched and that none of them contains the unexpected text.
     *
     * Fails the current test through PHPUnit when any matched element contains
     * the text, or when no element matched the selector, so that a mistyped
     * selector doesn't pass unnoticed.
     */
    public function assert(): void
    {
        $containing = array_filter(
            array_map($this->getElementText(...), $this->nodes),
            fn (string $text): bool => str_contains($text, $this->unexpected)
        );

        Assert::assertTrue(
            $this->nodes !== [] && $containing === [],
            $this->message ?: sprintf(
                'Failed asserting that no element matching "%s" contains "%s"; %s.',
                $this->selector,
                $this->unexpected,
                $this->nodes === [] ? 'no element matched' : 'found "' . implode('", "', $containing) . '"'
            )
        );
    }
}
