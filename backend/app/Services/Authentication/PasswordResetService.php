<?php

declare(strict_types=1);

namespace App\Services\Authentication;

use App\Exceptions\Api\BusinessException;
use App\Mail\PasswordResetMail;
use App\Models\User;
use App\Services\Authentication\Contracts\PasswordResetServiceInterface;
use App\Services\User\UserIntegrityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

final class PasswordResetService implements PasswordResetServiceInterface
{
    private const RESET_TOKEN_TTL_MINUTES = 60;

    private const OTP_TTL_MINUTES = 10;

    private const OTP_MAX_ATTEMPTS = 5;

    private const OTP_RESEND_COOLDOWN_SECONDS = 60;

    private const OTP_MAX_RESEND_COUNT = 5;

    public function __construct(
        private readonly UserIntegrityService $userIntegrityService,
    ) {}

    public function requestReset(string $identifier, string $frontendOrigin): void
    {
        $user = User::query()
            ->where('email', $identifier)
            ->orWhere('nip', $identifier)
            ->first();

        /*
         * Jangan membocorkan apakah akun ditemukan.
         */
        if ($user === null) {
            return;
        }

        /*
         * Akun blocked/developer tetap tidak boleh digunakan
         * untuk reset password melalui flow user biasa.
         *
         * Namun response tetap generic.
         */
        if ($user->is_blocked || $user->is_developer) {
            return;
        }

        $now = now();

        /*
         * Rate limit resend.
         */
        if (
            $user->reset_password_otp_last_sent_at !== null
            && $user->reset_password_otp_last_sent_at->diffInSeconds($now) <
                self::OTP_RESEND_COOLDOWN_SECONDS
        ) {
            return;
        }

        if (
            $user->reset_password_otp_resend_count >=
            self::OTP_MAX_RESEND_COUNT
        ) {
            return;
        }

        $resetToken = Str::random(64);

        $otp = str_pad(
            (string) random_int(0, 999999),
            6,
            '0',
            STR_PAD_LEFT
        );

        DB::transaction(function () use (
            $user,
            $resetToken,
            $otp,
            $now
        ): void {
            $user->reset_password_token = hash(
                'sha256',
                $resetToken
            );

            $user->reset_password_expires_at = $now->copy()->addMinutes(
                self::RESET_TOKEN_TTL_MINUTES
            );

            $user->reset_password_otp = Hash::make($otp);

            $user->reset_password_otp_expires_at = $now->copy()->addMinutes(
                self::OTP_TTL_MINUTES
            );

            $user->reset_password_otp_attempts = 0;

            $user->reset_password_otp_resend_count++;

            $user->reset_password_otp_last_sent_at = $now;

            $user->save();
        });

        /*
         * OTP dan reset token hanya dikirim melalui email.
         * Tidak pernah dikembalikan melalui API response.
         */
        $resetUrl = rtrim($frontendOrigin, '/')
        .'/reset-password?reset_token='
        .urlencode($resetToken);

        Mail::to($user->email)
            ->queue(
                new PasswordResetMail(
                    $user,
                    $otp,
                    $resetUrl,
                )
            );
    }

    public function verifyOtp(
        string $resetToken,
        string $otp,
    ): array {
        $user = $this->findResetUser($resetToken);

        try {
            $this->validateOtp($user, $otp);
        } catch (BusinessException $exception) {
            if ($exception->errorCode() === 'RESET_OTP_INVALID') {
                $this->incrementOtpAttempt($user);
            }

            throw $exception;
        }

        return [
            'reset_token' => $resetToken,
        ];
    }

    public function resetPassword(
        string $resetToken,
        string $otp,
        string $newPassword,
    ): void {
        $user = $this->findResetUser($resetToken);
        try {
            $this->validateOtp($user, $otp);
        } catch (BusinessException $exception) {
            if ($exception->errorCode() === 'RESET_OTP_INVALID') {
                $this->incrementOtpAttempt($user);
            }

            throw $exception;
        }
        DB::transaction(function () use (
            $user,
            $newPassword
        ): void {
            if (Hash::check($newPassword, $user->password_hash)) {
                throw new BusinessException(
                    errorCode: 'PASSWORD_SAME_AS_CURRENT',
                    status: 422,
                    message: 'Password baru harus berbeda dengan password lama.'
                );
            }

            $user->password_hash = $newPassword;

            /*
             * Password berubah → ECRT wajib diperbarui.
             */
            $this->userIntegrityService->refresh($user);

            /*
             * Hapus seluruh credential reset setelah berhasil.
             */
            $user->reset_password_token = null;
            $user->reset_password_expires_at = null;
            $user->reset_password_otp = null;
            $user->reset_password_otp_expires_at = null;
            $user->reset_password_otp_attempts = 0;
            $user->reset_password_otp_resend_count = 0;
            $user->reset_password_otp_last_sent_at = null;
            $user->reset_password_device_fingerprint = null;

            $user->save();
        });
    }

    private function findResetUser(string $resetToken): User
    {
        $tokenHash = hash('sha256', $resetToken);

        $user = User::query()
            ->where('reset_password_token', $tokenHash)
            ->first();

        if ($user === null) {
            throw new BusinessException(
                errorCode: 'RESET_TOKEN_INVALID',
                status: 422,
                message: 'Reset password token tidak valid atau telah kedaluwarsa.'
            );
        }

        if (
            $user->reset_password_expires_at === null
            || $user->reset_password_expires_at->isPast()
        ) {
            throw new BusinessException(
                errorCode: 'RESET_TOKEN_EXPIRED',
                status: 422,
                message: 'Reset password token telah kedaluwarsa.'
            );
        }

        return $user;
    }

    private function validateOtp(
        User $user,
        string $otp,
    ): void {
        if (
            $user->reset_password_otp === null
            || $user->reset_password_otp_expires_at === null
        ) {
            throw new BusinessException(
                errorCode: 'RESET_OTP_INVALID',
                status: 422,
                message: 'OTP tidak valid.'
            );
        }

        if ($user->reset_password_otp_expires_at->isPast()) {
            throw new BusinessException(
                errorCode: 'RESET_OTP_EXPIRED',
                status: 422,
                message: 'OTP telah kedaluwarsa.'
            );
        }

        if (
            $user->reset_password_otp_attempts >=
            self::OTP_MAX_ATTEMPTS
        ) {
            throw new BusinessException(
                errorCode: 'RESET_OTP_ATTEMPTS_EXCEEDED',
                status: 422,
                message: 'Batas percobaan OTP telah tercapai.'
            );
        }

        if (! Hash::check($otp, $user->reset_password_otp)) {
            throw new BusinessException(
                errorCode: 'RESET_OTP_INVALID',
                status: 422,
                message: 'OTP tidak valid.'
            );
        }
    }

    private function incrementOtpAttempt(User $user): void
    {
        $user->increment('reset_password_otp_attempts');
    }
}
