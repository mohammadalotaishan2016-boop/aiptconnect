<?php

namespace Modules\Litigation\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Litigation\Entities\LiClient;
use App\Models\Client;

class ClientSyncService
{
    /**
     * Map country ID from li_countries to countries table by name
     * 
     * @param int|null $liCountryId
     * @return int|null
     */
    private static function mapCountryId(?int $liCountryId): ?int
    {
        if (!$liCountryId) {
            return null;
        }
        
        // Get country name from li_countries
        $liCountry = DB::table('li_countries')->where('id', $liCountryId)->first();
        if (!$liCountry) {
            Log::warning("Country ID not found in li_countries", ['country_id' => $liCountryId]);
            return null;
        }
        
        // Find matching country in main countries table by name (case-insensitive)
        $country = DB::table('countries')
            ->whereRaw('LOWER(country_name) = LOWER(?)', [$liCountry->name])
            ->whereNull('deleted_at')
            ->first();
        
        if (!$country) {
            Log::warning("Country name not found in countries table", [
                'li_country_id' => $liCountryId,
                'country_name' => $liCountry->name
            ]);
            return null;
        }
        
        Log::info("Mapped country ID", [
            'li_country_id' => $liCountryId,
            'li_country_name' => $liCountry->name,
            'main_country_id' => $country->id,
            'main_country_name' => $country->country_name
        ]);
        
        return $country->id;
    }
    
    /**
     * Map country ID from countries to li_countries table by name
     * 
     * @param int|null $countryId
     * @return int|null
     */
    private static function mapCountryIdToLi(?int $countryId): ?int
    {
        if (!$countryId) {
            return null;
        }
        
        // Get country name from countries
        $country = DB::table('countries')->where('id', $countryId)->whereNull('deleted_at')->first();
        if (!$country) {
            Log::warning("Country ID not found in countries table", ['country_id' => $countryId]);
            return null;
        }
        
        // Find matching country in li_countries table by name (case-insensitive)
        $liCountry = DB::table('li_countries')
            ->whereRaw('LOWER(name) = LOWER(?)', [$country->country_name])
            ->first();
        
        if (!$liCountry) {
            Log::warning("Country name not found in li_countries table", [
                'main_country_id' => $countryId,
                'country_name' => $country->country_name
            ]);
            return null;
        }
        
        Log::info("Mapped country ID to li_countries", [
            'main_country_id' => $countryId,
            'main_country_name' => $country->country_name,
            'li_country_id' => $liCountry->id,
            'li_country_name' => $liCountry->name
        ]);
        
        return $liCountry->id;
    }
    
    /**
     * The email to store on a new li_clients row.
     * li_clients.email is unique (soft-deleted rows included), so when another client already has
     * this email the new client is saved without it instead of being attached to that other client.
     */
    private static function freeEmail(?string $email, string $clientName): ?string
    {
        if (!$email) {
            return null;
        }

        $owner = LiClient::withTrashed()->where('email', $email)->first();
        if ($owner) {
            Log::warning("Email already belongs to another li_client, new client saved without email", [
                'email' => $email,
                'owner_li_client_id' => $owner->id,
                'requested_client_name' => $clientName,
            ]);
            return null;
        }

        return $email;
    }

