<?php

namespace App\Domain\Shared\Enums;

enum AssetStatus: string
{
    case IN_STOCK = 'in_stock';
    case IN_USE = 'in_use';
    case MAINTENANCE = 'maintenance';
    case RETIRED = 'retired';
}
