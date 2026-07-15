<?php

namespace HamzaRico\PingenLetter\Document\Mergers;

use HamzaRico\PingenLetter\Exceptions\PingenException;
use setasign\Fpdi\Fpdi;
use Throwable;

/**
 * Pure-PHP merge via FPDI. No external service or binary, but FPDI's free parser
 * only reads simple/uncompressed PDFs — use only when you control the inputs.
 * For arbitrary/compressed PDFs use the ConvertAPI or Ghostscript driver.
 */
final class FpdiMerger implements PdfMerger
{
    public function merge(array $files): string
    {
        $pdf = new Fpdi();
        $pdf->SetAutoPageBreak(false);

        try {
            foreach (array_values($files) as $file) {
                $pageCount = $pdf->setSourceFile($file);
                for ($i = 1; $i <= $pageCount; $i++) {
                    $tpl = $pdf->importPage($i);
                    $size = $pdf->getTemplateSize($tpl);
                    $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $pdf->useTemplate($tpl);
                }
            }
        } catch (Throwable $e) {
            throw new PingenException(
                'FPDI merge failed (the file is likely compressed — use the convertapi or ghostscript driver): '.$e->getMessage(),
                0,
                $e
            );
        }

        $out = tempnam(sys_get_temp_dir(), 'pingen_merged_').'.pdf';
        $pdf->Output('F', $out);

        return $out;
    }
}
