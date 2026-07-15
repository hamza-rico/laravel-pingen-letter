<?php

namespace HamzaRico\PingenLetter\Enums;

enum DeliveryProduct: string
{
    case Cheap = 'cheap';
    case Fast = 'fast';
    case Bulk = 'bulk';
    case Premium = 'premium';
    case Registered = 'registered';
}
