<?php

declare(strict_types=1);

namespace HtmlAssertions\Tests\Assertions;

use HtmlAssertions\Assertions\AssertAttributeExists;
use HtmlAssertions\Exceptions\InvalidSelectorException;
use InvalidArgumentException;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests for AssertAttributeExists: passing when any element matched by a CSS
 * or XPath selector has the attribute, failing (with default or custom
 * messages) when none does or nothing matches, and rejecting empty attribute
 * names and invalid selectors.
 *
 * @package HtmlAssertions\Tests\Assertions
 */
#[CoversClass(AssertAttributeExists::class)]
final class AssertAttributeExistsTest extends TestCase
{
    /**
     * Sample markup shared by the tests: a form with two inputs, an image and an icon.
     */
    private string $html = <<<'HTML'
        <form action="/search">
            <input name="q">
            <input name="page" DISABLED>
            <img src="/logo.png" alt="">
            <svg viewBox="0 0 1 1"></svg>
        </form>
        HTML;

    /**
     * Selectors with an attribute that an element they match has.
     *
     * @return array<string, array{string, string}>
     */
    public static function existingAttributes(): array
    {
        return [
            'with a value' => ['form', 'action'],
            'empty value' => ['img', 'alt'],
            'no value, later match' => ['input', 'disabled'],
            'different case' => ['form', 'ACTION'],
            'mixed-case svg attribute' => ['svg', 'viewbox'],
            'xpath' => ['xpath://img', 'src'],
        ];
    }

    /**
     * The assertion passes when at least one matching element has the attribute.
     *
     * @param string $selector  A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param string $attribute An attribute that a matching element has.
     */
    #[DataProvider('existingAttributes')]
    public function testPassesWhenAttributeExists(string $selector, string $attribute): void
    {
        (new AssertAttributeExists($this->html, $selector, $attribute))->assert();
    }

    /**
     * Selectors with an attribute no matching element has, and the detail ending the default message.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function missingAttributes(): array
    {
        return [
            'one element' => ['form', 'method', 'found 1 without it'],
            'several elements' => ['input', 'required', 'found 2 without it'],
            'partial name' => ['form', 'act', 'found 1 without it'],
            'only on a descendant' => ['form', 'src', 'found 1 without it'],
            'no element' => ['table', 'class', 'no element matched'],
        ];
    }

    /**
     * The assertion fails with the default message, naming the selector, the
     * attribute and what was found. PHPUnit appends its own assertTrue() detail.
     *
     * @param string $selector  The selector.
     * @param string $attribute An attribute that no matching element has.
     * @param string $detail    The end of the default message.
     */
    #[DataProvider('missingAttributes')]
    public function testFailsWhenAttributeIsMissing(string $selector, string $attribute, string $detail): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(sprintf(
            "Failed asserting that an element matching \"%s\" has the attribute \"%s\"; %s.\n"
            . 'Failed asserting that false is true.',
            $selector,
            $attribute,
            $detail
        ));

        (new AssertAttributeExists($this->html, $selector, $attribute))->assert();
    }

    /**
     * A custom message replaces the default failure message. PHPUnit still
     * appends its own assertTrue() detail.
     */
    public function testFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The form should have a method.\n"
            . 'Failed asserting that false is true.'
        );

        (new AssertAttributeExists($this->html, 'form', 'method', 'The form should have a method.'))->assert();
    }

    /**
     * Attribute names that count as empty.
     *
     * @return array<string, array{string}>
     */
    public static function emptyAttributes(): array
    {
        return [
            'empty' => [''],
            'whitespace' => ['  '],
        ];
    }

    /**
     * An empty attribute name throws InvalidArgumentException when the assertion is created.
     *
     * @param string $attribute The empty attribute name.
     */
    #[DataProvider('emptyAttributes')]
    public function testThrowsOnEmptyAttribute(string $attribute): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The attribute name for "form" must not be empty.');

        new AssertAttributeExists($this->html, 'form', $attribute);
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
            'xpath scalar' => ['xpath:count(//img)', 'The selector "xpath:count(//img)" must find HTML elements'],
            'xpath attribute' => ['xpath://img/@src', 'The selector "xpath://img/@src" must find only HTML elements'],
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

        new AssertAttributeExists($this->html, $selector, 'src');
    }
}
