<?php

declare(strict_types=1);

namespace HtmlAssertions\Tests\Assertions;

use HtmlAssertions\Assertions\AssertElementContentEquals;
use HtmlAssertions\Exceptions\InvalidSelectorException;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests for AssertElementContentEquals: passing when the text of any element
 * matched by a CSS or XPath selector equals the expected text, failing (with
 * default or custom messages) when none does or nothing matches, and
 * rejecting invalid selectors.
 *
 * @package HtmlAssertions\Tests\Assertions
 */
#[CoversClass(AssertElementContentEquals::class)]
final class AssertElementContentEqualsTest extends TestCase
{
    /**
     * Sample markup shared by the tests: a card with a heading, two paragraphs and an empty element.
     */
    private string $html = <<<'HTML'
        <div class="card">
            <h2 id="title">Hello</h2>
            <p>Fish &amp; chips
                for <strong>two</strong></p>
            <p>Crème brûlée</p>
            <span class="empty"> </span>
        </div>
        HTML;

    /**
     * Selectors with the exact text of an element they match.
     *
     * @return array<string, array{string, string}>
     */
    public static function equalTexts(): array
    {
        return [
            'single element' => ['#title', 'Hello'],
            'later match' => ['p', 'Crème brûlée'],
            'entity, descendants and whitespace' => ['p', 'Fish & chips for two'],
            'empty' => ['.empty', ''],
            'xpath' => ['xpath://h2', 'Hello'],
        ];
    }

    /**
     * The assertion passes when the text of at least one matching element equals the expected text.
     *
     * @param string $selector A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param string $expected The exact text of a matching element.
     */
    #[DataProvider('equalTexts')]
    public function testPassesWhenContentEquals(string $selector, string $expected): void
    {
        (new AssertElementContentEquals($this->html, $selector, $expected))->assert();
    }

    /**
     * Selectors with text no matching element equals, and the detail ending the default message.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function differentTexts(): array
    {
        return [
            'partial text' => ['#title', 'Hell', 'found "Hello"'],
            'longer text' => ['#title', 'Hello there', 'found "Hello"'],
            'different case' => ['#title', 'hello', 'found "Hello"'],
            'expected empty' => ['#title', '', 'found "Hello"'],
            'several elements' => ['p', 'Hello', 'found "Fish & chips for two", "Crème brûlée"'],
            'no element' => ['table', 'Hello', 'no element matched'],
            'no element, expected empty' => ['table', '', 'no element matched'],
        ];
    }

    /**
     * The assertion fails with the default message, naming the selector, the
     * expected text and what was found. PHPUnit appends its own assertTrue() detail.
     *
     * @param string $selector The selector.
     * @param string $expected Text that no matching element equals.
     * @param string $detail   The end of the default message.
     */
    #[DataProvider('differentTexts')]
    public function testFailsWhenContentDiffers(string $selector, string $expected, string $detail): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(sprintf(
            "Failed asserting that the content of an element matching \"%s\" equals \"%s\"; %s.\n"
            . 'Failed asserting that false is true.',
            $selector,
            $expected,
            $detail
        ));

        (new AssertElementContentEquals($this->html, $selector, $expected))->assert();
    }

    /**
     * A custom message replaces the default failure message. PHPUnit still
     * appends its own assertTrue() detail.
     */
    public function testFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The title should be goodbye.\n"
            . 'Failed asserting that false is true.'
        );

        (new AssertElementContentEquals($this->html, '#title', 'Goodbye', 'The title should be goodbye.'))->assert();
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

        new AssertElementContentEquals($this->html, $selector, 'Hello');
    }
}
