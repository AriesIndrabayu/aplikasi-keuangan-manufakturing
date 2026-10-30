<?php

declare(strict_types=1);

namespace App\Services\Authentication\Contracts;

interface PasswordResetServiceInterface
{
    /**
     * Request a password reset transaction.
     *
     * The method must not reveal whether the identifier
     * belongs to an existing account.
     */
    public function requestReset(string $identifier, string $frontendOrigin): void;

    /**
     * Verify reset token and OTP.
     *
     * @return array{
     *     reset_token: string
     * }
     */
    public function verifyOtp(
        string $resetToken,
        string $otp,
    ): array;

    /**
     * Reset the user's password using a valid reset transaction.
     */
    public function resetPassword(
        string $resetToken,
        string $otp,
        string $newPassword,
    ): void;
}
