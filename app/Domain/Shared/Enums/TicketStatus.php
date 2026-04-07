<?php

namespace App\Domain\Shared\Enums;

enum TicketStatus: string
{
    case NEW = 'new';
    case TRIAGED = 'triaged';
    case APPROVAL_L1 = 'approval_l1';
    case APPROVAL_L2 = 'approval_l2';
    case IN_PROGRESS = 'in_progress';
    case WAITING_USER = 'waiting_user';
    case WAITING_VENDOR = 'waiting_vendor';
    case RESOLVED = 'resolved';
    case CLOSED = 'closed';
    case REJECTED = 'rejected';
    case REOPENED = 'reopened';
}
