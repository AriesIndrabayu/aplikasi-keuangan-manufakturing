<?php

declare(strict_types=1);

namespace App\Services\Dashboard\Contracts;

use App\Models\User;

interface DashboardServiceInterface
{
    /**
     * Mengambil ringkasan data Dashboard sesuai permission pengguna.
     *
     * @param User $user
     * @param array{
     *     date_from: string,
     *     date_to: string,
     *     as_of_date?: string
     * } $filters
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(
        User $user,
        array $filters
    ): array;
}
