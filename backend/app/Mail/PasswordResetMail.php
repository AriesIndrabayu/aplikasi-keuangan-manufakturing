<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

final class PasswordResetMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $otp,
        public string $resetUrl,
    ) {}

    public function build(): self
    {
        return $this
            ->subject('Reset Password - Sistem Monitoring Produksi')
            ->text('emails.password-reset');
    }
}
