<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Preparing = 'preparing';
    case ReadyForPickup = 'ready_for_pickup';
    case Received = 'received';
    case PartiallyReturned = 'partially_returned';
    case Completed = 'completed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
}