    /**
     * Sync client from li_clients to main clients table
     * Creates client in both tables if new, or updates existing
     * 
     * @param array $clientData client_name, email, li_country_id (an li_countries id), type_clients_id, associate_id, img_path
     * @param string $source Source of creation (e.g., 'litigation')
     * @return array ['main_client_id' => int, 'li_client_id' => int]
     */
    public static function syncClient(array $clientData, string $source = 'litigation'): array
    {
        // Check if we're already in a transaction - if so, don't start a new one
        $inTransaction = DB::transactionLevel() > 0;
        
        if (!$inTransaction) {
            DB::beginTransaction();
        }
        
        try {
            $mainClientId = null;
            $liClientId = null;
            
            // Check if client exists in main clients table by name only
            // Note: clients table does NOT have an email column
            $existingMainClient = Client::where('client_name', $clientData['client_name'])
                ->whereNull('deleted_at')
                ->first();
            
            // Check if client exists in li_clients table by name
            $existingLiClient = LiClient::where('client_name', $clientData['client_name'])
                ->whereNull('deleted_at')
                ->first();
            
            // Reuse an li_client found by email only when it is the same client (same name)
            if (!$existingLiClient && !empty($clientData['email'])) {
                $byEmail = LiClient::where('email', $clientData['email'])->first();
                if ($byEmail && strcasecmp(trim($byEmail->client_name), trim($clientData['client_name'])) === 0) {
                    $existingLiClient = $byEmail;
                }
            }
            
            // If client exists in main table, use it
            if ($existingMainClient) {
                $mainClientId = $existingMainClient->id;
                
                // Update logo if provided and current logo is empty
                if (isset($clientData['img_path']) && $clientData['img_path'] && empty($existingMainClient->img_path)) {
                    $existingMainClient->update(['img_path' => $clientData['img_path']]);
                    Log::info("Updated existing main client with logo", [
                        'main_client_id' => $mainClientId,
                        'img_path' => $clientData['img_path']
                    ]);
                }
                
                // If not in li_clients, create it
                if (!$existingLiClient) {
                    // li_country_id is already an li_countries id; without it, map the main client's country
                    $liCountryId = $clientData['li_country_id'] ?? self::mapCountryIdToLi($existingMainClient->country_id);

                    $liClient = LiClient::create([
                        'client_name' => $clientData['client_name'],
                        'email' => self::freeEmail($clientData['email'] ?? null, $clientData['client_name']),
                        'country_id' => $liCountryId,
                        'type_clients_id' => $clientData['type_clients_id'] ?? $existingMainClient->type_clients_id,
                        'added_by' => auth()->id(),
                    ]);
                    $liClientId = $liClient->id;

                    Log::info("Synced existing main client to li_clients", [
                        'main_client_id' => $mainClientId,
                        'li_client_id' => $liClientId,
                        'source' => $source
                    ]);
                } else {
                    $liClientId = $existingLiClient->id;
                }
            } 
            // If client exists only in li_clients, create in main table
            elseif ($existingLiClient) {
                $liClientId = $existingLiClient->id;
                
                // li_countries id -> countries id
                $mappedCountryId = self::mapCountryId($clientData['li_country_id'] ?? $existingLiClient->country_id);
                
                $mainClientCreateData = [
                    'client_name' => $clientData['client_name'],
                    'country_id' => $mappedCountryId,
                    'type_clients_id' => $clientData['type_clients_id'] ?? null,
                    'associate_id' => $clientData['associate_id'] ?? null,
                    'added_by' => auth()->id(),
                ];
                
                // Add client logo if provided
                if (isset($clientData['img_path']) && $clientData['img_path']) {
                    $mainClientCreateData['img_path'] = $clientData['img_path'];
                }
                
                $mainClient = Client::create($mainClientCreateData);
                $mainClientId = $mainClient->id;
                
                Log::info("Synced existing li_client to main clients", [
                    'main_client_id' => $mainClientId,
                    'li_client_id' => $liClientId,
                    'source' => $source
                ]);
            }
            // If client doesn't exist in either table, create in both
            else {
                // li_country_id is an li_countries id: map it for clients, store it as is in li_clients
                $liCountryId = $clientData['li_country_id'] ?? null;
                
                // Create in main clients table first
                // Note: clients table does NOT have an email column
                $mainClientData = [
                    'client_name' => $clientData['client_name'],
                    'country_id' => self::mapCountryId($liCountryId),
                    'type_clients_id' => $clientData['type_clients_id'] ?? null,
                    'associate_id' => $clientData['associate_id'] ?? null,
                    'added_by' => auth()->id(),
                ];
                
                // Add client logo if provided
                if (isset($clientData['img_path']) && $clientData['img_path']) {
                    $mainClientData['img_path'] = $clientData['img_path'];
                }
                
                $mainClient = Client::create($mainClientData);
                $mainClientId = $mainClient->id;
                
                $liClient = LiClient::create([
                    'client_name' => $clientData['client_name'],
                    'email' => self::freeEmail($clientData['email'] ?? null, $clientData['client_name']),
                    'country_id' => $liCountryId,
                    'type_clients_id' => $clientData['type_clients_id'] ?? null,
                    'added_by' => auth()->id(),
                ]);
                $liClientId = $liClient->id;
                
                Log::info("Created new client in both tables", [
                    'main_client_id' => $mainClientId,
                    'li_client_id' => $liClientId,
                    'source' => $source
                ]);
            }
            
            // Only commit if we started the transaction
            if (!$inTransaction) {
                DB::commit();
            }
            
            return [
                'main_client_id' => $mainClientId,
                'li_client_id' => $liClientId,
                'success' => true
            ];
            
        } catch (\Exception $e) {
            // Only rollback if we started the transaction
            if (!$inTransaction) {
                DB::rollBack();
            }
            Log::error("Failed to sync client", [
                'error' => $e->getMessage(),
                'client_data' => $clientData,
                'source' => $source
            ]);
            
            throw new \Exception("Failed to sync client: " . $e->getMessage());
        }
    }

    
    /**
     * Get client by name from either table
     * 
     * @param string $clientName
     * @return array|null
     */
    public static function findClientByName(string $clientName): ?array
    {
        $mainClient = Client::where('client_name', $clientName)
            ->whereNull('deleted_at')
            ->first();
        
        $liClient = LiClient::where('client_name', $clientName)
            ->whereNull('deleted_at')
            ->first();
        
        if ($mainClient || $liClient) {
            return [
                'main_client_id' => $mainClient?->id,
                'li_client_id' => $liClient?->id,
                'client_name' => $clientName,
            ];
        }
        
        return null;
    }
}

