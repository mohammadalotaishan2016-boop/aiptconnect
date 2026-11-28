<?php

namespace App\Http\Middleware;

use App\Models\ApiIntegration;
use App\Traits\ApiResponseTrait;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiIntegration
{
    use ApiResponseTrait;

    public function handle(
        Request $request,
        Closure $next
    ): Response {
        /*
        |--------------------------------------------------------------------------
        | 1. API Key
        |--------------------------------------------------------------------------
        */

        $apiKey = $request->header('X-API-KEY');

        if (!$apiKey) {
            return $this->unauthorizedResponse('API key is required.');
        }

        $integration = ApiIntegration::query()
            ->where('api_key', $apiKey)
            ->where('is_active', true)
            ->first();

        if (!$integration) {
            return $this->unauthorizedResponse('Invalid API key.');
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Timestamp
        |--------------------------------------------------------------------------
        */

        $timestamp = $request->header('X-TIMESTAMP');

        if (!$timestamp || !ctype_digit($timestamp)) {
            return $this->unauthorizedResponse('Valid timestamp is required.');
        }

        // Request must be within 5 minutes.
        if (abs(now()->timestamp - (int) $timestamp) > 120) {
            return $this->unauthorizedResponse('Request expired.');
        }

        /*
        |--------------------------------------------------------------------------
        | 3. Nonce
        |--------------------------------------------------------------------------
        */

        $nonce = $request->header('X-NONCE');

        if (!$nonce) {
            return $this->unauthorizedResponse('Nonce is required.');
        }

        /*
        |--------------------------------------------------------------------------
        | 4. Signature
        |--------------------------------------------------------------------------
        */

        $signature = $request->header('X-SIGNATURE');

        if (!$signature) {
            return $this->unauthorizedResponse('Signature is required.');
        }

        $bodyHash = hash(
            'sha256',
            $request->getContent()
        );

        $dataToSign = implode("\n", [
            $request->method(),
            '/' . ltrim($request->path(), '/'),
            $timestamp,
            $nonce,
            $bodyHash,
        ]);

        $signatureBytes = base64_decode($signature, true);

        $verified = $signatureBytes !== false
            ? openssl_verify(
                $dataToSign,
                $signatureBytes,
                $integration->public_key,
                OPENSSL_ALGO_SHA256
            )
            : 0;

        if ($verified !== 1) {
            return $this->unauthorizedResponse('Invalid signature.');
        }

        /*
        |--------------------------------------------------------------------------
        | 5. Nonce, after the signature is valid
        |--------------------------------------------------------------------------
        */

        $nonceKey = "api_nonce:{$integration->id}:{$nonce}";

        if (Cache::has($nonceKey)) {
            return $this->unauthorizedResponse('Request replay detected.');
        }

        /*
        |--------------------------------------------------------------------------
        | 6. Store nonce after successful verification
        |--------------------------------------------------------------------------
        */

        Cache::put(
            $nonceKey,
            true,
            now()->addMinutes(5)
        );

        /*
        |--------------------------------------------------------------------------
        | 7. Allowed IPs
        |--------------------------------------------------------------------------
        */

        $allowedIps = collect(
            preg_split('/[\s,]+/', (string) $integration->allowed_ips)
        )
            ->filter()
            ->values();

        if (
            $allowedIps->isNotEmpty() &&
            !$allowedIps->contains($request->ip())
        ) {
            return $this->forbiddenResponse('IP address is not allowed.');
        }

        /*
        |--------------------------------------------------------------------------
        | 8. Last used
        |--------------------------------------------------------------------------
        */

        $integration->update([
            'last_used_at' => now(),
        ]);

        /*
        |--------------------------------------------------------------------------
        | 9. Make integration available to controllers
        |--------------------------------------------------------------------------
        */

        $request->attributes->set(
            'apiIntegration',
            $integration
        );

        return $next($request);
    }
}