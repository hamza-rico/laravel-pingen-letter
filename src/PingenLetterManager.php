<?php

namespace HamzaRico\PingenLetter;

use HamzaRico\PingenLetter\Client\PingenClient;
use HamzaRico\PingenLetter\Document\LetterDocumentBuilder;
use HamzaRico\PingenLetter\DTO\Recipient;

/**
 * Entry point for the package (resolved via the PingenLetter facade or the
 * container). Start a letter with ->to($recipient).
 */
class PingenLetterManager
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private PingenClient $client,
        private LetterDocumentBuilder $builder,
        private array $config,
    ) {}

    public function to(Recipient $recipient): PendingLetter
    {
        return new PendingLetter($this->client, $this->builder, $recipient, $this->config['defaults']);
    }

    /**
     * Direct access to the low-level API client (status, cancel, price, …).
     */
    public function client(): PingenClient
    {
        return $this->client;
    }
}
