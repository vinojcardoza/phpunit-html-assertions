<?php

declare(strict_types=1);

namespace HtmlAssertions\Tests\Assertions;

use HtmlAssertions\Assertions\AssertElementCountGreaterThan;
use HtmlAssertions\Exceptions\InvalidSelectorException;
use InvalidArgumentException;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests for AssertElementCountGreaterThan: passing when a CSS or XPath selector
 * matches more than a given number of elements, failing (with default or
 * custom messages, reporting the limit and the number found) when it doesn't,
 * and rejecting negative limits and invalid selectors.
 *
 * @package HtmlAssertions\Tests\Assertions
 */
#[CoversClass(AssertElementCountGreaterThan::class)]
final class AssertElementCountGreaterThanTest extends TestCase
{
    /**
     * Sample markup shared by the tests: a list of three items, one of them active.
     */
    private string $html = <<<'HTML'
        <ul class="menu">
            <li class="item active"><a href="/">Home</a></li>
            <li class="item"><a href="/about">About</a></li>
            <li class="item"><a href="/contact">Contact</a></li>
        </ul>
        HTML;

    /**
     * Selectors with a limit that the number of elements each matches is greater than.
     *
     * @return array<string, array{string, int}>
     */
    public static function passingLimits(): array
    {
        return [
            'one over zero' => ['.active', 0],
            'several over zero' => ['li.item', 0],
            'just over the limit' => ['li.item', 2],
            'descendant' => ['.menu a', 1],
            'xpath' => ['xpath://a[@href != "/"]', 1],
        ];
    }

    /**
     * The assertion passes when the selector matches more than the given number of elements.
     *
     * @param string $selector A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param int    $limit    The limit.
     */
    #[DataProvider('passingLimits')]
    public function testPassesWhenCountIsGreaterThanLimit(string $selector, int $limit): void
    {
        (new AssertElementCountGreaterThan($this->html, $selector, $limit))->assert();
    }

    /**
     * Selectors with a limit that isn't met and the number they actually match.
     *
     * @return array<string, array{string, int, int}>
     */
    public static function failingLimits(): array
    {
        return [
            'equal to the limit' => ['li', 3, 3],
            'below the limit' => ['li', 4, 3],
            'found none' => ['table', 0, 0],
        ];
    }

    /**
     * The assertion fails with the default message, naming the selector, the
     * limit and the number found. PHPUnit appends its own assertGreaterThan() detail.
     *
     * @param string $selector The selector.
     * @param int    $limit    The limit.
     * @param int    $actual   The number of elements it actually matches.
     */
    #[DataProvider('failingLimits')]
    public function testFailsWhenCountIsNotGreaterThanLimit(string $selector, int $limit, int $actual): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(sprintf(
            "Failed asserting that HTML contains more than %d element(s) matching \"%s\"; found %d.\n"
            . 'Failed asserting that %d is greater than %d.',
            $limit,
            $selector,
            $actual,
            $actual,
            $limit
        ));

        (new AssertElementCountGreaterThan($this->html, $selector, $limit))->assert();
    }

    /**
     * A custom message replaces the default failure message. PHPUnit still
     * appends its own assertGreaterThan() detail.
     */
    public function testFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The menu should have more than three items.\n"
            . 'Failed asserting that 3 is greater than 3.'
        );

        (new AssertElementCountGreaterThan(
            $this->html,
            'li',
            3,
            'The menu should have more than three items.'
        ))->assert();
    }

    /**
     * A negative limit throws InvalidArgumentException when the assertion is created.
     */
    public function testThrowsOnInvalidLimit(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The element count limit for "li" must be zero or more; got -1.');

        new AssertElementCountGreaterThan($this->html, 'li', -1);
    }

    /**
     * Selectors that can't be used, with the start of the exception message each one produces.
     *
     * @return array<string, array{string, string}>
     */
    public static function invalidSelectors(): array
    {
        return [
            'invalid css' => ['div[', 'The selector "div[" is not written correctly'],
            'empty xpath' => ['xpath:  ', 'The selector "xpath:  " is empty.'],
            'invalid xpath' => ['xpath://a[', 'The selector "xpath://a[" is not written correctly'],
            'xpath scalar' => ['xpath:count(//a)', 'The selector "xpath:count(//a)" must find HTML elements'],
            'xpath attribute' => ['xpath://a/@href', 'The selector "xpath://a/@href" must find only HTML elements'],
        ];
    }

    /**
     * A selector that can't be used throws InvalidSelectorException when the assertion is created.
     *
     * @param string $selector        The unusable selector.
     * @param string $expectedMessage The start of the expected exception message.
     */
    #[DataProvider('invalidSelectors')]
    public function testThrowsOnInvalidSelector(string $selector, string $expectedMessage): void
    {
        $this->expectException(InvalidSelectorException::class);
        $this->expectExceptionMessage($expectedMessage);

        new AssertElementCountGreaterThan($this->html, $selector, 1);
    }
}
