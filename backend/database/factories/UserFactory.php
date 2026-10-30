<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nip' => fake()->optional()->numerify('################'),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),

            'password_hash' => static::$password ??= Hash::make('password'),

            'is_developer' => false,

            'last_login_at' => null,
            'last_failed_login_at' => null,
            'failed_login_attempts' => 0,

            'is_blocked' => false,
            'blocked_until' => null,

            'remember_token' => Str::random(10),
            'last_token_refresh_at' => null,

            /*
             * ECRT akan dihasilkan oleh UserIntegrityService.
             * Factory tidak membuat signature secara langsung.
             */
            'ecrt' => '',

            'developer_seed' => null,

            'reset_password_token' => null,
            'reset_password_expires_at' => null,
            'reset_password_otp' => null,
            'reset_password_otp_expires_at' => null,
            'reset_password_otp_attempts' => 0,
            'reset_password_otp_resend_count' => 0,
            'reset_password_otp_last_sent_at' => null,
            'reset_password_device_fingerprint' => null,
        ];
    }

    /**
     * Indicate that the user is a developer.
     */
    public function developer(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_developer' => true,
        ]);
    }

    /**
     * Indicate that the user is blocked.
     */
    public function blocked(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_blocked' => true,
            'blocked_until' => now()->addHour(),
        ]);
    }
}
