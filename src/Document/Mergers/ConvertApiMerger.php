<?php

namespace HamzaRico\PingenLetter\Document\Mergers;

use ConvertApi\ConvertApi;
use HamzaRico\PingenLetter\Exceptions\PingenException;
use Throwable;

/**
 * Merges PDFs in the cloud via ConvertAPI. No server binary required, and it
 * flattens compressed PDFs into an FPDI-readable file.
 *
 * Note: do NOT pass ConvertAPI's own PageSize/PageOrientation params here — they
 * error on some real-world files. A4 normalisation is done afterwards by FPDI.
 */
final class ConvertApiMerger implements PdfMerger
{
    public function __construct(private ?string $secret) {}

    public function merge(array $files): string
    {
        if (! class_exists(ConvertApi::class)) {
            throw new PingenException('convertapi/convertapi-php is not installed. Run: composer require convertapi/convertapi-php');
        }

        if (empty($this->secret)) {
            throw new PingenException('CONVERTAPI_SECRET is not configured.');
        }

        try {
            ConvertApi::setApiCredentials($this->secret);
            $result = ConvertApi::convert('merge', ['Files' => array_values($files)], 'pdf');
            $url = $result->getFiles()[0]->getUrl();
        } catch (Throwable $e) {
            throw new PingenException('ConvertAPI merge failed: '.$e->getMessage(), 0, $e);
        }

        $contents = @file_get_contents($url);
        if ($contents === false) {
            throw new PingenException('Failed to download the merged PDF from ConvertAPI.');
        }

        $out = tempnam(sys_get_temp_dir(), 'pingen_merged_').'.pdf';
        file_put_contents($out, $contents);

        return $out;
    }
}
