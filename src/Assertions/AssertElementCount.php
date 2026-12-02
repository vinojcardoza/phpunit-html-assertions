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
 * Asserts that an HTML string contains exactly a given number of elements matching a selector.
 *
 * The selector is a CSS selector, or an XPath expression prefixed with
 * "xpath:". The HTML is queried when the assertion is created; assert()
 * then checks the result.
 *
 * @package HtmlAssertions\Assertions
 */
final class AssertElementCount extends AssertionsAbstract
{
    /**
     * The elements matching the selector, in document order.
     *
     * @var list<Element>
     */
    private array $nodes;

    /**
     * Check the expected count, then parse the HTML and find the elements matching the selector.
     *
     * @param string $html     The HTML to search.
     * @param string $selector A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param int    $expected The exact number of elements the selector must match. Zero is allowed.
     * @param string $message  A custom failure message. When empty, a default message naming the
     *                         selector and both counts is used.
     *
     * @throws InvalidArgumentException If the expected count is negative.
     * @throws InvalidHtmlException     If the HTML cannot be parsed.
     * @throws InvalidSelectorException If the selector is invalid or matches something other than elements.
     */
    public function __construct(
        private string $html,
        private string $selector,
        private int $expected,
        private string $message = ""
    ) {
        if ($this->expected < 0) {
            throw new InvalidArgumentException(sprintf(
                'The expected element count for "%s" must be zero or more; got %d.',
                $this->selector,
                $this->expected
            ));
        }

        $this->nodes = $this->getDomNodes($this->html, $this->selector);
    }

    /**
     * Assert that exactly the expected number of elements matched the selector.
     *
     * Fails the current test through PHPUnit when the number of matches is
     * different, reporting how many were found.
     */
    public function assert(): void
    {
        $count = count($this->nodes);

        Assert::assertSame(
            $this->expected,
            $count,
            $this->message ?: sprintf(
                'Failed asserting that HTML contains %d element(s) matching "%s"; found %d.',
                $this->expected,
                $this->selector,
                $count
            )
        );
    }
}
