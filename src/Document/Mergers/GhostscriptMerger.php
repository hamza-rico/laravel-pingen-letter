<?php

namespace HamzaRico\PingenLetter\Document\Mergers;

use HamzaRico\PingenLetter\Exceptions\PingenException;
use Symfony\Component\Process\Process;

/**
 * Merges PDFs with a local Ghostscript binary. Handles compressed PDFs and
 * rewrites them to a plain PDF 1.4 that FPDI can read. Requires `gs` installed.
 */
final class GhostscriptMerger implements PdfMerger
{
    public function __construct(private string $bin = 'gs') {}

    public function merge(array $files): string
    {
        $out = tempnam(sys_get_temp_dir(), 'pingen_merged_').'.pdf';

        $process = new Process(array_merge([
            $this->bin, '-q', '-dNOPAUSE', '-dBATCH', '-dSAFER',
            '-sDEVICE=pdfwrite', '-dCompatibilityLevel=1.4',
            '-sOutputFile='.$out,
        ], array_values($files)));
        $process->run();

        if (! $process->isSuccessful() || ! is_file($out)) {
            throw new PingenException('Ghostscript merge failed: '.$process->getErrorOutput());
        }

        return $out;
    }
}
