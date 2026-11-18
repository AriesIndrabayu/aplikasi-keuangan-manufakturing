<?php

namespace App\Support;

use InvalidArgumentException;

class Money
{
    /**
     * Normalisasi nominal menjadi string decimal dua digit.
     *
     * Mendukung:
     * - String decimal.
     * - Integer.
     *
     * Menolak:
     * - Float.
     * - Nominal negatif.
     * - Lebih dari 16 digit sebelum desimal.
     * - Lebih dari 2 digit setelah desimal.
     * - Format scientific notation.
     */
    public static function normalize(mixed $value): string
    {
        if (! is_string($value) && ! is_int($value)) {
            throw new InvalidArgumentException(
                'Format nominal harus berupa string decimal atau integer.'
            );
        }

        $value = trim((string) $value);

        if (! preg_match('/^\d{1,16}(?:\.\d{1,2})?$/', $value)) {
            throw new InvalidArgumentException(
                'Format nominal tidak valid.'
            );
        }

        return bcadd($value, '0', 2);
    }

    /**
     * Membandingkan dua nominal secara presisi.
     *
     * Hasil:
     * -1 jika nominal pertama lebih kecil.
     *  0 jika sama.
     *  1 jika nominal pertama lebih besar.
     */
    public static function compare(
        string|int $first,
        string|int $second
    ): int {
        return bccomp(
            self::normalize($first),
            self::normalize($second),
            2
        );
    }

    /**
     * Memeriksa apakah nominal lebih besar dari nol.
     */
    public static function isPositive(string|int $value): bool
    {
        return self::compare($value, '0.00') > 0;
    }
}
