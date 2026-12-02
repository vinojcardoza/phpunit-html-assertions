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
 * Asserts that at least one element matching a selector contains the given text.
 *
 * The selector is a CSS selector, or an XPath expression prefixed with
 * "xpath:". The HTML is queried when the assertion is created; assert()
 * then checks the result. The comparison is case-sensitive and uses each
 * element's text, including its descendants', with whitespace normalised.
 *
 * @package HtmlAssertions\Assertions
 */
final class AssertElementContains extends AssertionsAbstract
{
    /**
     * The elements matching the selector, in document order.
     *
     * @var list<Element>
     */
    private array $nodes;

    /**
     * Check the expected text, then parse the HTML and find the elements matching the selector.
     *
     * @param string $html     The HTML to search.
     * @param string $selector A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param string $expected The text a matching element must contain, with words separated by single spaces.
     * @param string $message  A custom failure message. When empty, a default message naming the
     *                         selector, the expected text and the text found is used.
     *
     * @throws InvalidArgumentException If the expected text is empty.
     * @throws InvalidHtmlException     If the HTML cannot be parsed.
     * @throws InvalidSelectorException If the selector is invalid or matches something other than elements.
     */
    public function __construct(
        private string $html,
        private string $selector,
        private string $expected,
        private string $message = ""
    ) {
        if ($this->expected === '') {
            throw new InvalidArgumentException(sprintf(
                'The expected text for "%s" must not be empty.',
                $this->selector
            ));
        }

        $this->nodes = $this->getDomNodes($this->html, $this->selector);
    }

    /**
     * Assert that at least one matched element contains the expected text.
     *
     * Fails the current test through PHPUnit when no element matched the
     * selector, or when none of the matched elements contains the text.
     */
    public function assert(): void
    {
        $texts = array_map($this->getElementText(...), $this->nodes);

        Assert::assertTrue(
            array_any($texts, fn (string $text): bool => str_contains($text, $this->expected)),
            $this->message ?: sprintf(
                'Failed asserting that an element matching "%s" contains "%s"; %s.',
                $this->selector,
                $this->expected,
                $texts === [] ? 'no element matched' : 'found "' . implode('", "', $texts) . '"'
            )
        );
    }
}
