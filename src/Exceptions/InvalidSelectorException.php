<?php

declare(strict_types=1);

namespace HtmlAssertions\Exceptions;

use RuntimeException;

/**
 * Thrown when a selector can't be used.
 *
 * This happens when the selector is written wrongly, is empty, or picks
 * out something that isn't an HTML element, such as an attribute or a
 * number.
 *
 * It means the test itself has a mistake, not that the HTML is wrong, so
 * PHPUnit reports it as a test error rather than a failed assertion.
 *
 * @package HtmlAssertions\Exceptions
 */
final class InvalidSelectorException extends RuntimeException
{
}
