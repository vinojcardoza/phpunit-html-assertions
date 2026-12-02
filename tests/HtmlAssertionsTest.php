<?php

declare(strict_types=1);

namespace HtmlAssertions\Tests;

use HtmlAssertions\Assertions\AssertAttributeEquals;
use HtmlAssertions\Assertions\AssertAttributeExists;
use HtmlAssertions\Assertions\AssertElementContains;
use HtmlAssertions\Assertions\AssertElementContentEquals;
use HtmlAssertions\Assertions\AssertElementContentNotEquals;
use HtmlAssertions\Assertions\AssertElementCount;
use HtmlAssertions\Assertions\AssertElementCountGreaterThan;
use HtmlAssertions\Assertions\AssertElementCountLessThan;
use HtmlAssertions\Assertions\AssertElementExists;
use HtmlAssertions\Assertions\AssertElementNotContains;
use HtmlAssertions\Assertions\AssertElementNotExists;
use HtmlAssertions\Assertions\AssertValidHtml;
use HtmlAssertions\Exceptions\InvalidSelectorException;
use HtmlAssertions\HtmlAssertions;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * Tests for HtmlAssertions: each method passes and fails as its assertion
 * class does, passes a custom failure message through, and, if it takes a
 * selector, lets an invalid selector's InvalidSelectorException through. The
 * assertion classes' own tests cover their behaviour in detail.
 *
 * @package HtmlAssertions\Tests
 */
