<?php

declare(strict_types=1);

namespace HtmlAssertions\Tests\Assertions;

use HtmlAssertions\Assertions\AssertElementNotContains;
use HtmlAssertions\Exceptions\InvalidSelectorException;
use InvalidArgumentException;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests for AssertElementNotContains: passing when no element matched by a
 * CSS or XPath selector contains the text, failing (with default or custom
 * messages) when any does or nothing matches, and rejecting empty unexpected
 * text and invalid selectors.
 *
 * @package HtmlAssertions\Tests\Assertions
 */
#[CoversClass(AssertElementNotContains::class)]
final class AssertElementNotContainsTest extends TestCase
{
    /**
     * Sample markup shared by the tests: a card with a heading, two paragraphs and an empty element.
     */
    private string $html = <<<'HTML'
        <div class="card">
            <h2 id="title">Hello</h2>
            <p>Fish &amp; chips
                for <strong>two</strong></p>
            <p>Crème brûlée for one</p>
            <span class="empty"></span>
        </div>
        HTML;

    /**
     * Selectors with text that no element they match contains.
     *
     * @return array<string, array{string, string}>
     */
    public static function missingTexts(): array
    {
        return [
            'different text' => ['#title', 'Goodbye'],
            'different case' => ['#title', 'hello'],
            'several elements' => ['p', 'Hello'],
            'text split across elements' => ['p', 'two Crème'],
            'empty element' => ['.empty', 'Hello'],
            'xpath' => ['xpath://h2', 'Goodbye'],
        ];
    }

    /**
     * The assertion passes when elements match and none of them contains the text.
     *
     * @param string $selector   A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param string $unexpected Text that no matching element contains.
     */
    #[DataProvider('missingTexts')]
    public function testPassesWhenTextIsMissing(string $selector, string $unexpected): void
    {
        (new AssertElementNotContains($this->html, $selector, $unexpected))->assert();
    }

    /**
     * Selectors that fail for the given text, and the detail ending the default message.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function containedTexts(): array
    {
        return [
            'full text' => ['#title', 'Hello', 'found "Hello"'],
            'partial text' => ['#title', 'ell', 'found "Hello"'],
            'only a later match' => ['p', 'brûlée', 'found "Crème brûlée for one"'],
            'every match' => ['p', 'for', 'found "Fish & chips for two", "Crème brûlée for one"'],
            'entity, descendants and whitespace' => ['p', '& chips for two', 'found "Fish & chips for two"'],
            'no element' => ['table', 'Hello', 'no element matched'],
        ];
    }

    /**
     * The assertion fails with the default message, naming the selector, the unexpected
     * text and only the texts containing it. PHPUnit appends its own assertTrue() detail.
     *
     * @param string $selector   The selector.
     * @param string $unexpected The unexpected text.
     * @param string $detail     The end of the default message.
     */
    #[DataProvider('containedTexts')]
    public function testFailsWhenTextIsFoundOrNothingMatches(
        string $selector,
        string $unexpected,
        string $detail
    ): void {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(sprintf(
            "Failed asserting that no element matching \"%s\" contains \"%s\"; %s.\n"
            . 'Failed asserting that false is true.',
            $selector,
            $unexpected,
            $detail
        ));

        (new AssertElementNotContains($this->html, $selector, $unexpected))->assert();
    }

    /**
     * A custom message replaces the default failure message. PHPUnit still
     * appends its own assertTrue() detail.
     */
    public function testFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The title should not greet.\n"
            . 'Failed asserting that false is true.'
        );

        (new AssertElementNotContains($this->html, '#title', 'Hello', 'The title should not greet.'))->assert();
    }

    /**
     * Empty unexpected text throws InvalidArgumentException when the assertion is created.
     */
    public function testThrowsOnEmptyText(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The unexpected text for "h2" must not be empty.');

        new AssertElementNotContains($this->html, 'h2', '');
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
            'xpath scalar' => ['xpath:count(//p)', 'The selector "xpath:count(//p)" must find HTML elements'],
            'xpath attribute' => ['xpath://h2/@id', 'The selector "xpath://h2/@id" must find only HTML elements'],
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

        new AssertElementNotContains($this->html, $selector, 'Hello');
    }
}
