<?php

declare(strict_types=1);

namespace HtmlAssertions\Tests\Assertions;

use HtmlAssertions\Assertions\AssertElementNotExists;
use HtmlAssertions\Exceptions\InvalidSelectorException;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests for AssertElementNotExists: passing on CSS and XPath selectors that
 * match nothing, failing (with default or custom messages, reporting the
 * number found) when something matches, and rejecting invalid selectors
 * with InvalidSelectorException.
 *
 * @package HtmlAssertions\Tests\Assertions
 */
#[CoversClass(AssertElementNotExists::class)]
final class AssertElementNotExistsTest extends TestCase
{
    /**
     * Sample markup shared by the tests: a card with a heading and a link.
     */
    private string $html = <<<'HTML'
        <div class="card">
            <h2 id="title">Hello</h2>
            <a href="/more" class="button">Read more</a>
        </div>
        HTML;

    /**
     * Selectors that match no element in the sample markup.
     *
     * @return array<string, array{string}>
     */
    public static function missingSelectors(): array
    {
        return [
            'tag' => ['table'],
            'class' => ['.alert'],
            'id' => ['#subtitle'],
            'attribute' => ['a[href="/less"]'],
            'descendant' => ['.card table'],
            'xpath' => ['xpath://a[@href="/less"]'],
        ];
    }

    /**
     * The assertion passes when the selector matches no element.
     *
     * @param string $selector A CSS selector, or an XPath expression prefixed with "xpath:".
     */
    #[DataProvider('missingSelectors')]
    public function testPassesWhenElementIsMissing(string $selector): void
    {
        (new AssertElementNotExists($this->html, $selector))->assert();
    }

    /**
     * Selectors that match elements in the sample markup, with how many each matches.
     *
     * @return array<string, array{string, int}>
     */
    public static function matchingSelectors(): array
    {
        return [
            'one element' => ['h2', 1],
            'several elements' => ['.card > *', 2],
            'xpath' => ['xpath://a[@href="/more"]', 1],
        ];
    }

    /**
     * The assertion fails with the default message, naming the selector and
     * the number of elements found. PHPUnit appends its own assertSame() detail.
     *
     * @param string $selector A selector that matches elements.
     * @param int    $count    How many elements it matches.
     */
    #[DataProvider('matchingSelectors')]
    public function testFailsWhenElementExists(string $selector, int $count): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            sprintf(
                "Failed asserting that HTML does not contain an element matching \"%s\"; found %d.\n"
                . 'Failed asserting that %d is identical to 0.',
                $selector,
                $count,
                $count
            )
        );

        (new AssertElementNotExists($this->html, $selector))->assert();
    }

    /**
     * A custom message replaces the default failure message. PHPUnit still
     * appends its own assertSame() detail.
     */
    public function testFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The card should not have a heading.\n"
            . 'Failed asserting that 1 is identical to 0.'
        );

        (new AssertElementNotExists($this->html, 'h2', 'The card should not have a heading.'))->assert();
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

        new AssertElementNotExists($this->html, $selector);
    }
}
