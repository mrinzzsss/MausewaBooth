<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Valid = 'valid';
    case Rejected = 'rejected';
}
