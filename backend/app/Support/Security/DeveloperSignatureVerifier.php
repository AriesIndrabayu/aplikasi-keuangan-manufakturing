<?php

namespace App\Support\Security;

use App\Models\DeveloperCredential;
use Illuminate\Http\Request;
use InvalidArgumentException;

class DeveloperSignatureVerifier
{
    /**
     * Verify a developer-signed request.
     *
     * Verification order:
     * 1. Developer key
     * 2. Timestamp
     * 3. Nonce format
     * 4. Body hash
     * 5. Canonical request
     * 6. HMAC signature
     * 7. Nonce consumption / replay protection
     *
     * @throws InvalidArgumentException
     */
    public function verify(Request $request): void
    {
        $developerKey = trim(
            (string) $request->header('X-Developer-Key')
        );

        $timestamp = trim(
            (string) $request->header('X-Developer-Timestamp')
        );

        $nonce = trim(
            (string) $request->header('X-Developer-Nonce')
        );

        $bodyHash = trim(
            (string) $request->header('X-Developer-Body-Hash')
        );

        $signature = trim(
            (string) $request->header('X-Developer-Signature')
        );

        /*
        |--------------------------------------------------------------------------
        | Developer Key
        |--------------------------------------------------------------------------
        */

        if ($developerKey === '') {
            throw new InvalidArgumentException(
                'Developer key is required.'
            );
        }

        $credential = DeveloperCredential::query()
            ->where('developer_key', $developerKey)
            ->first();

        if (! $credential) {
            throw new InvalidArgumentException(
                'Developer key is invalid.'
            );
        }

        if (! $credential->is_active) {
            throw new InvalidArgumentException(
                'Developer credential is inactive.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Timestamp
        |--------------------------------------------------------------------------
        */

        $requestTime = DeveloperTimestamp::validate($timestamp);

        $canonicalTimestamp = (string) $requestTime->timestamp;

        /*
        |--------------------------------------------------------------------------
        | Nonce Format
        |--------------------------------------------------------------------------
        */

        if (! DeveloperNonce::isValid($nonce)) {
            throw new InvalidArgumentException(
                'Developer request nonce is invalid.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Body Hash
        |--------------------------------------------------------------------------
        */

        $rawBody = $request->getContent();

        if (! DeveloperBodyHash::verify(
            $rawBody,
            $bodyHash,
        )) {
            throw new InvalidArgumentException(
                'Developer body hash is invalid.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Canonical Request
        |--------------------------------------------------------------------------
        */

        $canonicalRequest = DeveloperCanonicalRequest::build(
            method: $request->method(),
            path: $request->getPathInfo(),
            timestamp: $canonicalTimestamp,
            nonce: $nonce,
            bodyHash: $bodyHash,
        );

        /*
        |--------------------------------------------------------------------------
        | HMAC-SHA256 Signature
        |--------------------------------------------------------------------------
        */

        $developerSecret = $credential->developer_secret;

        if (! DeveloperSignature::verify(
            $canonicalRequest,
            $developerSecret,
            $signature
        )) {
            throw new InvalidArgumentException(
                'Developer signature is invalid.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Replay Protection
        |--------------------------------------------------------------------------
        |
        | IMPORTANT:
        | Nonce is consumed only after every preceding verification succeeds.
        |
        */

        if (! DeveloperNonce::consume($nonce)) {
            throw new InvalidArgumentException(
                'Developer request nonce has already been used.'
            );
        }
    }
}
