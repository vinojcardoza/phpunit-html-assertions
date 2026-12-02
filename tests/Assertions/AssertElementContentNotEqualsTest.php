<?php

declare(strict_types=1);

namespace HtmlAssertions\Tests\Assertions;

use HtmlAssertions\Assertions\AssertElementContentNotEquals;
use HtmlAssertions\Exceptions\InvalidSelectorException;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests for AssertElementContentNotEquals: passing when the text of no
 * element matched by a CSS or XPath selector equals the unexpected text,
 * failing (with default or custom messages) when any does or nothing
 * matches, and rejecting invalid selectors.
 *
 * @package HtmlAssertions\Tests\Assertions
 */
#[CoversClass(AssertElementContentNotEquals::class)]
final class AssertElementContentNotEqualsTest extends TestCase
{
    /**
     * Sample markup shared by the tests: a card with a heading, three paragraphs and an empty element.
     */
    private string $html = <<<'HTML'
        <div class="card">
            <h2 id="title">Hello</h2>
            <p>Fish &amp; chips
                for <strong>two</strong></p>
            <p>Crème brûlée</p>
            <p> Crème <em>brûlée</em> </p>
            <span class="empty"> </span>
        </div>
        HTML;

    /**
     * Selectors with text that no element they match equals.
     *
     * @return array<string, array{string, string}>
     */
    public static function differentTexts(): array
    {
        return [
            'different text' => ['#title', 'Goodbye'],
            'partial text' => ['#title', 'Hell'],
            'longer text' => ['#title', 'Hello there'],
            'different case' => ['#title', 'hello'],
            'not empty' => ['#title', ''],
            'empty element' => ['.empty', 'Hello'],
            'several elements' => ['p', 'Hello'],
            'xpath' => ['xpath://h2', 'Goodbye'],
        ];
    }

    /**
     * The assertion passes when elements match and the text of none of them equals the unexpected text.
     *
     * @param string $selector   A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param string $unexpected Text that no matching element equals.
     */
    #[DataProvider('differentTexts')]
    public function testPassesWhenContentDiffers(string $selector, string $unexpected): void
    {
        (new AssertElementContentNotEquals($this->html, $selector, $unexpected))->assert();
    }

    /**
     * Selectors that fail for the given text, and the detail ending the default message.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function equalTexts(): array
    {
        return [
            'single element' => ['#title', 'Hello', 'found 1'],
            'only later matches' => ['p', 'Crème brûlée', 'found 2'],
            'entity, descendants and whitespace' => ['p', 'Fish & chips for two', 'found 1'],
            'empty' => ['.empty', '', 'found 1'],
            'no element' => ['table', 'Hello', 'no element matched'],
            'no element, unexpected empty' => ['table', '', 'no element matched'],
        ];
    }

    /**
     * The assertion fails with the default message, naming the selector, the unexpected
     * text and how many elements have it. PHPUnit appends its own assertTrue() detail.
     *
     * @param string $selector   The selector.
     * @param string $unexpected The unexpected text.
     * @param string $detail     The end of the default message.
     */
    #[DataProvider('equalTexts')]
    public function testFailsWhenContentEqualsOrNothingMatches(
        string $selector,
        string $unexpected,
        string $detail
    ): void {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(sprintf(
            "Failed asserting that the content of no element matching \"%s\" equals \"%s\"; %s.\n"
            . 'Failed asserting that false is true.',
            $selector,
            $unexpected,
            $detail
        ));

        (new AssertElementContentNotEquals($this->html, $selector, $unexpected))->assert();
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

        (new AssertElementContentNotEquals($this->html, '#title', 'Hello', 'The title should not greet.'))->assert();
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

        new AssertElementContentNotEquals($this->html, $selector, 'Hello');
    }
}
