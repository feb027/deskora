<?php

namespace App\Domain\Shared\Enums;

enum SlaTimelineState: string
{
    case ACTIVE = 'active';
    case PAUSED = 'paused';
    case COMPLETED = 'completed';
    case BREACHED = 'breached';
}
