<?php

namespace Database\Seeders;

use App\Models\DeveloperCredential;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DeveloperCredentialSeeder extends Seeder
{
    public function run(): void
    {
        DeveloperCredential::updateOrCreate(
            [
                'developer_key' => 'AJP-DEVELOPER-01',
            ],
            [
                'name' => 'AJP Developer',
                'password' => Hash::make(
                    env('DEVELOPER_BOOTSTRAP_PASSWORD', 'change-me')
                ),
                'developer_secret' => env(
                    'DEVELOPER_BOOTSTRAP_SECRET',
                    Str::random(64)
                ),
                'is_active' => true,
            ]
        );
    }
}
