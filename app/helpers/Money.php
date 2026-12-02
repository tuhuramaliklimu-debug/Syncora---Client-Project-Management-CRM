<?php
// app/helpers/Money.php — Currency formatting and exact decimal arithmetic.
//
// Amounts are handled as integer cents internally so totals never drift from
// floating-point rounding. Set CURRENCY_SYMBOL in .env to change the symbol.

class Money {
    public const MAX = 9999999999.99; // DECIMAL(12,2)

    public static function symbol(): string {
        return getenv('CURRENCY_SYMBOL') ?: '৳';
    }

    public static function format(float $amount): string {
        return ($amount < 0 ? '-' : '') . self::symbol() . number_format(abs($amount), 2);
    }

    public static function toCents(float|string $amount): int {
        return (int)round((float)$amount * 100);
    }

    public static function fromCents(int $cents): float {
        return $cents / 100;
    }
}
