<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PendingConfirmation = 'pending_confirmation';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Completed = 'completed';

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::PendingConfirmation => in_array($next, [
                self::Approved,
                self::Rejected,
                self::Cancelled,
                self::Expired,
            ], true),
            self::Approved => $next === self::Completed,
            default => false,
        };
    }
}
