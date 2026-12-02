<?php

declare(strict_types=1);

namespace HtmlAssertions\Abstracts;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\NodeList;
use Dom\XPath;
use HtmlAssertions\Exceptions\InvalidHtmlException;
use HtmlAssertions\Exceptions\InvalidSelectorException;
use HtmlAssertions\Interfaces\AssertionsInterface;
use Symfony\Component\CssSelector\CssSelectorConverter;
use Throwable;

/**
 * Base class for assertion classes: shared HTML parsing and querying.
 *
 * Implements AssertionsInterface but leaves assert() to each subclass,
 * which uses the helpers here to find the elements it checks.
 *
 * Turns an HTML string, either a whole document or a snippet, into a DOM, using PHP's HTML5 parser, and finds
 * elements in it with a CSS selector, or with a raw XPath expression
 * prefixed with "xpath:" (the prefix is case-insensitive). HTML that
 * can't be loaded raises InvalidHtmlException; a selector that can't be
 * converted, can't be evaluated, or selects something other than elements
 * raises InvalidSelectorException.
 *
 * @package HtmlAssertions\Abstracts
 */
abstract class AssertionsAbstract implements AssertionsInterface
{
    private const XPATH_PREFIX = 'xpath:';

    /**
     * Marks the elements added around a snippet, so they can be found and removed after parsing.
     */
    private const CONTEXT_ATTRIBUTE = 'data-html-assertions-context';

    /**
     * The HTML string most recently parsed, so repeated queries on the same HTML reuse its DOM.
     */
    private ?string $parsedHtml = null;

    /**
     * The XPath object for the most recently parsed HTML.
     */
    private ?XPath $parsedXPath = null;

    /**
     * The CSS selector converter, created on first use so subclasses with their
     * own constructor don't need to call a parent constructor.
     */
    private ?CssSelectorConverter $converter = null;

    /**
     * Parse an HTML string and return an XPath object for querying it.
     *
     * The HTML is parsed the way a browser parses it (HTML5), as UTF-8,
     * with parse errors in malformed markup suppressed. Elements are kept
     * out of the XHTML namespace so that plain XPath such as "//p" matches
     * them. The result for the most recent HTML string is cached.
     *
     * A snippet starting with part of a table, such as "<tr>", is parsed inside
     * the elements it needs, which are then removed so selectors can't match them.
     *
     * @param string $html The HTML to parse.
     *
     * @return XPath An XPath object bound to the parsed document.
     *
     * @throws InvalidHtmlException If the HTML cannot be loaded. This is rare: malformed
     *                              markup and empty strings still load, as a repaired or empty document.
     */
    private function parse(string $html): XPath
    {
        if ($this->parsedXPath !== null && $this->parsedHtml === $html) {
            return $this->parsedXPath;
        }

        try {
            $document = HTMLDocument::createFromString(
                $this->getSnippetContext($html) . $html,
                LIBXML_NOERROR | \Dom\HTML_NO_DEFAULT_NS
            );
        } catch (Throwable $error) {
            throw new InvalidHtmlException('Unable to parse the supplied HTML: ' . $error->getMessage(), 0, $error);
        }

        // Innermost first, so each element's children move up one level at a time.
        $context = iterator_to_array($document->querySelectorAll('[' . self::CONTEXT_ATTRIBUTE . ']'), false);
        foreach (array_reverse($context) as $element) {
            $element->replaceWith(...iterator_to_array($element->childNodes, false));
        }

        $this->parsedHtml = $html;
        $this->parsedXPath = new XPath($document);

        return $this->parsedXPath;
    }

    /**
     * Get the opening tags that must come before a snippet for the parser to keep its first element.
     *
     * The HTML5 parser drops table parts, such as "<tr>" and "<td>", that
     * aren't inside a table. Whitespace and comments before the first element
     * are skipped.
     *
     * @param string $html The HTML that will be parsed.
     *
     * @return string The opening tags, each marked with CONTEXT_ATTRIBUTE, or an
     *                empty string for a document or a snippet that needs none.
     */
    protected function getSnippetContext(string $html): string
    {
        $pattern = '/^(?:\s+|<!--.*?-->)*+<(caption|colgroup|col|thead|tbody|tfoot|tr|td|th)(?=[\s\/>])/is';
        if (preg_match($pattern, $html, $matches) !== 1) {
            return '';
        }

        $parents = match (strtolower($matches[1])) {
            'col' => ['table', 'colgroup'],
            'tr' => ['table', 'tbody'],
            'td', 'th' => ['table', 'tbody', 'tr'],
            default => ['table'],
        };

        return implode('', array_map(
            static fn (string $parent): string => sprintf('<%s %s>', $parent, self::CONTEXT_ATTRIBUTE),
            $parents
        ));
    }

