<?php

namespace App\Enums;

enum LinkStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Declined = 'declined';
}
