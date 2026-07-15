<?php

namespace HamzaRico\PingenLetter\Tests;

use HamzaRico\PingenLetter\DTO\Recipient;
use PHPUnit\Framework\TestCase;

class RecipientTest extends TestCase
{
    public function test_lines_filter_empties_and_uppercase_country(): void
    {
        $recipient = new Recipient(
            name: 'Jane Doe',
            street: 'Musterstrasse 12',
            zip: '10115',
            city: 'Berlin',
            country: 'de',
        );

        $this->assertSame(
            ['Jane Doe', 'Musterstrasse 12', '10115 Berlin', 'DE'],
            $recipient->lines(),
        );
    }

    public function test_lines_include_second_street_line_when_present(): void
    {
        $recipient = new Recipient(
            name: 'Jane Doe',
            street: 'Musterstrasse 12',
            zip: '10115',
            city: 'Berlin',
            country: 'DE',
            street2: 'c/o Acme GmbH',
        );

        $this->assertSame(
            ['Jane Doe', 'Musterstrasse 12', 'c/o Acme GmbH', '10115 Berlin', 'DE'],
            $recipient->lines(),
        );
    }
}
