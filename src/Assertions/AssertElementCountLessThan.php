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
 * Asserts that an HTML string contains fewer than a given number of elements matching a selector.
 *
 * The selector is a CSS selector, or an XPath expression prefixed with
 * "xpath:". The HTML is queried when the assertion is created; assert()
 * then checks the result.
 *
 * @package HtmlAssertions\Assertions
 */
final class AssertElementCountLessThan extends AssertionsAbstract
{
    /**
     * The elements matching the selector, in document order.
     *
     * @var list<Element>
     */
    private array $nodes;

    /**
     * Check the limit, then parse the HTML and find the elements matching the selector.
     *
     * @param string $html     The HTML to search.
     * @param string $selector A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param int    $limit    The number of elements the selector must match fewer than. Must be at least one.
     * @param string $message  A custom failure message. When empty, a default message naming the
     *                         selector, the limit and the number found is used.
     *
     * @throws InvalidArgumentException If the limit is less than one, which no count could be below.
     * @throws InvalidHtmlException     If the HTML cannot be parsed.
     * @throws InvalidSelectorException If the selector is invalid or matches something other than elements.
     */
    public function __construct(
        private string $html,
        private string $selector,
        private int $limit,
        private string $message = ""
    ) {
        if ($this->limit < 1) {
            throw new InvalidArgumentException(sprintf(
                'The element count limit for "%s" must be one or more; got %d.',
                $this->selector,
                $this->limit
            ));
        }

        $this->nodes = $this->getDomNodes($this->html, $this->selector);
    }

    /**
     * Assert that fewer than the given number of elements matched the selector.
     *
     * Fails the current test through PHPUnit when the number of matches is
     * at or above the limit, reporting how many were found.
     */
    public function assert(): void
    {
        $count = count($this->nodes);

        Assert::assertLessThan(
            $this->limit,
            $count,
            $this->message ?: sprintf(
                'Failed asserting that HTML contains fewer than %d element(s) matching "%s"; found %d.',
                $this->limit,
                $this->selector,
                $count
            )
        );
    }
}
