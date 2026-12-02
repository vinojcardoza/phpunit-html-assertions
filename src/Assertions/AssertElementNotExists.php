<?php

declare(strict_types=1);

namespace HtmlAssertions\Assertions;

use Dom\Element;
use HtmlAssertions\Abstracts\AssertionsAbstract;
use HtmlAssertions\Exceptions\InvalidHtmlException;
use HtmlAssertions\Exceptions\InvalidSelectorException;
use PHPUnit\Framework\Assert;

/**
 * Asserts that an HTML string contains no element matching a selector.
 *
 * The selector is a CSS selector, or an XPath expression prefixed with
 * "xpath:". The HTML is queried when the assertion is created; assert()
 * then checks the result.
 *
 * @package HtmlAssertions\Assertions
 */
final class AssertElementNotExists extends AssertionsAbstract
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
     * @param string $html     The HTML to search.
     * @param string $selector A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param string $message  A custom failure message. When empty, a default message naming the selector is used.
     *
     * @throws InvalidHtmlException     If the HTML cannot be parsed.
     * @throws InvalidSelectorException If the selector is invalid or matches something other than elements.
     */
    public function __construct(private string $html, private string $selector, private string $message = "")
    {
        $this->nodes = $this->getDomNodes($this->html, $this->selector);
    }

    /**
     * Assert that no element matched the selector.
     *
     * Fails the current test through PHPUnit when one or more elements matched,
     * reporting how many were found.
     */
    public function assert(): void
    {
        $count = count($this->nodes);

        Assert::assertSame(
            0,
            $count,
            $this->message ?: sprintf(
                'Failed asserting that HTML does not contain an element matching "%s"; found %d.',
                $this->selector,
                $count
            )
        );
    }
}
