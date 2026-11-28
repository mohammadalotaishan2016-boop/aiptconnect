<?php

namespace Modules\Accounting\Services;

use Modules\Accounting\Entities\Client;
use Modules\Accounting\Entities\OfficialFee;
use Modules\Accounting\Entities\ServiceFee;
use Carbon\Carbon;

/**
 * Resolves official fees (acc_official_fees) and attorney fees (acc_service_fees) by client's country and client type.
 * Fallback order: exact match → same country/any type → global for type → global default.
 */
class FeeResolutionService
{
    /**
     * Get the applicable fee for a client and service (e.g. for invoice line).
     *
     * @param int|Client $client Client ID or Client model (must have country_id, client_type)
     * @param int $serviceId acc_services.id
     * @param string|null $date Date for effective_from/effective_to (default: today)
     * @return ServiceFee|null
     */
    public function resolveForClient($client, int $serviceId, ?string $date = null): ?ServiceFee
    {
        $client = $client instanceof Client ? $client : Client::find($client);
        if (!$client) {
            return null;
        }

        $date = $date ? Carbon::parse($date) : now();
        $query = ServiceFee::where('acc_services_id', $serviceId)->effectiveOn($date);

        // 0) Client-specific fee (takes precedence when set)
        $clientFee = (clone $query)->where('client_id', $client->id)->first();
        if ($clientFee) {
            return $clientFee;
        }

        $countryId = $client->country_id;
        $clientType = $client->client_type ?? 'corporate';
        if (!\Modules\Accounting\Enums\ClientType::isValid($clientType)) {
            $clientType = 'corporate';
        }

        return $this->resolve($serviceId, $countryId, $clientType, $date);
    }

    /**
     * Resolve fee by service, country and client type.
     *
     * @param int $serviceId
     * @param int|null $countryId null = use only global (country-agnostic) rows
     * @param string $clientType corporate|individual|other
     * @param string|null $date
     * @return ServiceFee|null
     */
    public function resolve(int $serviceId, ?int $countryId, string $clientType = 'corporate', ?string $date = null): ?ServiceFee
    {
        $date = $date ? Carbon::parse($date) : now();

        $query = ServiceFee::where('acc_services_id', $serviceId)
            ->whereNull('client_id')
            ->effectiveOn($date);

        // 1) Exact: same country + same client type
        if ($countryId) {
            $fee = (clone $query)->where('country_id', $countryId)->where('client_type', $clientType)->first();
            if ($fee) {
                return $fee;
            }
        }

        // 2) Same country, any client type (first by client_type order)
        if ($countryId) {
            $fee = (clone $query)->where('country_id', $countryId)->orderByRaw("client_type = ? DESC", [$clientType])->first();
            if ($fee) {
                return $fee;
            }
        }

        // 3) Global (no country): same client type
        $fee = (clone $query)->whereNull('country_id')->where('client_type', $clientType)->first();
        if ($fee) {
            return $fee;
        }

        // 4) Global: any client type
        $fee = (clone $query)->whereNull('country_id')->orderByRaw("client_type = ? DESC", [$clientType])->first();
        if ($fee) {
            return $fee;
        }

        // 5) Marked as default for this service
        $fee = (clone $query)->where('is_default', true)->first();
        if ($fee) {
            return $fee;
        }

        return null;
    }

    /**
     * Resolve official fee (same fallback logic as attorney, but from acc_official_fees).
     */
    public function resolveOfficialForClient($client, int $serviceId, ?string $date = null): ?OfficialFee
    {
        $client = $client instanceof Client ? $client : Client::find($client);
        if (!$client) {
            return null;
        }
        $countryId = $client->country_id;
        $clientType = $client->client_type ?? 'corporate';
        if (!\Modules\Accounting\Enums\ClientType::isValid($clientType)) {
            $clientType = 'corporate';
        }
        $date = $date ? Carbon::parse($date) : now();
        $query = OfficialFee::where('acc_services_id', $serviceId)->effectiveOn($date);
        if ($countryId) {
            $fee = (clone $query)->where('country_id', $countryId)->where('client_type', $clientType)->first();
            if ($fee) return $fee;
            $fee = (clone $query)->where('country_id', $countryId)->orderByRaw("client_type = ? DESC", [$clientType])->first();
            if ($fee) return $fee;
        }
        $fee = (clone $query)->whereNull('country_id')->where('client_type', $clientType)->first();
        if ($fee) return $fee;
        $fee = (clone $query)->whereNull('country_id')->orderByRaw("client_type = ? DESC", [$clientType])->first();
        if ($fee) return $fee;
        $fee = (clone $query)->where('is_default', true)->first();
        return $fee;
    }

    /**
     * Get both official and attorney fee amounts for API/form (invoice create-with-items).
     *
     * @param int|Client $client
     * @param int $serviceId
     * @param string|null $date
     * @return array{official_fee: float, attorney_fee: float, currency: string}
     */
    public function getAmountsForClient($client, int $serviceId, ?string $date = null): array
    {
        $official = $this->resolveOfficialForClient($client, $serviceId, $date);
        $attorney = $this->resolveForClient($client, $serviceId, $date);
        $currency = $attorney?->currency ?? $official?->currency ?? 'USD';
        return [
            'official_fee' => $official ? (float) $official->fee : 0.0,
            'attorney_fee' => $attorney ? (float) $attorney->attorney_fee : 0.0,
            'currency' => $currency,
            'service_fee_id' => $attorney?->id,
        ];
    }
}
