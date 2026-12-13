<?php

declare(strict_types=1);

namespace App\Enums;

enum ItemType: string
{
    case Lost = 'lost';
    case Found = 'found';
}
