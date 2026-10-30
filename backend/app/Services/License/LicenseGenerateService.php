<?php

namespace App\Services\License;

use App\Models\LicenseKey;
use Illuminate\Support\Str;

class LicenseGenerateService
{
    public function __construct(
        private LicenseIntegrityService $licenseIntegrityService,
    ) {}

    /**
     * Generate and persist a new license key.
     *
     * The generated license follows the existing
     * license_key table / Final ERD baseline.
     */
    public function generate(
        string $companyName,
        string $typeSignature,
        string $expiredDate,
        bool $isTrial = false,
        ?string $bindDomain = null,
        ?string $bindIp = null,
    ): LicenseKey {
        $licenseKey = $this->generateLicenseKey($companyName);

        /*
        |--------------------------------------------------------------------------
        | Build License State
        |--------------------------------------------------------------------------
        */

        $license = new LicenseKey;

        $license->key = $licenseKey;
        $license->expired_date = $expiredDate;
        $license->type_signature = $typeSignature;
        $license->company_name = $companyName;
        $license->is_active = true;
        $license->is_trial = $isTrial;
        $license->bind_domain = $bindDomain;
        $license->bind_ip = $bindIp;

        /*
        |--------------------------------------------------------------------------
        | Generate Integrity
        |--------------------------------------------------------------------------
        |
        | ecrt must be generated from the complete license state
        | before the record is persisted because the database column
        | is NOT NULL.
        |
        */

        $license->ecrt = $this->licenseIntegrityService
            ->generate($license);

        /*
        |--------------------------------------------------------------------------
        | Persist
        |--------------------------------------------------------------------------
        */

        $license->save();

        return $license;
    }

    /**
     * Generate a unique license key.
     */
    private function generateLicenseKey(string $companyName): string
    {
        $prefix = $this->generateCompanyPrefix($companyName);

        do {
            $key = strtoupper(
                $prefix.'-'.Str::random(20)
            );
        } while (
            LicenseKey::query()
                ->where('key', $key)
                ->exists()
        );

        return $key;
    }

    /**
     * Generate a 3-letter company prefix.
     *
     * The legal entity prefix is ignored.
     * The prefix is built from the first letter of
     * the first three company-name words.
     */
    private function generateCompanyPrefix(string $companyName): string
    {
        $legalEntities = [
            'PT',
            'CV',
            'PO',
            'UD',
            'PD',
        ];

        $words = preg_split(
            '/\s+/',
            trim($companyName)
        );

        $words = array_values(array_filter(
            $words,
            fn ($word) => $word !== ''
        ));

        /*
        |--------------------------------------------------------------------------
        | Remove legal entity
        |--------------------------------------------------------------------------
        */

        if (
            isset($words[0])
            && in_array(
                strtoupper(rtrim($words[0], '.')),
                $legalEntities,
                true
            )
        ) {
            array_shift($words);
        }

        /*
        |--------------------------------------------------------------------------
        | Generate prefix from first letter of first 3 words
        |--------------------------------------------------------------------------
        */

        $prefix = '';

        foreach (array_slice($words, 0, 3) as $word) {
            $word = preg_replace(
                '/[^A-Za-z]/',
                '',
                $word
            );

            if ($word !== '') {
                $prefix .= strtoupper($word[0]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Fallback
        |--------------------------------------------------------------------------
        */

        return str_pad(
            substr($prefix, 0, 3),
            3,
            'X'
        );
    }
}
