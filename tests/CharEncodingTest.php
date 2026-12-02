<?php

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class Zend_Pdf_CharEncodingTest extends TestCase
{
    public static function fonts(): array
    {
        return [
            'simple' => [Zend_Pdf_Font::FONT_HELVETICA, null],
            'symbol' => [Zend_Pdf_Font::FONT_SYMBOL, null],
            'zapf dingbats' => [Zend_Pdf_Font::FONT_ZAPFDINGBATS, null],
            'type0' => [null, __DIR__ . '/_fonts/Vera.ttf'],
        ];
    }

    #[DataProvider('fonts')]
    public function testDrawTextWithNullEncodingDrawsTheSameAsTheDefault(?string $fontName, ?string $fontPath): void
    {
        $font = $fontName !== null ? Zend_Pdf_Font::fontWithName($fontName) : Zend_Pdf_Font::fontWithPath($fontPath);

        $default = (new Zend_Pdf_Page(Zend_Pdf_Page::SIZE_A4))->setFont($font, 12);
        $default->drawText('Hello', 72, 720);

        $page = (new Zend_Pdf_Page(Zend_Pdf_Page::SIZE_A4))->setFont($font, 12);
        $deprecations = $this->collectDeprecations(fn () => $page->drawText('Hello', 72, 720, null));

        $this->assertSame([], $deprecations);
        $this->assertSame($default->getContents(), $page->getContents());
    }

    #[DataProvider('fonts')]
    public function testFontMethodsAcceptNullEncoding(?string $fontName, ?string $fontPath): void
    {
        $font = $fontName !== null ? Zend_Pdf_Font::fontWithName($fontName) : Zend_Pdf_Font::fontWithPath($fontPath);

        $deprecations = $this->collectDeprecations(function () use ($font) {
            $this->assertSame($font->encodeString('Hello', ''), $font->encodeString('Hello', null));
            $this->assertSame($font->decodeString($font->encodeString('Hello', ''), ''), $font->decodeString($font->encodeString('Hello', ''), null));
            $this->assertSame($font->getCoveredPercentage('Hello', ''), $font->getCoveredPercentage('Hello', null));
        });

        $this->assertSame([], $deprecations);
    }

    private function collectDeprecations(callable $callback): array
    {
        $deprecations = [];
        set_error_handler(function (int $errno, string $errstr) use (&$deprecations) {
            $deprecations[] = $errstr;

            return true;
        }, E_DEPRECATED);

        try {
            $callback();
        } finally {
            restore_error_handler();
        }

        return $deprecations;
    }
}
