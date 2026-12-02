<?php

declare(strict_types=1);

namespace HtmlAssertions\Tests\Assertions;

use HtmlAssertions\Assertions\AssertElementContains;
use HtmlAssertions\Exceptions\InvalidSelectorException;
use InvalidArgumentException;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests for AssertElementContains: passing when any element matched by a CSS
 * or XPath selector contains the text, failing (with default or custom
 * messages) when none does or nothing matches, and rejecting empty expected
 * text and invalid selectors.
 *
 * @package HtmlAssertions\Tests\Assertions
 */
#[CoversClass(AssertElementContains::class)]
final class AssertElementContainsTest extends TestCase
{
    /**
     * Sample markup shared by the tests: a card with a heading and two paragraphs.
     */
    private string $html = <<<'HTML'
        <div class="card">
            <h2 id="title">Hello</h2>
            <p>Fish &amp; chips
                for <strong>two</strong></p>
            <p>Crème brûlée</p>
        </div>
        HTML;

    /**
     * Selectors with text that an element they match contains.
     *
     * @return array<string, array{string, string}>
     */
    public static function containedTexts(): array
    {
        return [
            'full text' => ['#title', 'Hello'],
            'partial text' => ['#title', 'ell'],
            'later match' => ['p', 'brûlée'],
            'decoded entity' => ['p', 'Fish & chips'],
            'descendants and whitespace' => ['p', 'chips for two'],
            'xpath' => ['xpath://h2', 'Hello'],
        ];
    }

    /**
     * The assertion passes when at least one matching element contains the text.
     *
     * @param string $selector A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param string $expected Text that a matching element contains.
     */
    #[DataProvider('containedTexts')]
    public function testPassesWhenElementContainsText(string $selector, string $expected): void
    {
        (new AssertElementContains($this->html, $selector, $expected))->assert();
    }

    /**
     * Selectors with text no matching element contains, and the detail ending the default message.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function missingTexts(): array
    {
        return [
            'different text' => ['#title', 'Goodbye', 'found "Hello"'],
            'different case' => ['#title', 'hello', 'found "Hello"'],
            'several elements' => ['p', 'Hello', 'found "Fish & chips for two", "Crème brûlée"'],
            'text split across elements' => ['p', 'two Crème', 'found "Fish & chips for two", "Crème brûlée"'],
            'no element' => ['table', 'Hello', 'no element matched'],
        ];
    }

    /**
     * The assertion fails with the default message, naming the selector, the
     * expected text and what was found. PHPUnit appends its own assertTrue() detail.
     *
     * @param string $selector The selector.
     * @param string $expected Text that no matching element contains.
     * @param string $detail   The end of the default message.
     */
    #[DataProvider('missingTexts')]
    public function testFailsWhenTextIsMissing(string $selector, string $expected, string $detail): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(sprintf(
            "Failed asserting that an element matching \"%s\" contains \"%s\"; %s.\n"
            . 'Failed asserting that false is true.',
            $selector,
            $expected,
            $detail
        ));

        (new AssertElementContains($this->html, $selector, $expected))->assert();
    }

    /**
     * A custom message replaces the default failure message. PHPUnit still
     * appends its own assertTrue() detail.
     */
    public function testFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The title should say goodbye.\n"
            . 'Failed asserting that false is true.'
        );

        (new AssertElementContains($this->html, '#title', 'Goodbye', 'The title should say goodbye.'))->assert();
    }

    /**
     * Empty expected text throws InvalidArgumentException when the assertion is created.
     */
    public function testThrowsOnEmptyText(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The expected text for "h2" must not be empty.');

        new AssertElementContains($this->html, 'h2', '');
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

        new AssertElementContains($this->html, $selector, 'Hello');
    }
}
