<?php
declare(strict_types=1);

namespace app\support;

final class Reference
{
    public static function invoice(): string
    {
        return 'INV-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }

    public static function return(): string
    {
        return 'RET-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }
}
