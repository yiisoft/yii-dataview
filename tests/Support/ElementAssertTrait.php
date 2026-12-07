<?php

declare(strict_types=1);

namespace Yiisoft\Yii\DataView\Tests\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;

use function libxml_clear_errors;
use function libxml_use_internal_errors;

/**
 * Assertions on one element of rendered HTML, found with XPath, so that a test fails when an attribute lands on a
 * different element than the one it was meant for, which a search through the whole HTML would not notice.
 */
trait ElementAssertTrait
{
    /**
     * @param string $xpath Must match exactly one element, e.g. `//input[@type="range"]`.
     */
    private function element(string $html, string $xpath): DOMElement
    {
        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument();
        // the encoding line keeps multibyte characters, such as the arrows on the links, intact
        $document->loadHTML('<?xml encoding="utf-8"?><body>' . $html . '</body>');
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $found = (new DOMXPath($document))->query($xpath);
        $this->assertNotFalse($found);
        $this->assertCount(1, $found, 'Expected exactly one element for ' . $xpath);
        $element = $found->item(0);
        $this->assertInstanceOf(DOMElement::class, $element);

        return $element;
    }

    private function assertElementAttribute(string $html, string $xpath, string $attribute, string $expected): void
    {
        $this->assertSame($expected, $this->element($html, $xpath)->getAttribute($attribute));
    }
}
