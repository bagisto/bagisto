<?php

use Webkul\Core\Traits\PDFHandler;

/**
 * A class using the PDF handler, with its HTML preparation exposed.
 */
function pdfHandlerUser(): object
{
    return new class
    {
        use PDFHandler;

        public function prepare(string $html): string
        {
            return $this->preparePdfHtml($html);
        }
    };
}

// ============================================================================
// HTML Preparation
// ============================================================================

it('should generate a PDF without raising a deprecation', function (): void {
    $deprecations = [];

    set_error_handler(function (int $level, string $message) use (&$deprecations): bool {
        $deprecations[] = $message;

        return true;
    }, E_DEPRECATED | E_USER_DEPRECATED);

    try {
        $pdf = pdfHandlerUser()->generatePdf('<p>Café – ₹ 100</p>');
    } finally {
        restore_error_handler();
    }

    expect($deprecations)->toBe([])
        ->and($pdf)->toStartWith('%PDF');
});

it('should turn every character outside ASCII into a numeric entity', function (): void {
    expect(pdfHandlerUser()->prepare('<p>Café – ₹ 100 日本</p>'))
        ->toBe('<p>Caf&#233; &#8211; &#8377; 100 &#26085;&#26412;</p>');
});

it('should leave plain ASCII markup as it is', function (): void {
    $html = '<p class="total">Total &amp; tax: $10.00</p>';

    expect(pdfHandlerUser()->prepare($html))->toBe($html);
});
