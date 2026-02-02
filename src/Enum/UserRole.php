<?php

namespace App\Enum;

enum UserRole: string
{
    case USER = 'USER';
    case ADMIN = 'ADMIN';
    case SUPERADMIN = 'SUPERADMIN';

    public function getSymfonyRole(): string
    {
        return match ($this) {
            self::USER => 'ROLE_USER',
            self::ADMIN => 'ROLE_ADMIN',
            self::SUPERADMIN => 'ROLE_SUPERADMIN',
        };
    }

    public static function fromSymfonyRole(string $role): self
    {
        return match ($role) {
            'ROLE_USER' => self::USER,
            'ROLE_ADMIN' => self::ADMIN,
            'ROLE_SUPERADMIN' => self::SUPERADMIN,
            default => self::USER,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::USER => 'Utilisateur',
            self::ADMIN => 'Administrateur',
            self::SUPERADMIN => 'Super Administrateur',
        };
    }
}
