<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class SuperAdminWelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $password,
    ) {}

    public function build(): self
    {
        return $this
            ->subject('Akun Super Admin - Sistem Monitoring Produksi')
            ->text('emails.super-admin-welcome');
    }
}
