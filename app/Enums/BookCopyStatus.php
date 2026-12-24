<?php

namespace App\Enums;

enum BookCopyStatus: string
{
    case Available = 'available';
    case Reserved = 'reserved';
    case Borrowed = 'borrowed';
    case Damaged = 'damaged';
    case Lost = 'lost';
}