#[CoversClass(HtmlAssertions::class)]
#[UsesClass(AssertAttributeEquals::class)]
#[UsesClass(AssertAttributeExists::class)]
#[UsesClass(AssertElementContains::class)]
#[UsesClass(AssertElementContentEquals::class)]
#[UsesClass(AssertElementContentNotEquals::class)]
#[UsesClass(AssertElementCount::class)]
#[UsesClass(AssertElementCountGreaterThan::class)]
#[UsesClass(AssertElementCountLessThan::class)]
#[UsesClass(AssertElementExists::class)]
#[UsesClass(AssertElementNotContains::class)]
#[UsesClass(AssertElementNotExists::class)]
#[UsesClass(AssertValidHtml::class)]
final class HtmlAssertionsTest extends TestCase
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
     * assertElementExists() passes when the selector matches an element.
     */
    public function testExistsPassesWhenElementExists(): void
    {
        (new HtmlAssertions())->assertElementExists($this->html, '.card');
    }

    /**
     * assertElementExists() fails with the default message, naming the selector, when nothing matches.
     */
    public function testExistsFailsWhenElementIsMissing(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('Failed asserting that HTML contains an element matching "table".');

        (new HtmlAssertions())->assertElementExists($this->html, 'table');
    }

    /**
     * assertElementExists() uses a custom message in place of the default.
     */
    public function testExistsFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The card should have a table.\n"
            . 'Failed asserting that false is true.'
        );

        (new HtmlAssertions())->assertElementExists($this->html, 'table', 'The card should have a table.');
    }

    /**
     * assertElementExists() throws InvalidSelectorException on an invalid selector.
     */
    public function testExistsThrowsOnInvalidSelector(): void
    {
        $this->expectException(InvalidSelectorException::class);
        $this->expectExceptionMessage('The selector "div[" is not written correctly');

        (new HtmlAssertions())->assertElementExists($this->html, 'div[');
    }

    /**
     * assertElementNotExists() passes when the selector matches no element.
     */
    public function testNotExistsPassesWhenElementIsMissing(): void
    {
        (new HtmlAssertions())->assertElementNotExists($this->html, 'table');
    }

    /**
     * assertElementNotExists() fails with the default message, naming the selector
     * and the number found, when something matches.
     */
    public function testNotExistsFailsWhenElementExists(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            'Failed asserting that HTML does not contain an element matching "#title"; found 1.'
        );

        (new HtmlAssertions())->assertElementNotExists($this->html, '#title');
    }

    /**
     * assertElementNotExists() uses a custom message in place of the default.
     */
    public function testNotExistsFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The card should not have a title.\n"
            . 'Failed asserting that 1 is identical to 0.'
        );

        (new HtmlAssertions())->assertElementNotExists($this->html, '#title', 'The card should not have a title.');
    }

    /**
     * assertElementNotExists() throws InvalidSelectorException on an invalid selector.
     */
    public function testNotExistsThrowsOnInvalidSelector(): void
    {
        $this->expectException(InvalidSelectorException::class);
        $this->expectExceptionMessage('The selector "div[" is not written correctly');

        (new HtmlAssertions())->assertElementNotExists($this->html, 'div[');
    }

    /**
     * assertElementCount() passes when the selector matches exactly the expected number of elements.
     */
    public function testCountPassesWhenCountMatches(): void
    {
        (new HtmlAssertions())->assertElementCount($this->html, 'xpath://div/*', 2);
    }

    /**
     * assertElementCount() fails, naming the selector and both counts, when the count differs.
     */
    public function testCountFailsWhenCountDiffers(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            'Failed asserting that HTML contains 3 element(s) matching "xpath://div/*"; found 2.'
        );

        (new HtmlAssertions())->assertElementCount($this->html, 'xpath://div/*', 3);
    }

    /**
     * assertElementCount() uses a custom message in place of the default.
     */
    public function testCountFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The card should have three children.\n"
            . 'Failed asserting that 2 is identical to 3.'
        );

        (new HtmlAssertions())->assertElementCount(
            $this->html,
            'xpath://div/*',
            3,
            'The card should have three children.'
        );
    }

    /**
     * assertElementCount() throws InvalidSelectorException on an invalid selector.
     */
    public function testCountThrowsOnInvalidSelector(): void
    {
        $this->expectException(InvalidSelectorException::class);
        $this->expectExceptionMessage('The selector "div[" is not written correctly');

        (new HtmlAssertions())->assertElementCount($this->html, 'div[', 1);
    }

    /**
     * assertElementCountGreaterThan() passes when the selector matches more than the given number of elements.
     */
    public function testCountGreaterThanPassesWhenCountIsGreaterThanLimit(): void
    {
        (new HtmlAssertions())->assertElementCountGreaterThan($this->html, 'xpath://div/*', 1);
    }

    /**
     * assertElementCountGreaterThan() fails, naming the selector, the limit and the number found,
     * when the count equals the limit.
     */
    public function testCountGreaterThanFailsWhenCountEqualsLimit(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            'Failed asserting that HTML contains more than 2 element(s) matching "xpath://div/*"; found 2.'
        );

        (new HtmlAssertions())->assertElementCountGreaterThan($this->html, 'xpath://div/*', 2);
    }

    /**
     * assertElementCountGreaterThan() uses a custom message in place of the default.
     */
    public function testCountGreaterThanFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The card should have more than two children.\n"
            . 'Failed asserting that 2 is greater than 2.'
        );

        (new HtmlAssertions())->assertElementCountGreaterThan(
            $this->html,
            'xpath://div/*',
            2,
            'The card should have more than two children.'
        );
    }

    /**
     * assertElementCountGreaterThan() throws InvalidSelectorException on an invalid selector.
     */
    public function testCountGreaterThanThrowsOnInvalidSelector(): void
    {
        $this->expectException(InvalidSelectorException::class);
        $this->expectExceptionMessage('The selector "div[" is not written correctly');

        (new HtmlAssertions())->assertElementCountGreaterThan($this->html, 'div[', 1);
    }

    /**
     * assertElementCountLessThan() passes when the selector matches fewer than the given number of elements.
     */
    public function testCountLessThanPassesWhenCountIsLessThanLimit(): void
    {
        (new HtmlAssertions())->assertElementCountLessThan($this->html, 'xpath://div/*', 3);
    }

    /**
     * assertElementCountLessThan() fails, naming the selector, the limit and the number found,
     * when the count equals the limit.
     */
    public function testCountLessThanFailsWhenCountEqualsLimit(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            'Failed asserting that HTML contains fewer than 2 element(s) matching "xpath://div/*"; found 2.'
        );

        (new HtmlAssertions())->assertElementCountLessThan($this->html, 'xpath://div/*', 2);
    }

    /**
     * assertElementCountLessThan() uses a custom message in place of the default.
     */
    public function testCountLessThanFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The card should have fewer than two children.\n"
            . 'Failed asserting that 2 is less than 2.'
        );

        (new HtmlAssertions())->assertElementCountLessThan(
            $this->html,
            'xpath://div/*',
            2,
            'The card should have fewer than two children.'
        );
    }

    /**
     * assertElementCountLessThan() throws InvalidSelectorException on an invalid selector.
     */
    public function testCountLessThanThrowsOnInvalidSelector(): void
    {
        $this->expectException(InvalidSelectorException::class);
        $this->expectExceptionMessage('The selector "div[" is not written correctly');

        (new HtmlAssertions())->assertElementCountLessThan($this->html, 'div[', 1);
    }

    /**
     * assertElementContains() passes when a matching element contains the text.
     */
    public function testContainsPassesWhenElementContainsText(): void
    {
        (new HtmlAssertions())->assertElementContains($this->html, '.card', 'Read more');
    }

    /**
     * assertElementContains() fails, naming the selector, the expected text and the text found.
     */
    public function testContainsFailsWhenTextIsMissing(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            'Failed asserting that an element matching "#title" contains "Goodbye"; found "Hello".'
        );

        (new HtmlAssertions())->assertElementContains($this->html, '#title', 'Goodbye');
    }

    /**
     * assertElementContains() uses a custom message in place of the default.
     */
    public function testContainsFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The title should say goodbye.\n"
            . 'Failed asserting that false is true.'
        );

        (new HtmlAssertions())->assertElementContains(
            $this->html,
            '#title',
            'Goodbye',
            'The title should say goodbye.'
        );
    }

    /**
     * assertElementContains() throws InvalidSelectorException on an invalid selector.
     */
    public function testContainsThrowsOnInvalidSelector(): void
    {
        $this->expectException(InvalidSelectorException::class);
        $this->expectExceptionMessage('The selector "div[" is not written correctly');

        (new HtmlAssertions())->assertElementContains($this->html, 'div[', 'Hello');
    }

    /**
     * assertElementContentEquals() passes when the text of a matching element equals the expected text.
     */
    public function testContentEqualsPassesWhenContentEquals(): void
    {
        (new HtmlAssertions())->assertElementContentEquals($this->html, '.card', 'Hello Read more');
    }

    /**
     * assertElementContentEquals() fails, naming the selector and both texts, when the text only partly matches.
     */
    public function testContentEqualsFailsWhenContentDiffers(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            'Failed asserting that the content of an element matching "a" equals "Read"; found "Read more".'
        );

        (new HtmlAssertions())->assertElementContentEquals($this->html, 'a', 'Read');
    }

    /**
     * assertElementContentEquals() uses a custom message in place of the default.
     */
    public function testContentEqualsFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The title should be goodbye.\n"
            . 'Failed asserting that false is true.'
        );

        (new HtmlAssertions())->assertElementContentEquals(
            $this->html,
            '#title',
            'Goodbye',
            'The title should be goodbye.'
        );
    }

    /**
     * assertElementContentEquals() throws InvalidSelectorException on an invalid selector.
     */
    public function testContentEqualsThrowsOnInvalidSelector(): void
    {
        $this->expectException(InvalidSelectorException::class);
        $this->expectExceptionMessage('The selector "div[" is not written correctly');

        (new HtmlAssertions())->assertElementContentEquals($this->html, 'div[', 'Hello');
    }

    /**
     * assertAttributeExists() passes when a matching element has the attribute.
     */
    public function testAttributeExistsPassesWhenAttributeExists(): void
    {
        (new HtmlAssertions())->assertAttributeExists($this->html, 'a', 'href');
    }

    /**
     * assertAttributeExists() fails, naming the selector, the attribute and the number of elements found.
     */
    public function testAttributeExistsFailsWhenAttributeIsMissing(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            'Failed asserting that an element matching "a" has the attribute "target"; found 1 without it.'
        );

        (new HtmlAssertions())->assertAttributeExists($this->html, 'a', 'target');
    }

    /**
     * assertAttributeExists() uses a custom message in place of the default.
     */
    public function testAttributeExistsFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The link should have a target.\n"
            . 'Failed asserting that false is true.'
        );

        (new HtmlAssertions())->assertAttributeExists($this->html, 'a', 'target', 'The link should have a target.');
    }

    /**
     * assertAttributeExists() throws InvalidSelectorException on an invalid selector.
     */
    public function testAttributeExistsThrowsOnInvalidSelector(): void
    {
        $this->expectException(InvalidSelectorException::class);
        $this->expectExceptionMessage('The selector "div[" is not written correctly');

        (new HtmlAssertions())->assertAttributeExists($this->html, 'div[', 'href');
    }

    /**
     * assertAttributeEquals() passes when a matching element has the attribute with the expected value.
     */
    public function testAttributeEqualsPassesWhenValueEquals(): void
    {
        (new HtmlAssertions())->assertAttributeEquals($this->html, 'a', 'href', '/more');
    }

    /**
     * assertAttributeEquals() fails, naming the selector, the attribute and both values, when the value differs.
     */
    public function testAttributeEqualsFailsWhenValueDiffers(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            'Failed asserting that an element matching "a" has the attribute "href" equal to "/less"; found "/more".'
        );

        (new HtmlAssertions())->assertAttributeEquals($this->html, 'a', 'href', '/less');
    }

    /**
     * assertAttributeEquals() uses a custom message in place of the default.
     */
    public function testAttributeEqualsFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The link should show less.\n"
            . 'Failed asserting that false is true.'
        );

        (new HtmlAssertions())->assertAttributeEquals(
            $this->html,
            'a',
            'href',
            '/less',
            'The link should show less.'
        );
    }

    /**
     * assertAttributeEquals() throws InvalidSelectorException on an invalid selector.
     */
    public function testAttributeEqualsThrowsOnInvalidSelector(): void
    {
        $this->expectException(InvalidSelectorException::class);
        $this->expectExceptionMessage('The selector "div[" is not written correctly');

        (new HtmlAssertions())->assertAttributeEquals($this->html, 'div[', 'href', '/more');
    }

    /**
     * assertElementNotContains() passes when no matching element contains the text.
     */
    public function testNotContainsPassesWhenTextIsMissing(): void
    {
        (new HtmlAssertions())->assertElementNotContains($this->html, '.card', 'Goodbye');
    }

    /**
     * assertElementNotContains() fails, naming the selector, the unexpected text and the text containing it.
     */
    public function testNotContainsFailsWhenElementContainsText(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            'Failed asserting that no element matching "a" contains "more"; found "Read more".'
        );

        (new HtmlAssertions())->assertElementNotContains($this->html, 'a', 'more');
    }

    /**
     * assertElementNotContains() uses a custom message in place of the default.
     */
    public function testNotContainsFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The title should not greet.\n"
            . 'Failed asserting that false is true.'
        );

        (new HtmlAssertions())->assertElementNotContains(
            $this->html,
            '#title',
            'Hello',
            'The title should not greet.'
        );
    }

    /**
     * assertElementNotContains() throws InvalidSelectorException on an invalid selector.
     */
    public function testNotContainsThrowsOnInvalidSelector(): void
    {
        $this->expectException(InvalidSelectorException::class);
        $this->expectExceptionMessage('The selector "div[" is not written correctly');

        (new HtmlAssertions())->assertElementNotContains($this->html, 'div[', 'Hello');
    }

    /**
     * assertElementContentNotEquals() passes when the text of a matching element only partly matches.
     */
    public function testContentNotEqualsPassesWhenContentDiffers(): void
    {
        (new HtmlAssertions())->assertElementContentNotEquals($this->html, 'a', 'Read');
    }

    /**
     * assertElementContentNotEquals() fails, naming the selector, the unexpected text and the number found.
     */
    public function testContentNotEqualsFailsWhenContentEquals(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            'Failed asserting that the content of no element matching "a" equals "Read more"; found 1.'
        );

        (new HtmlAssertions())->assertElementContentNotEquals($this->html, 'a', 'Read more');
    }

    /**
     * assertElementContentNotEquals() uses a custom message in place of the default.
     */
    public function testContentNotEqualsFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The title should not greet.\n"
            . 'Failed asserting that false is true.'
        );

        (new HtmlAssertions())->assertElementContentNotEquals(
            $this->html,
            '#title',
            'Hello',
            'The title should not greet.'
        );
    }

    /**
     * assertElementContentNotEquals() throws InvalidSelectorException on an invalid selector.
     */
    public function testContentNotEqualsThrowsOnInvalidSelector(): void
    {
        $this->expectException(InvalidSelectorException::class);
        $this->expectExceptionMessage('The selector "div[" is not written correctly');

        (new HtmlAssertions())->assertElementContentNotEquals($this->html, 'div[', 'Hello');
    }

    /**
     * assertValidHtml() passes when the HTML has no parse errors.
     */
    public function testValidHtmlPassesOnValidHtml(): void
    {
        (new HtmlAssertions())->assertValidHtml($this->html);
    }

    /**
     * assertValidHtml() fails, listing the errors, when the HTML is malformed.
     */
    public function testValidHtmlFailsOnInvalidHtml(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "Failed asserting that HTML is valid; found 1 error(s):\n"
            . '- line 1, column 12: tree error unexpected-closed-token'
        );

        (new HtmlAssertions())->assertValidHtml('<p>Hi</p></span>');
    }

    /**
     * assertValidHtml() uses a custom message in place of the default.
     */
    public function testValidHtmlFailsWithCustomMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(
            "The card should be valid.\n"
            . 'Failed asserting that false is true.'
        );

        (new HtmlAssertions())->assertValidHtml('<p>Hi</p></span>', 'The card should be valid.');
    }
}
