<?php

namespace App\Services;

use App\Models\TrademarkChangeLog;
use App\Models\TradeMarkTicket;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Request;

class TrademarkChangeLogger
{
    /**
     * Trackable fields for trademark tickets
     */
    protected static $trackableFields = [
        'trademark_name',
        'client_id',
        'associate_id',
        'country_id',
        'methode_id',
        'procedure_id',
        'assigned_to',
        'applicant_id',
        'aiptref',
        'clientref',
        'class',
        'register_no',
        'filing_no',
        'filing_date',
        'renewal_date',
        'img_paths',
        'folder_path',
        'client_comments',
        'TKT_Type',
        'related_TKT'
    ];

    /**
     * Log all changes made to a trademark
     *
     * @param int $trademarkId
     * @param array $oldData
     * @param array $newData
     * @param string $action (created, updated, deleted, restored)
     * @param string|null $notes
     * @return void
     */
    public static function logChanges($trademarkId, $oldData, $newData, $action = 'updated', $notes = null)
    {
        $changedFields = [];
        $changes = [];

        // Collect all IDs that need to be looked up (batch query optimization)
        $idsToLookup = [
            'client_ids' => [],
            'associate_ids' => [],
            'country_ids' => [],
            'methode_ids' => [],
            'procedure_ids' => [],
            'user_ids' => [],
            'applicant_ids' => []
        ];

        // Detect all changed fields and collect IDs for batch lookup
        foreach (self::$trackableFields as $field) {
            $oldValue = $oldData[$field] ?? null;
            $newValue = $newData[$field] ?? null;

            // Check if the value has actually changed
            if ($oldValue != $newValue) {
                $changedFields[] = $field;
                
                // Collect IDs for batch lookup
                if ($field === 'client_id' && $oldValue) $idsToLookup['client_ids'][] = $oldValue;
                if ($field === 'client_id' && $newValue) $idsToLookup['client_ids'][] = $newValue;
                if ($field === 'associate_id' && $oldValue) $idsToLookup['associate_ids'][] = $oldValue;
                if ($field === 'associate_id' && $newValue) $idsToLookup['associate_ids'][] = $newValue;
                if ($field === 'country_id' && $oldValue) $idsToLookup['country_ids'][] = $oldValue;
                if ($field === 'country_id' && $newValue) $idsToLookup['country_ids'][] = $newValue;
                if ($field === 'methode_id' && $oldValue) $idsToLookup['methode_ids'][] = $oldValue;
                if ($field === 'methode_id' && $newValue) $idsToLookup['methode_ids'][] = $newValue;
                if ($field === 'procedure_id' && $oldValue) $idsToLookup['procedure_ids'][] = $oldValue;
                if ($field === 'procedure_id' && $newValue) $idsToLookup['procedure_ids'][] = $newValue;
                if ($field === 'assigned_to' && $oldValue) $idsToLookup['user_ids'][] = $oldValue;
                if ($field === 'assigned_to' && $newValue) $idsToLookup['user_ids'][] = $newValue;
                if ($field === 'applicant_id' && $oldValue) $idsToLookup['applicant_ids'][] = $oldValue;
                if ($field === 'applicant_id' && $newValue) $idsToLookup['applicant_ids'][] = $newValue;
            }
        }

        // Batch fetch all related data in single queries (reduces connection usage)
        $lookupCache = self::batchFetchLookups($idsToLookup);

        // Format values using cached lookups
        foreach ($changedFields as $field) {
            $oldValue = $oldData[$field] ?? null;
            $newValue = $newData[$field] ?? null;
            
            $changes[] = [
                'field_name' => $field,
                'old_value' => self::formatValueWithCache($field, $oldValue, $lookupCache),
                'new_value' => self::formatValueWithCache($field, $newValue, $lookupCache),
            ];
        }

        // If there are changes, create a comprehensive log entry
        if (!empty($changedFields) || $action !== 'updated') {
            try {
                self::createLogEntry([
                    'trademark_id' => $trademarkId,
                    'action' => $action,
                    'old_values_json' => $oldData,
                    'new_values_json' => $newData,
                    'changed_fields' => $changedFields,
                    'old_methode_id' => $oldData['methode_id'] ?? null,
                    'new_methode_id' => $newData['methode_id'] ?? null,
                    'old_procedure_id' => $oldData['procedure_id'] ?? null,
                    'new_procedure_id' => $newData['procedure_id'] ?? null,
                    'changed_by' => Auth::id() ?? 1,
                    'ip_address' => Request::ip(),
                    'user_agent' => Request::userAgent(),
                    'notes' => $notes
                ]);

                // Create individual log entries for each changed field (for detailed tracking)
                // Limit to prevent too many inserts
                $maxIndividualLogs = 10;
                $changesToLog = array_slice($changes, 0, $maxIndividualLogs);
                
                foreach ($changesToLog as $change) {
                    // methode_id / procedure_id are logged via logStatusChange / logProcedureChange
                    // (those include effective_at). Writing them here duplicates Actions Timeline rows.
                    if (in_array($change['field_name'], ['methode_id', 'procedure_id'], true)) {
                        continue;
                    }

                    self::createLogEntry([
                        'trademark_id' => $trademarkId,
                        'field_name' => $change['field_name'],
                        'old_value' => $change['old_value'],
                        'new_value' => $change['new_value'],
                        'action' => 'updated',
                        'changed_by' => Auth::id() ?? 1,
                        'ip_address' => Request::ip(),
                        'user_agent' => Request::userAgent(),
                    ]);
                }
            } catch (\Exception $e) {
                // Log error but don't fail the update
                \Log::error('Failed to create trademark change log entries: ' . $e->getMessage(), [
                    'trademark_id' => $trademarkId,
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Log a trademark creation
     *
     * @param int $trademarkId
     * @param array $data
     * @return void
     */
    public static function logCreation($trademarkId, $data)
    {
        self::createLogEntry([
            'trademark_id' => $trademarkId,
            'action' => 'created',
            'new_values_json' => $data,
            'changed_by' => Auth::id() ?? 1,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'notes' => 'Trademark ticket created'
        ]);
    }

    /**
     * Log a trademark deletion
     *
     * @param int $trademarkId
     * @param array $data
     * @return void
     */
    public static function logDeletion($trademarkId, $data)
    {
        self::createLogEntry([
            'trademark_id' => $trademarkId,
            'action' => 'deleted',
            'old_values_json' => $data,
            'changed_by' => Auth::id() ?? 1,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'notes' => 'Trademark ticket deleted'
        ]);
    }

    /**
     * Log a status change specifically
     *
     * @param int $trademarkId
     * @param int $oldMethodeId
     * @param int $newMethodeId
     * @param string|null $reason
     * @return void
     */
    public static function logStatusChange($trademarkId, $oldMethodeId, $newMethodeId, $reason = null, $effectiveAt = null)
    {
        $oldMethodeName = self::getMethodeName($oldMethodeId);
        $newMethodeName = self::getMethodeName($newMethodeId);

        self::createLogEntry([
            'trademark_id' => $trademarkId,
            'field_name' => 'methode_id',
            'old_value' => $oldMethodeName,
            'new_value' => $newMethodeName,
            'old_methode_id' => $oldMethodeId,
            'new_methode_id' => $newMethodeId,
            'action' => 'updated',
            'effective_at' => $effectiveAt,
            'change_reason' => $reason,
            'changed_by' => Auth::id() ?? 1,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'notes' => 'Status changed from ' . $oldMethodeName . ' to ' . $newMethodeName
        ]);
    }

    /**
     * Log a procedure change specifically
     *
     * @param int $trademarkId
     * @param int $oldProcedureId
     * @param int $newProcedureId
     * @param string|null $reason
     * @return void
     */
    public static function logProcedureChange($trademarkId, $oldProcedureId, $newProcedureId, $reason = null, $effectiveAt = null)
    {
        $oldProcedureName = self::getProcedureName($oldProcedureId);
        $newProcedureName = self::getProcedureName($newProcedureId);

        self::createLogEntry([
            'trademark_id' => $trademarkId,
            'field_name' => 'procedure_id',
            'old_value' => $oldProcedureName,
            'new_value' => $newProcedureName,
            'old_procedure_id' => $oldProcedureId,
            'new_procedure_id' => $newProcedureId,
            'action' => 'updated',
            'effective_at' => $effectiveAt,
            'change_reason' => $reason,
            'changed_by' => Auth::id() ?? 1,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'notes' => 'Procedure changed from ' . $oldProcedureName . ' to ' . $newProcedureName
        ]);
    }

    /**
     * Create a log entry in the database
     *
     * @param array $data
     * @return void
     */
    protected static function createLogEntry($data)
    {
        try {
            TrademarkChangeLog::create($data);
        } catch (\Exception $e) {
            \Log::error('Failed to create trademark change log: ' . $e->getMessage(), [
                'data' => $data,
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    /**
     * Batch fetch all lookup data to reduce database queries
     *
     * @param array $idsToLookup
     * @return array
     */
    protected static function batchFetchLookups($idsToLookup)
    {
        $cache = [
            'clients' => [],
            'associates' => [],
            'countries' => [],
            'methodes' => [],
            'procedures' => [],
            'users' => [],
            'applicants' => []
        ];

        try {
            // Batch fetch clients
            if (!empty($idsToLookup['client_ids'])) {
                $clients = DB::table('clients')
                    ->whereIn('id', array_unique($idsToLookup['client_ids']))
                    ->get(['id', 'client_name']);
                foreach ($clients as $client) {
                    $cache['clients'][$client->id] = $client->client_name;
                }
            }

            // Batch fetch associates
            if (!empty($idsToLookup['associate_ids'])) {
                $associates = DB::table('associates')
                    ->whereIn('id', array_unique($idsToLookup['associate_ids']))
                    ->get(['id', 'associate_name']);
                foreach ($associates as $associate) {
                    $cache['associates'][$associate->id] = $associate->associate_name;
                }
            }

            // Batch fetch countries
            if (!empty($idsToLookup['country_ids'])) {
                $countries = DB::table('countries')
                    ->whereIn('id', array_unique($idsToLookup['country_ids']))
                    ->get(['id', 'country_name']);
                foreach ($countries as $country) {
                    $cache['countries'][$country->id] = $country->country_name;
                }
            }

            // Batch fetch methodes
            if (!empty($idsToLookup['methode_ids'])) {
                $methodes = DB::table('methodes')
                    ->whereIn('id', array_unique($idsToLookup['methode_ids']))
                    ->get(['id', '_methode_name']);
                foreach ($methodes as $methode) {
                    $cache['methodes'][$methode->id] = $methode->_methode_name;
                }
            }

            // Batch fetch procedures
            if (!empty($idsToLookup['procedure_ids'])) {
                $procedures = DB::table('procedures')
                    ->whereIn('id', array_unique($idsToLookup['procedure_ids']))
                    ->get(['id', 'procedure_name']);
                foreach ($procedures as $procedure) {
                    $cache['procedures'][$procedure->id] = $procedure->procedure_name;
                }
            }

            // Batch fetch users
            if (!empty($idsToLookup['user_ids'])) {
                $users = DB::table('users')
                    ->whereIn('id', array_unique($idsToLookup['user_ids']))
                    ->get(['id', 'name']);
                foreach ($users as $user) {
                    $cache['users'][$user->id] = $user->name;
                }
            }

            // Batch fetch applicants
            if (!empty($idsToLookup['applicant_ids'])) {
                $applicants = DB::table('applicants')
                    ->whereIn('id', array_unique($idsToLookup['applicant_ids']))
                    ->get(['id', 'name']);
                foreach ($applicants as $applicant) {
                    $cache['applicants'][$applicant->id] = $applicant->name;
                }
            }
        } catch (\Exception $e) {
            \Log::error('Failed to batch fetch lookup data: ' . $e->getMessage());
        }

        return $cache;
    }

    /**
     * Format value for display using cached lookups
     *
     * @param string $field
     * @param mixed $value
     * @param array $lookupCache
     * @return string|null
     */
    protected static function formatValueWithCache($field, $value, $lookupCache = [])
    {
        if (is_null($value)) {
            return null;
        }

        // Handle ID fields - use cached lookups
        switch ($field) {
            case 'client_id':
                return $lookupCache['clients'][$value] ?? "Client #$value";
            case 'associate_id':
                return $lookupCache['associates'][$value] ?? "Associate #$value";
            case 'country_id':
                return $lookupCache['countries'][$value] ?? "Country #$value";
            case 'methode_id':
                return $lookupCache['methodes'][$value] ?? "Status #$value";
            case 'procedure_id':
                return $lookupCache['procedures'][$value] ?? "Procedure #$value";
            case 'assigned_to':
                return $lookupCache['users'][$value] ?? "User #$value";
            case 'applicant_id':
                return $lookupCache['applicants'][$value] ?? "Applicant #$value";
            case 'filing_date':
            case 'renewal_date':
                return $value ? date('Y-m-d', strtotime($value)) : null;
            default:
                return (string) $value;
        }
    }

    /**
     * Format value for display (legacy method - uses individual queries)
     *
     * @param string $field
     * @param mixed $value
     * @return string|null
     */
    protected static function formatValue($field, $value)
    {
        if (is_null($value)) {
            return null;
        }

        // Handle ID fields - get the related name
        switch ($field) {
            case 'client_id':
                return self::getClientName($value);
            case 'associate_id':
                return self::getAssociateName($value);
            case 'country_id':
                return self::getCountryName($value);
            case 'methode_id':
                return self::getMethodeName($value);
            case 'procedure_id':
                return self::getProcedureName($value);
            case 'assigned_to':
                return self::getUserName($value);
            case 'applicant_id':
                return self::getApplicantName($value);
            case 'filing_date':
            case 'renewal_date':
                return $value ? date('Y-m-d', strtotime($value)) : null;
            default:
                return (string) $value;
        }
    }

    /**
     * Get client name by ID
     */
    protected static function getClientName($id)
    {
        $client = DB::table('clients')->where('id', $id)->first();
        return $client ? $client->client_name : "Client #$id";
    }

    /**
     * Get associate name by ID
     */
    protected static function getAssociateName($id)
    {
        $associate = DB::table('associates')->where('id', $id)->first();
        return $associate ? $associate->associate_name : "Associate #$id";
    }

    /**
     * Get country name by ID
     */
    protected static function getCountryName($id)
    {
        $country = DB::table('countries')->where('id', $id)->first();
        return $country ? $country->country_name : "Country #$id";
    }

    /**
     * Get methode name by ID
     */
    protected static function getMethodeName($id)
    {
        $methode = DB::table('methodes')->where('id', $id)->first();
        return $methode ? $methode->_methode_name : "Status #$id";
    }

    /**
     * Get procedure name by ID
     */
    protected static function getProcedureName($id)
    {
        $procedure = DB::table('procedures')->where('id', $id)->first();
        return $procedure ? $procedure->procedure_name : "Procedure #$id";
    }

    /**
     * Get user name by ID
     */
    protected static function getUserName($id)
    {
        $user = DB::table('users')->where('id', $id)->first();
        return $user ? $user->name : "User #$id";
    }

    /**
     * Get applicant name by ID
     */
    protected static function getApplicantName($id)
    {
        $applicant = DB::table('applicants')->where('id', $id)->first();
        return $applicant ? $applicant->name : "Applicant #$id";
    }

    /**
     * Get change summary for display
     *
     * @param int $trademarkId
     * @param int $limit
     * @return \Illuminate\Support\Collection
     */
    public static function getChangeSummary($trademarkId, $limit = 50)
    {
        return TrademarkChangeLog::where('trademark_id', $trademarkId)
            ->with('changedBy')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }
}

