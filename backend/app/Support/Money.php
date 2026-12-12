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

    /**
     * Mengalikan quantity dengan unit price dan membulatkan
     * hasil ke dua angka desimal menggunakan half-up rounding.
     *
     * Perhitungan dilakukan menggunakan BCMath tanpa float.
     */
    public static function multiply(
        string|int $quantity,
        string|int $unitPrice
    ): string {
        $quantity = trim((string) $quantity);
        $unitPrice = self::normalize($unitPrice);

        if (! preg_match('/^\d{1,14}(?:\.\d{1,4})?$/', $quantity)) {
            throw new InvalidArgumentException(
                'Format quantity tidak valid.'
            );
        }

        $rawAmount = bcmul($quantity, $unitPrice, 6);

        // Konversi ke satuan sen.
        $cents = bcmul($rawAmount, '100', 4);

        // Ambil bagian integer dan pecahan.
        $wholeCents = bcdiv($cents, '1', 0);
        $fraction = bcsub($cents, $wholeCents, 4);

        // Pembulatan half-up.
        if (bccomp($fraction, '0.5', 4) >= 0) {
            $wholeCents = bcadd($wholeCents, '1', 0);
        }

        return bcdiv($wholeCents, '100', 2);
    }
}
