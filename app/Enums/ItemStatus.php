<?php

declare(strict_types=1);

namespace App\Enums;

enum ItemStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Resolved = 'resolved';
    case Rejected = 'rejected';
}
