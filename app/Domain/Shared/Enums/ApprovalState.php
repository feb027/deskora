<?php

namespace App\Domain\Shared\Enums;

enum ApprovalState: string
{
    case PENDING_L1 = 'pending_l1';
    case PENDING_L2 = 'pending_l2';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case CANCELLED = 'cancelled';
}
