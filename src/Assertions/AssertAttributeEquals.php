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
 * Asserts that at least one element matching a selector has the given attribute with the given value.
 *
 * The selector is a CSS selector, or an XPath expression prefixed with
 * "xpath:". The HTML is queried when the assertion is created; assert()
 * then checks the result. The attribute's name is compared
 * case-insensitively, as in HTML. Its value must be identical, including
 * case and whitespace, once entities are decoded.
 *
 * @package HtmlAssertions\Assertions
 */
final class AssertAttributeEquals extends AssertionsAbstract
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
     * @param string $expected  The exact value the attribute must have. An empty string matches an
     *                          attribute with an empty value or no value, but not a missing attribute.
     * @param string $message   A custom failure message. When empty, a default message naming the
     *                          selector, the attribute, the expected value and what was found is used.
     *
     * @throws InvalidArgumentException If the attribute name is empty.
     * @throws InvalidHtmlException     If the HTML cannot be parsed.
     * @throws InvalidSelectorException If the selector is invalid or matches something other than elements.
     */
    public function __construct(
        private string $html,
        private string $selector,
        private string $attribute,
        private string $expected,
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
     * Assert that at least one matched element has the attribute with the expected value.
     *
     * Fails the current test through PHPUnit when no element matched the
     * selector, when none of the matched elements has the attribute, or when
     * none of them has the expected value for it.
     */
    public function assert(): void
    {
        $values = [];
        foreach ($this->nodes as $node) {
            $value = $this->getAttributeValue($node, $this->attribute);
            if ($value !== null) {
                $values[] = $value;
            }
        }

        Assert::assertTrue(
            in_array($this->expected, $values, true),
            $this->message ?: sprintf(
                'Failed asserting that an element matching "%s" has the attribute "%s" equal to "%s"; %s.',
                $this->selector,
                $this->attribute,
                $this->expected,
                $this->describeFound($values)
            )
        );
    }

    /**
     * Describe what was found, for the default failure message.
     *
     * @param list<string> $values The attribute's value on each matched element that has it.
     */
    private function describeFound(array $values): string
    {
        if ($this->nodes === []) {
            return 'no element matched';
        }

        if ($values === []) {
            return sprintf('found %d without it', count($this->nodes));
        }

        return 'found "' . implode('", "', $values) . '"';
    }
}
