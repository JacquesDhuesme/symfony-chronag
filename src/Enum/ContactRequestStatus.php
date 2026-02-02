<?php

namespace App\Enum;

enum ContactRequestStatus: string
{
    case PENDING = 'PENDING';
    case PROCESSED = 'PROCESSED';
    case REJECTED = 'REJECTED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'En attente',
            self::PROCESSED => 'Traité',
            self::REJECTED => 'Rejeté',
        };
    }
}
