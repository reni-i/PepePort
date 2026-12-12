<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Warga = 'warga';

    public static function tryFromInput(self|string|null $value): ?self
    {
        if ($value instanceof self) {
            return $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $normalized = strtolower(trim($value));

        if ($normalized === '') {
            return null;
        }

        return self::tryFrom($normalized);
    }
}