    /**
     * Convert a selector to an XPath expression.
     *
     * A selector starting with "xpath:" (any letter case) is treated as raw
     * XPath and returned without the prefix. Anything else is treated as a
     * CSS selector.
     *
     * @param string $selector A CSS selector, or an XPath expression prefixed with "xpath:".
     *
     * @return string The XPath expression.
     *
     * @throws InvalidSelectorException If the XPath expression is empty or the CSS selector is invalid.
     */
    private function toXPath(string $selector): string
    {
        if (strncasecmp($selector, self::XPATH_PREFIX, strlen(self::XPATH_PREFIX)) === 0) {
            $expression = substr($selector, strlen(self::XPATH_PREFIX));
            if (trim($expression) === '') {
                throw new InvalidSelectorException(sprintf('The selector "%s" is empty.', $selector));
            }
            return $expression;
        }

        try {
            $this->converter ??= new CssSelectorConverter();

            return $this->converter->toXPath($selector);
        } catch (Throwable $error) {
            throw new InvalidSelectorException(
                sprintf('The selector "%s" is not written correctly: %s', $selector, $error->getMessage()),
                0,
                $error
            );
        }
    }

    /**
     * Evaluate an XPath expression, turning libxml errors into an exception.
     *
     * libxml errors are collected internally while evaluating so they don't
     * surface as PHP warnings. Errors the caller had already collected are
     * left in place.
     *
     * @param XPath  $xpath      The XPath object to evaluate with.
     * @param string $expression The XPath expression.
     * @param string $selector   The selector as the caller wrote it, for error messages.
     *
     * @return mixed The result: a node list, or a scalar for expressions such as count().
     *
     * @throws InvalidSelectorException If the expression cannot be evaluated.
     */
    private function evaluate(XPath $xpath, string $expression, string $selector): mixed
    {
        $previous = libxml_use_internal_errors(true);
        $existingErrors = count(libxml_get_errors());
        try {
            return $xpath->evaluate($expression);
        } catch (Throwable $error) {
            $messages = array_map(
                static fn (\LibXMLError $libxmlError): string => trim($libxmlError->message),
                array_slice(libxml_get_errors(), $existingErrors)
            );
            $detail = $messages === [] ? $error->getMessage() : implode('; ', $messages);
            throw new InvalidSelectorException(
                sprintf('The selector "%s" is not written correctly: %s', $selector, $detail),
                0,
                $error
            );
        } finally {
            if ($previous === false) {
                libxml_clear_errors();
            }
            libxml_use_internal_errors($previous);
        }
    }

    /**
     * Find the elements in an HTML string that match a selector.
     *
     * @param string $html     The HTML to search.
     * @param string $selector A CSS selector, or an XPath expression prefixed with "xpath:".
     *
     * @return list<Element> The matching elements, in document order, which may be empty.
     *
     * @throws InvalidHtmlException     If the HTML cannot be parsed.
     * @throws InvalidSelectorException If the selector is invalid, cannot be evaluated,
     *                                  or matches something other than elements
     *                                  (for example "xpath://a/@href" or "xpath:count(//a)").
     */
    public function getDomNodes(string $html, string $selector): array
    {
        $xpath = $this->parse($html);
        $result = $this->evaluate($xpath, $this->toXPath($selector), $selector);

        if (($result instanceof NodeList) === false) {
            throw new InvalidSelectorException(sprintf(
                'The selector "%s" must find HTML elements, but it gives a single value instead.',
                $selector
            ));
        }

        $elements = [];
        foreach ($result as $node) {
            if (($node instanceof Element) === false) {
                throw new InvalidSelectorException(sprintf(
                    'The selector "%s" must find only HTML elements, but it also finds other things, '
                    . 'such as attributes or text.',
                    $selector
                ));
            }
            $elements[] = $node;
        }

        return $elements;
    }

    /**
     * Get an element's text content with whitespace normalised.
     *
     * Every run of whitespace, including newlines and tabs, becomes a
     * single space, and the result is trimmed. This lets text be compared
     * no matter how the markup is indented.
     *
     * @param Element $element The element to read.
     *
     * @return string The normalised text, including text from all descendants.
     */
    public function getElementText(Element $element): string
    {
        $text = $element->textContent ?? '';

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    /**
     * Get the value of an element's attribute, ignoring the case of its name.
     *
     * Dom\Element::getAttribute() is case-sensitive here, because the HTML is
     * parsed without the XHTML namespace.
     *
     * @param Element $element   The element to read.
     * @param string  $attribute The attribute's name, in any letter case.
     *
     * @return string|null The value, which is empty for an attribute without one,
     *                     or null if the element doesn't have the attribute.
     */
    public function getAttributeValue(Element $element, string $attribute): ?string
    {
        foreach ($element->getAttributeNames() as $name) {
            if (strcasecmp($name, $attribute) === 0) {
                return $element->getAttribute($name);
            }
        }

        return null;
    }
}
