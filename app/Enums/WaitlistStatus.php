<?php

namespace App\Enums;

enum WaitlistStatus: string
{
    case Pending = 'pending';
    case Notified = 'notified';
}
