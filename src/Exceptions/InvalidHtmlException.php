<?php

declare(strict_types=1);

namespace HtmlAssertions\Exceptions;

use RuntimeException;

/**
 * Thrown when the HTML given to an assertion cannot be loaded into a DOM.
 *
 * This is rare, because malformed markup is repaired rather than rejected.
 * Selector problems throw InvalidSelectorException instead. This is a
 * problem with the input, not a failed assertion, so it extends RuntimeException rather than PHPUnit's
 * AssertionFailedError. PHPUnit reports it as a test error, not a
 * test failure.
 *
 * @package HtmlAssertions\Exceptions
 */
final class InvalidHtmlException extends RuntimeException
{
}
