<?php

namespace App\Support;

/** Pasang di Resource / Page: menu hanya terlihat & terbuka untuk peran yang diizinkan (lihat Access). */
trait RoleGate
{
    public static function canAccess(array $parameters = []): bool
    {
        return Access::allows(static::class);
    }
}
