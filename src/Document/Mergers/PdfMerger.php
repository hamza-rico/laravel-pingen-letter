<?php

namespace HamzaRico\PingenLetter\Document\Mergers;

/**
 * Merges several local PDF files into a single, FPDI-readable PDF.
 *
 * "FPDI-readable" matters: the letter builder re-lays the merged pages with
 * FPDI to normalise them to A4 with safe margins, and FPDI's free parser cannot
 * read compressed/object-stream PDFs. Implementations must therefore flatten
 * their output (ConvertAPI and Ghostscript both do; the pure-FPDI driver only
 * works when the inputs are already simple).
 */
interface PdfMerger
{
    /**
     * @param  array<int, string>  $files  absolute local file paths, in order
     * @return string  absolute path to the merged temp PDF (caller deletes it)
     */
    public function merge(array $files): string;
}
