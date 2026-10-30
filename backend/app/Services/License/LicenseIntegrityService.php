<?php

namespace App\Services\License;

use App\Models\LicenseKey;

class LicenseIntegrityService
{
    /**
     * Generate license integrity value.
     *
     * The integrity hash represents the complete license state.
     */
    public function generate(LicenseKey $license): string
    {
        return hash(
            'sha256',
            implode('|', [
                $license->key,
                $license->expired_date?->format('Y-m-d'),
                $license->type_signature,
                $license->company_name,
                $this->normalizeBoolean($license->is_active),
                $this->normalizeBoolean($license->is_trial),
                $license->bind_domain ?? '',
                $license->bind_ip ?? '',
            ])
        );
    }

    /**
     * Refresh and persist the license integrity value.
     */
    public function refresh(LicenseKey $license): LicenseKey
    {
        $license->ecrt = $this->generate($license);

        $license->save();

        return $license->refresh();
    }

    /**
     * Verify the stored license integrity value.
     */
    public function verify(LicenseKey $license): bool
    {
        return hash_equals(
            (string) $license->ecrt,
            $this->generate($license),
        );
    }

    /**
     * Normalize boolean values for deterministic hashing.
     */
    private function normalizeBoolean(bool $value): string
    {
        return $value ? '1' : '0';
    }
}
