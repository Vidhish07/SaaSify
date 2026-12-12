<?php

namespace App\Support;

final class Money
{
    public static function inr(int $paise): string
    {
        return '₹'.number_format($paise / 100, 2);
    }
}
