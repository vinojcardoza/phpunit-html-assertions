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
 * Asserts that at least one element matching a selector has the given attribute.
 *
 * The selector is a CSS selector, or an XPath expression prefixed with
 * "xpath:". The HTML is queried when the assertion is created; assert()
 * then checks the result. The attribute may have any value, including none,
 * and its name is compared case-insensitively, as in HTML.
 *
 * @package HtmlAssertions\Assertions
 */
final class AssertAttributeExists extends AssertionsAbstract
{
    /**
     * The elements matching the selector, in document order.
     *
     * @var list<Element>
     */
    private array $nodes;

    /**
     * Check the attribute name, then parse the HTML and find the elements matching the selector.
     *
     * @param string $html      The HTML to search.
     * @param string $selector  A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param string $attribute The name of the attribute a matching element must have.
     * @param string $message   A custom failure message. When empty, a default message naming the
     *                          selector, the attribute and the number of elements found is used.
     *
     * @throws InvalidArgumentException If the attribute name is empty.
     * @throws InvalidHtmlException     If the HTML cannot be parsed.
     * @throws InvalidSelectorException If the selector is invalid or matches something other than elements.
     */
    public function __construct(
        private string $html,
        private string $selector,
        private string $attribute,
        private string $message = ""
    ) {
        if (trim($this->attribute) === '') {
            throw new InvalidArgumentException(sprintf(
                'The attribute name for "%s" must not be empty.',
                $this->selector
            ));
        }

        $this->nodes = $this->getDomNodes($this->html, $this->selector);
    }

    /**
     * Assert that at least one matched element has the attribute.
     *
     * Fails the current test through PHPUnit when no element matched the
     * selector, or when none of the matched elements has the attribute.
     */
    public function assert(): void
    {
        Assert::assertTrue(
            array_any(
                $this->nodes,
                fn (Element $node): bool => $this->getAttributeValue($node, $this->attribute) !== null
            ),
            $this->message ?: sprintf(
                'Failed asserting that an element matching "%s" has the attribute "%s"; %s.',
                $this->selector,
                $this->attribute,
                $this->nodes === [] ? 'no element matched' : sprintf('found %d without it', count($this->nodes))
            )
        );
    }
}
