<?php

namespace HamzaRico\PingenLetter\Tests;

use HamzaRico\PingenLetter\Document\LetterDocumentBuilder;
use HamzaRico\PingenLetter\Document\Mergers\FpdiMerger;
use HamzaRico\PingenLetter\DTO\Recipient;
use PHPUnit\Framework\TestCase;
use setasign\Fpdi\Fpdi;

class LetterDocumentBuilderTest extends TestCase
{
    public function test_it_builds_a4_letter_with_cover_page_prepended(): void
    {
        // A simple, uncompressed document so the pure-FPDI merger can read it.
        $doc = tempnam(sys_get_temp_dir(), 'doc_').'.pdf';
        $pdf = new Fpdi('P', 'mm', 'A4');
        $pdf->AddPage();
        $pdf->SetFont('Helvetica', '', 12);
        $pdf->SetXY(20, 40);
        $pdf->Cell(80, 6, 'Document body');
        $pdf->Output('F', $doc);

        $builder = new LetterDocumentBuilder(new FpdiMerger());

        $result = $builder->build(
            new Recipient('Jane Doe', 'Musterstrasse 12', '10115', 'Berlin', 'DE'),
            [$doc],
        );

        $this->assertFileExists($result['path']);
        $this->assertSame(2, $result['pages'], 'cover page + one document page');

        // Every output page must be A4 (Pingen rejects other sizes).
        $check = new Fpdi();
        $pageCount = $check->setSourceFile($result['path']);
        for ($i = 1; $i <= $pageCount; $i++) {
            $size = $check->getTemplateSize($check->importPage($i));
            $this->assertEqualsWithDelta(210.0, $size['width'], 1.0);
            $this->assertEqualsWithDelta(297.0, $size['height'], 1.0);
        }

        @unlink($doc);
        @unlink($result['path']);
    }
}
