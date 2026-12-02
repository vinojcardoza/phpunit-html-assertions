<?php

declare(strict_types=1);

namespace HtmlAssertions\Tests\Assertions;

use HtmlAssertions\Assertions\AssertElementCount;
use HtmlAssertions\Exceptions\InvalidSelectorException;
use InvalidArgumentException;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests for AssertElementCount: passing when a CSS or XPath selector matches
 * exactly the expected number of elements (including zero), failing (with
 * default or custom messages, reporting both counts) when it doesn't, and
 * rejecting negative counts and invalid selectors.
 *
 * @package HtmlAssertions\Tests\Assertions
 */
#[CoversClass(AssertElementCount::class)]
final class AssertElementCountTest extends TestCase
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
     * Selectors with the exact number of elements each matches in the sample markup.
     *
     * @return array<string, array{string, int}>
     */
    public static function exactCounts(): array
    {
        return [
            'none' => ['table', 0],
            'one' => ['.active', 1],
            'several' => ['li.item', 3],
            'descendant' => ['.menu a', 3],
            'xpath' => ['xpath://a[@href != "/"]', 2],
        ];
    }

    /**
     * The assertion passes when the selector matches exactly the expected number of elements.
     *
     * @param string $selector A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param int    $expected The number of elements it matches.
     */
    #[DataProvider('exactCounts')]
    public function testPassesWhenCountMatches(string $selector, int $expected): void
    {
        (new AssertElementCount($this->html, $selector, $expected))->assert();
    }

    /**
     * Selectors with a wrong expected count and the number they actually match.
     *
     * @return array<string, array{string, int, int}>
     */
    public static function wrongCounts(): array
    {
        return [
            'fewer than expected' => ['li', 4, 3],
            'more than expected' => ['li', 2, 3],
            'expected none' => ['.active', 0, 1],
            'found none' => ['table', 1, 0],
        ];
    }

    /**
     * The assertion fails with the default message, naming the selector and
     * both counts. PHPUnit appends its own assertSame() detail.
     *
     * @param string $selector The selector.
     * @param int    $expected The wrong expected count.
     * @param int    $actual   The number of elements it actually matches.
     */
    #[DataProvider('wrongCounts')]
    public function testFailsWhenCountDiffers(string $selector, int $expected, int $actual): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(sprintf(
            "Failed asserting that HTML contains %d element(s) matching \"%s\"; found %d.\n"
            . 'Failed asserting that %d is identical to %d.',
            $expected,
            $selector,
            $actual,
            $actual,
            $expected
        ));

        (new AssertElementCount($this->html, $selector, $expected))->assert();
    }

    /**
     * A custom message replaces the default failure message. PHPUnit still
     * appends its own assertSame() detail.
     */
    public function testFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The menu should have four items.\n"
            . 'Failed asserting that 3 is identical to 4.'
        );

        (new AssertElementCount($this->html, 'li', 4, 'The menu should have four items.'))->assert();
    }

    /**
     * A negative expected count throws InvalidArgumentException when the assertion is created.
     */
    public function testThrowsOnNegativeCount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The expected element count for "li" must be zero or more; got -1.');

        new AssertElementCount($this->html, 'li', -1);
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

        new AssertElementCount($this->html, $selector, 1);
    }
}
