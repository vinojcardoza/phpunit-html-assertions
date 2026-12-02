<?php

declare(strict_types=1);

namespace HtmlAssertions\Interfaces;

/**
 * Contract for a single HTML assertion.
 *
 * Each implementation checks one condition against a piece of HTML, such
 * as whether an element matching a selector exists. The HTML and any
 * expectations are supplied when the assertion is created; calling
 * assert() runs the check.
 *
 * @package HtmlAssertions\Interfaces
 */
interface AssertionsInterface
{
    /**
     * Run the assertion against the HTML it was created with.
     *
     * Passes silently when the condition holds, and fails the current test
     * through PHPUnit when it does not.
     */
    public function assert(): void;
}
