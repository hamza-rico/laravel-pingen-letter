<?php

namespace HamzaRico\PingenLetter;

use HamzaRico\PingenLetter\Client\PingenClient;
use HamzaRico\PingenLetter\Document\LetterDocumentBuilder;
use HamzaRico\PingenLetter\DTO\Recipient;
use HamzaRico\PingenLetter\Enums\AddressPosition;
use HamzaRico\PingenLetter\Enums\DeliveryProduct;
use HamzaRico\PingenLetter\Enums\PrintMode;
use HamzaRico\PingenLetter\Enums\PrintSpectrum;
use HamzaRico\PingenLetter\Exceptions\PingenException;

/**
 * Fluent builder for a single Pingen letter.
 */
class PendingLetter
{
    /** @var array<int, string> */
    private array $documents = [];

    private DeliveryProduct $deliveryProduct;
    private PrintMode $printMode;
    private PrintSpectrum $printSpectrum;
    private AddressPosition $addressPosition;

    /**
     * @param  array<string, mixed>  $defaults
     */
    public function __construct(
        private PingenClient $client,
        private LetterDocumentBuilder $builder,
        private Recipient $recipient,
        array $defaults,
    ) {
        $this->deliveryProduct = DeliveryProduct::from($defaults['delivery_product']);
        $this->printMode = PrintMode::from($defaults['print_mode']);
        $this->printSpectrum = PrintSpectrum::from($defaults['print_spectrum']);
        $this->addressPosition = AddressPosition::from($defaults['address_position']);
    }

    /**
     * @param  array<int, string>  $documents  local paths or public URLs, in print order
     */
    public function documents(array $documents): static
    {
        $this->documents = array_values($documents);

        return $this;
    }

    public function deliveryProduct(DeliveryProduct $product): static
    {
        $this->deliveryProduct = $product;

        return $this;
    }

    public function color(): static
    {
        $this->printSpectrum = PrintSpectrum::Color;

        return $this;
    }

    public function grayscale(): static
    {
        $this->printSpectrum = PrintSpectrum::Grayscale;

        return $this;
    }

    public function duplex(): static
    {
        $this->printMode = PrintMode::Duplex;

        return $this;
    }

    public function simplex(): static
    {
        $this->printMode = PrintMode::Simplex;

        return $this;
    }

    /**
     * Build the print-ready A4 PDF without sending it.
     *
     * @return array{path: string, pages: int}
     */
    public function build(): array
    {
        return $this->builder->build($this->recipient, $this->documents);
    }

    /**
     * Build, upload, create and send the letter through Pingen.
     *
     * @return array{id: string, url: string, status: string, pages: int}
     *
     * @throws PingenException
     */
    public function send(): array
    {
        $document = $this->build();

        try {
            $upload = $this->client->uploadFile(file_get_contents($document['path']));
        } finally {
            @unlink($document['path']);
        }

        $created = $this->client->createLetter([
            'file_original_name' => 'letter.pdf',
            'file_url' => $upload['file_url'],
            'file_url_signature' => $upload['file_url_signature'],
            'address_position' => $this->addressPosition->value,
            'auto_send' => false,
        ]);

        $letterId = data_get($created, 'data.id');
        if (! $letterId) {
            throw new PingenException('Pingen did not return a letter id.');
        }

        $status = $this->waitForValidation($letterId);
        if ($status !== 'valid') {
            throw new PingenException("Letter {$letterId} is not sendable (status: {$status}).");
        }

        $this->client->sendLetter($letterId, [
            'delivery_product' => $this->deliveryProduct->value,
            'print_mode' => $this->printMode->value,
            'print_spectrum' => $this->printSpectrum->value,
        ]);

        return [
            'id' => $letterId,
            'url' => $this->client->letterUrl($letterId),
            'status' => 'sent',
            'pages' => $document['pages'],
        ];
    }

    private function waitForValidation(string $letterId): string
    {
        $status = 'processing';

        for ($attempt = 0; $attempt < 8; $attempt++) {
            sleep(3);
            $status = (string) data_get($this->client->getLetter($letterId), 'data.attributes.status');

            if (in_array($status, ['valid', 'action_required', 'processing_failed'], true)) {
                break;
            }
        }

        return $status;
    }
}
