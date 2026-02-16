<?php

namespace App\Enum;

enum UserRole: string
{
    case CARER = 'CARER';
    case MANAGER = 'MANAGER';
    case ADMIN = 'ADMIN';

    public function toSymfonyRole(): string
    {
        return 'ROLE_' . $this->value;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
