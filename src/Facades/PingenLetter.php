<?php

namespace HamzaRico\PingenLetter\Facades;

use HamzaRico\PingenLetter\Client\PingenClient;
use HamzaRico\PingenLetter\DTO\Recipient;
use HamzaRico\PingenLetter\PendingLetter;
use Illuminate\Support\Facades\Facade;

/**
 * @method static PendingLetter to(Recipient $recipient)
 * @method static PingenClient client()
 *
 * @see \HamzaRico\PingenLetter\PingenLetterManager
 */
class PingenLetter extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'pingen-letter';
    }
}
