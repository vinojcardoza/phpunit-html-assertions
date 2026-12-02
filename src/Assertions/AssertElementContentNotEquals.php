<?php

declare(strict_types=1);

namespace HtmlAssertions\Assertions;

use Dom\Element;
use HtmlAssertions\Abstracts\AssertionsAbstract;
use HtmlAssertions\Exceptions\InvalidHtmlException;
use HtmlAssertions\Exceptions\InvalidSelectorException;
use PHPUnit\Framework\Assert;

/**
 * Asserts that elements matching a selector exist and that the text of none of them equals the given text.
 *
 * The selector is a CSS selector, or an XPath expression prefixed with
 * "xpath:". The HTML is queried when the assertion is created; assert()
 * then checks the result. The comparison is case-sensitive and uses each
 * element's whole text, including its descendants', with whitespace normalised.
 *
 * @package HtmlAssertions\Assertions
 */
final class AssertElementContentNotEquals extends AssertionsAbstract
{
    /**
     * The elements matching the selector, in document order.
     *
     * @var list<Element>
     */
    private array $nodes;

    /**
     * Parse the HTML and find the elements matching the selector.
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
    public function __construct(
        private string $html,
        private string $selector,
        private string $unexpected,
        private string $message = ""
    ) {
        $this->nodes = $this->getDomNodes($this->html, $this->selector);
    }

    /**
     * Assert that at least one element matched and that the text of none of them equals the unexpected text.
     *
     * Fails the current test through PHPUnit when any matched element has
     * exactly that text, or when no element matched the selector, so that a
     * mistyped selector doesn't pass unnoticed.
     */
    public function assert(): void
    {
        $equal = array_filter(
            $this->nodes,
            fn (Element $node): bool => $this->getElementText($node) === $this->unexpected
        );

        Assert::assertTrue(
            $this->nodes !== [] && $equal === [],
            $this->message ?: sprintf(
                'Failed asserting that the content of no element matching "%s" equals "%s"; %s.',
                $this->selector,
                $this->unexpected,
                $this->nodes === [] ? 'no element matched' : sprintf('found %d', count($equal))
            )
        );
    }
}
