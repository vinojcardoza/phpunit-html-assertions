<?php

declare(strict_types=1);

namespace HtmlAssertions\Tests\Assertions;

use HtmlAssertions\Assertions\AssertElementExists;
use HtmlAssertions\Exceptions\InvalidSelectorException;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests for AssertElementExists: passing on matching CSS and XPath selectors,
 * failing (with default or custom messages) when nothing matches, and
 * rejecting invalid selectors with InvalidSelectorException.
 *
 * @package HtmlAssertions\Tests\Assertions
 */
#[CoversClass(AssertElementExists::class)]
final class AssertElementExistsTest extends TestCase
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
     * Selectors that each match at least one element in the sample markup.
     *
     * @return array<string, array{string}>
     */
    public static function matchingSelectors(): array
    {
        return [
            'tag' => ['h2'],
            'class' => ['.card'],
            'id' => ['#title'],
            'attribute' => ['a[href="/more"]'],
            'descendant' => ['.card a.button'],
            'xpath' => ['xpath://a[@href="/more"]'],
        ];
    }

    /**
     * The assertion passes when the selector matches an element.
     *
     * @param string $selector A CSS selector, or an XPath expression prefixed with "xpath:".
     */
    #[DataProvider('matchingSelectors')]
    public function testPassesWhenElementExists(string $selector): void
    {
        (new AssertElementExists($this->html, $selector))->assert();
    }

    /**
     * The assertion fails with the default message, naming the selector,
     * when no element matches. PHPUnit appends its own assertTrue() detail.
     */
    public function testFailsWhenElementIsMissing(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "Failed asserting that HTML contains an element matching \"table\".\n"
            . 'Failed asserting that false is true.'
        );

        (new AssertElementExists($this->html, 'table'))->assert();
    }

    /**
     * A custom message replaces the default failure message. PHPUnit still
     * appends its own assertTrue() detail.
     */
    public function testFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The card should have a table.\n"
            . 'Failed asserting that false is true.'
        );

        (new AssertElementExists($this->html, 'table', 'The card should have a table.'))->assert();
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

        new AssertElementExists($this->html, $selector);
    }
}
