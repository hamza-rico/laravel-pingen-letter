<?php

namespace HamzaRico\PingenLetter\DTO;

/**
 * The letter recipient. These values are printed into the address window of the
 * generated cover page (Pingen reads the address off the page, not from an API
 * field). Keep lines short and real — no blank lines.
 */
final class Recipient
{
    public function __construct(
        public string $name,
        public string $street,
        public string $zip,
        public string $city,
        public string $country,
        public ?string $street2 = null,
    ) {}

    /**
     * Address block lines, in print order, with empties removed. The country is
     * upper-cased as international post expects.
     *
     * @return array<int, string>
     */
    public function lines(): array
    {
        $lines = [
            $this->name,
            $this->street,
            $this->street2,
            trim($this->zip.' '.$this->city),
            mb_strtoupper($this->country),
        ];

        return array_values(array_filter(
            array_map(fn ($l) => trim((string) $l), $lines),
            fn ($l) => $l !== '',
        ));
    }
}
