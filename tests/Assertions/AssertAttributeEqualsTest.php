<?php

declare(strict_types=1);

namespace HtmlAssertions\Tests\Assertions;

use HtmlAssertions\Assertions\AssertAttributeEquals;
use HtmlAssertions\Exceptions\InvalidSelectorException;
use InvalidArgumentException;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests for AssertAttributeEquals: passing when any element matched by a CSS
 * or XPath selector has the attribute with the expected value, failing (with
 * default or custom messages) when none does or nothing matches, and
 * rejecting empty attribute names and invalid selectors.
 *
 * @package HtmlAssertions\Tests\Assertions
 */
#[CoversClass(AssertAttributeEquals::class)]
final class AssertAttributeEqualsTest extends TestCase
{
    /**
     * Sample markup shared by the tests: a form with three inputs, an image and an icon.
     */
    private string $html = <<<'HTML'
        <form action="/search?a=1&amp;b=2" class="wide  form">
            <input name="q">
            <input name="page" value="1" disabled>
            <input name="sort" value="Crème">
            <img src="/logo.png" alt="">
            <svg viewBox="0 0 1 1"></svg>
        </form>
        HTML;

    /**
     * Selectors with an attribute and the value it has on an element they match.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function equalValues(): array
    {
        return [
            'single element' => ['img', 'src', '/logo.png'],
            'later match' => ['input', 'value', 'Crème'],
            'decoded entity' => ['form', 'action', '/search?a=1&b=2'],
            'whitespace kept' => ['form', 'class', 'wide  form'],
            'empty value' => ['img', 'alt', ''],
            'no value' => ['input', 'disabled', ''],
            'different name case' => ['img', 'SRC', '/logo.png'],
            'mixed-case svg attribute' => ['svg', 'viewbox', '0 0 1 1'],
            'xpath' => ['xpath://img', 'src', '/logo.png'],
        ];
    }

    /**
     * The assertion passes when at least one matching element has the attribute with the expected value.
     *
     * @param string $selector  A CSS selector, or an XPath expression prefixed with "xpath:".
     * @param string $attribute An attribute that a matching element has.
     * @param string $expected  The attribute's value.
     */
    #[DataProvider('equalValues')]
    public function testPassesWhenValueEquals(string $selector, string $attribute, string $expected): void
    {
        (new AssertAttributeEquals($this->html, $selector, $attribute, $expected))->assert();
    }

    /**
     * Selectors with an attribute value no matching element has, and the detail ending the default message.
     *
     * @return array<string, array{string, string, string, string}>
     */
    public static function differentValues(): array
    {
        return [
            'partial value' => ['img', 'src', '/logo', 'found "/logo.png"'],
            'different value case' => ['img', 'src', '/LOGO.png', 'found "/logo.png"'],
            'collapsed whitespace' => ['form', 'class', 'wide form', 'found "wide  form"'],
            'expected empty' => ['img', 'src', '', 'found "/logo.png"'],
            'several elements, one without it' => ['input', 'value', '2', 'found "1", "Crème"'],
            'missing attribute' => ['input', 'required', 'required', 'found 3 without it'],
            'missing attribute, expected empty' => ['form', 'method', '', 'found 1 without it'],
            'no element' => ['table', 'class', 'wide', 'no element matched'],
        ];
    }

    /**
     * The assertion fails with the default message, naming the selector, the attribute,
     * the expected value and what was found. PHPUnit appends its own assertTrue() detail.
     *
     * @param string $selector  The selector.
     * @param string $attribute The attribute.
     * @param string $expected  A value that the attribute has on no matching element.
     * @param string $detail    The end of the default message.
     */
    #[DataProvider('differentValues')]
    public function testFailsWhenValueDiffers(
        string $selector,
        string $attribute,
        string $expected,
        string $detail
    ): void {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(sprintf(
            "Failed asserting that an element matching \"%s\" has the attribute \"%s\" equal to \"%s\"; %s.\n"
            . 'Failed asserting that false is true.',
            $selector,
            $attribute,
            $expected,
            $detail
        ));

        (new AssertAttributeEquals($this->html, $selector, $attribute, $expected))->assert();
    }

    /**
     * A custom message replaces the default failure message. PHPUnit still
     * appends its own assertTrue() detail.
     */
    public function testFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The logo should be an SVG.\n"
            . 'Failed asserting that false is true.'
        );

        (new AssertAttributeEquals($this->html, 'img', 'src', '/logo.svg', 'The logo should be an SVG.'))->assert();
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

        new AssertAttributeEquals($this->html, 'form', $attribute, '/search');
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

        new AssertAttributeEquals($this->html, $selector, 'src', '/logo.png');
    }
}
