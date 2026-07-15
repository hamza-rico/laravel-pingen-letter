<?php

namespace HamzaRico\PingenLetter\Document;

use HamzaRico\PingenLetter\Document\Mergers\PdfMerger;
use HamzaRico\PingenLetter\DTO\Recipient;
use HamzaRico\PingenLetter\Enums\AddressPosition;
use HamzaRico\PingenLetter\Exceptions\PingenException;
use setasign\Fpdi\Fpdi;

/**
 * Builds the single A4 PDF that Pingen will print and mail.
 *
 * Pingen has no structured recipient-address field — it reads the address off
 * the first page's window-envelope zone, and rejects non-A4 pages or content in
 * the protected border/postage areas. This builder:
 *
 *   1. Draws an address cover page (FPDF) with the recipient in the window zone.
 *   2. Merges cover + documents via the configured PdfMerger (also flattens to
 *      an FPDI-readable file).
 *   3. Re-lays the merged pages with FPDI: the cover stays 1:1 A4 (the address
 *      must not move); every document page is scaled to fit inside an inner
 *      margin box on BOTH axes and centred — so any source size (Letter, legal,
 *      A4) lands safely on A4.
 */
class LetterDocumentBuilder
{
    private const A4_W = 210.0;
    private const A4_H = 297.0;

    // Address Area (mm) per Pingen's layout requirements.
    private const ADDR_TOP = 60.0;
    private const ADDR_LEFT_X = 22.0;
    private const ADDR_RIGHT_X = 118.0;
    private const ADDR_WIDTH = 85.5;

    // Inner margins (mm) for document pages: clears the >=5 mm edge and 15 mm
    // bottom-left quiet zones with headroom.
    private const DOC_MARGIN_X = 12.0;
    private const DOC_MARGIN_Y = 15.0;

    public function __construct(
        private PdfMerger $merger,
        private AddressPosition $addressPosition = AddressPosition::Left,
    ) {}

    /**
     * @param  array<int, string>  $documents  local paths or public URLs, in print order
     * @return array{path: string, pages: int}  local temp path + total page count
     *
     * @throws PingenException
     */
    public function build(Recipient $recipient, array $documents): array
    {
        if (empty($documents)) {
            throw new PingenException('Cannot build a letter with no documents.');
        }

        $temps = [];
        try {
            $cover = $temps[] = $this->renderCover($recipient);

            foreach ($documents as $doc) {
                $temps[] = $this->localCopy($doc);
            }

            $merged = $temps[] = $this->merger->merge($temps); // cover + downloaded docs

            return $this->relayToA4($merged);
        } finally {
            foreach ($temps as $tmp) {
                if ($tmp && is_file($tmp)) {
                    @unlink($tmp);
                }
            }
        }
    }

    private function renderCover(Recipient $recipient): string
    {
        $pdf = new Fpdi('P', 'mm', 'A4');
        $pdf->SetAutoPageBreak(false);
        $pdf->SetMargins(0, 0, 0);
        $pdf->AddPage();

        $x = $this->addressPosition === AddressPosition::Right ? self::ADDR_RIGHT_X : self::ADDR_LEFT_X;

        $pdf->SetFont('Helvetica', '', 11);
        $pdf->SetXY($x, self::ADDR_TOP);

        foreach ($recipient->lines() as $line) {
            $pdf->SetX($x);
            $pdf->MultiCell(self::ADDR_WIDTH, 5.0, $this->encode($line), 0, 'L');
        }

        $path = tempnam(sys_get_temp_dir(), 'pingen_cover_').'.pdf';
        $pdf->Output('F', $path);

        return $path;
    }

    /**
     * @return array{path: string, pages: int}
     */
    private function relayToA4(string $mergedPath): array
    {
        $pdf = new Fpdi('P', 'mm', 'A4');
        $pdf->SetAutoPageBreak(false);
        $pdf->SetMargins(0, 0, 0);

        $pageCount = $pdf->setSourceFile($mergedPath);
        $boxW = self::A4_W - (2 * self::DOC_MARGIN_X);
        $boxH = self::A4_H - (2 * self::DOC_MARGIN_Y);

        for ($i = 1; $i <= $pageCount; $i++) {
            $tpl = $pdf->importPage($i);
            $pdf->AddPage();

            if ($i === 1) {
                // Cover: 1:1 A4 so the address stays in the window zone.
                $pdf->useTemplate($tpl, 0, 0, self::A4_W, self::A4_H);

                continue;
            }

            $size = $pdf->getTemplateSize($tpl);
            $scale = min($boxW / $size['width'], $boxH / $size['height']);
            $w = $size['width'] * $scale;
            $h = $size['height'] * $scale;
            $pdf->useTemplate($tpl, (self::A4_W - $w) / 2, (self::A4_H - $h) / 2, $w, $h);
        }

        $out = tempnam(sys_get_temp_dir(), 'pingen_letter_').'.pdf';
        $pdf->Output('F', $out);

        return ['path' => $out, 'pages' => $pdf->PageNo()];
    }

    private function localCopy(string $pathOrUrl): string
    {
        $contents = @file_get_contents($pathOrUrl);
        if ($contents === false) {
            throw new PingenException('Failed to read document: '.$pathOrUrl);
        }

        $tmp = tempnam(sys_get_temp_dir(), 'pingen_src_').'.pdf';
        file_put_contents($tmp, $contents);

        return $tmp;
    }

    /**
     * FPDF core fonts are Windows-1252; transliterate UTF-8 so accented names
     * render instead of erroring.
     */
    private function encode(string $text): string
    {
        $converted = @iconv('UTF-8', 'windows-1252//TRANSLIT', $text);

        return $converted !== false ? $converted : $text;
    }
}
