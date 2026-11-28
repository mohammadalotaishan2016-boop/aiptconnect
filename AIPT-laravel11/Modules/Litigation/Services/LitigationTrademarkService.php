<?php

namespace Modules\Litigation\Services;

use App\Traits\LogsErrors;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Creates a trademark from a litigation case: client sync, id mapping, trademark insert, logo, opponent trademark and
 * the li_cases_ids link. Used by CasesController::store() (case form) and CasesController::createTrademark() (AJAX modal).
 * $data uses the modal's field names, see CaseTrademarkRequest::fields().
 */
class LitigationTrademarkService
{
    use LogsErrors;

    /**
     * Case form. Runs inside store()'s transaction: any exception rolls the whole case back there.
     *
     * @return array trademark_id, li_client_id, opponent_trademark_id
     */
    public function storeForCase(array $data, array $files, $caseId, $user): array
    {
        $result = $this->create($data, $files, $caseId, $user, true);

        Log::info('Trademark stored from main form submission', [
            'trademark_id' => $result['trademark_id'],
            'case_id' => $caseId,
            'li_client_id' => $result['li_client_id'],
            'opponent_trademark_id' => $result['opponent_trademark_id'],
            'user' => $user->name
        ]);

        return $result;
    }

    /**
     * AJAX modal. Has its own transaction, and the case may not exist yet ($caseId empty).
     *
     * @return array success, then trademark_id and case_id, or status and message
     */
    public function createTrademark(array $data, array $files, $caseId, $caseAiptref, $user): array
    {
        try {
            DB::beginTransaction();

            // link by case_id only: an AIPT ref is not a reliable key
            $caseId = $caseId ?: null;

            $result = $this->create($data, $files, $caseId, $user, false);

            if (!$caseId) {
                // Case doesn't exist yet - will be linked when case is created
                Log::warning('Trademark created but case not found - could not link', [
                    'trademark_id' => $result['trademark_id'],
                    'case_aiptref' => $caseAiptref,
                    'user' => $user->name
                ]);
            }

            DB::commit();

            Log::info('Trademark created from litigation case', [
                'trademark_id' => $result['trademark_id'],
                'case_id' => $caseId,
                'case_aiptref' => $caseAiptref,
                'user' => $user->name
            ]);

            return ['success' => true, 'trademark_id' => $result['trademark_id'], 'case_id' => $caseId];
        } catch (\DomainException $e) {
            DB::rollBack();
            return ['success' => false, 'status' => 400, 'message' => $e->getMessage()];
        } catch (\Exception $e) {
            DB::rollBack();
            $ref = $this->logError($e, 'Failed to create trademark from case', [
                'trace' => $e->getTraceAsString()
            ]);

            return [
                'success' => false,
                'status' => 500,
                'message' => "Failed to create trademark. Please try again or contact support (ref: $ref)."
            ];
        }
    }

    /**
     * Insert a li_cases_ids link after an existence check. A parallel request can still win the race,
     * in which case the unique(case_id, id_tkt, type) index rejects ours and the link already exists.
     *
     * @return bool false when the link already existed
     */
    public function insertCaseLink(array $link): bool
    {
        try {
            DB::table('li_cases_ids')->insert($link);
        } catch (QueryException $e) {
            if (!$this->isDuplicateKey($e)) {
                throw $e;
            }
            return false;
        }

        return true;
    }

    /**
     * The one implementation. $fromCaseForm keeps the two flows' differences: the case form also sets updated_at on the
     * opponent trademark and the link, and moves an existing opponent trademark to the case.
     *
     * @throws \DomainException when the client cannot be resolved
     */
    private function create(array $data, array $files, $caseId, $user, bool $fromCaseForm): array
    {
        // Handle client creation/syncing
        $clientId = null;
        $liClientId = null; // Store li_client_id for case update
        if (($data['create_new_client'] ?? null) == '1') {
            $clientLogoPath = null;

            // Handle client logo upload if new client is being created
            if ($files['client_logo'] ?? null) {
                $file = $files['client_logo'];
                $extension = $file->guessExtension();
                // Use same naming convention as ClientsController
                $filename = uniqid() . date('YmdHis') . '.' . $extension;

                // Move to public/clientimages (same path as ClientsController uses)
                // Note: ClientsController uses relative path 'public/clientimages' with move()
                $file->move('public/clientimages', $filename);
                $clientLogoPath = $filename;
            }

            $clientData = [
                'client_name' => $data['new_client_name'] ?? null,
                'email' => $data['new_client_email'] ?? null,
                'li_country_id' => ($data['new_client_country_id'] ?? null) ? (int) $data['new_client_country_id'] : null,
                'type_clients_id' => $data['new_client_type_id'] ?? null,
                'img_path' => $clientLogoPath, // Client logo path
            ];

            $syncResult = ClientSyncService::syncClient($clientData, 'litigation-trademark');
            $clientId = $syncResult['main_client_id'];
            $liClientId = $syncResult['li_client_id'] ?? null;
        } else {
            $liClient = DB::table('li_clients')->where('id', $data['existing_client_id'] ?? null)->first();
            if (!$liClient) {
                throw new \DomainException('Selected client not found');
            }

            $liClientId = $liClient->id; // Store the li_client_id
            $clientData = [
                'client_name' => $liClient->client_name,
                'email' => $liClient->email ?? null,
                'li_country_id' => $liClient->country_id ?? null,
                'type_clients_id' => $liClient->type_clients_id ?? null,
            ];

            $syncResult = ClientSyncService::syncClient($clientData, 'litigation-trademark-existing');
            $clientId = $syncResult['main_client_id'];
            // Ensure liClientId is set (might be different if synced)
            if (isset($syncResult['li_client_id'])) {
                $liClientId = $syncResult['li_client_id'];
            }
        }

        if (!$clientId) {
            throw new \DomainException('Failed to resolve client ID');
        }

        // Map IDs from li_ tables to main tables
        $countryId = null;
        if ($data['trademark_country_id'] ?? null) {
            $liCountry = DB::table('li_countries')->where('id', $data['trademark_country_id'])->first();
            if ($liCountry) {
                $country = DB::table('countries')
                    ->where('country_name', $liCountry->name)
                    ->whereNull('deleted_at')
                    ->first();
                if ($country) {
                    $countryId = $country->id;
                }
            }
        }

        $associateId = null;
        if ($data['trademark_associate_id'] ?? null) {
            $liAssociate = DB::table('li_associates')->where('id', $data['trademark_associate_id'])->first();
            if ($liAssociate) {
                $associate = DB::table('associates')
                    ->where('associate_name', $liAssociate->associate_name)
                    ->whereNull('deleted_at')
                    ->first();
                if ($associate) {
                    $associateId = $associate->id;
                }
            }
        }

        $methodeId = null;
        if ($data['trademark_methode_id'] ?? null) {
            $liMethode = DB::table('li_methodes')->where('id', $data['trademark_methode_id'])->first();
            if ($liMethode) {
                $methode = DB::table('methodes')
                    ->where('_methode_name', $liMethode->_methode_name)
                    ->whereNull('deleted_at')
                    ->first();
                if ($methode) {
                    $methodeId = $methode->id;
                }
            }
        }

        $procedureId = null;
        if ($data['trademark_procedure_id'] ?? null) {
            $liProcedure = DB::table('li_procedures')->where('id', $data['trademark_procedure_id'])->first();
            if ($liProcedure) {
                $procedure = DB::table('procedures')
                    ->where('procedure_name', $liProcedure->procedure_name)
                    ->whereNull('deleted_at')
                    ->first();
                if ($procedure) {
                    $procedureId = $procedure->id;
                }
            }
        }

        // Create trademark (auto-approved — no manager verification required)
        $trademarkId = DB::table('trade_mark_tickets')->insertGetId(array_merge([
            'aiptref' => $data['trademark_aiptref'] ?? null,
            'clientref' => $data['trademark_clientref'] ?? '',
            'trademark_name' => $data['trademark_name'] ?? null,
            'client_id' => $clientId,
            'added_by' => $user->id,
            'assigned_to' => $data['trademark_assigned_to'] ?? $user->id,
            'associate_id' => $associateId,
            'procedure_id' => $procedureId,
            'country_id' => $countryId,
            'methode_id' => $methodeId,
            'filing_no' => $data['trademark_filing_no'] ?? null,
            'filing_date' => $data['trademark_filing_date'] ?? null,
            'class' => $data['trademark_class'] ?? null,
            'created_at' => Carbon::now(),
        ], $this->litigationTrademarkApprovalFields($user)));

        // Handle logo upload
        if ($files['logo'] ?? null) {
            $file = $files['logo'];
            $extension = $file->guessExtension();
            $filename = 'trademark_' . $trademarkId . '.' . $extension;

            $logoPath = public_path('TradeMarksLogo');
            if (!file_exists($logoPath)) {
                mkdir($logoPath, 0755, true);
            }

            $file->move($logoPath, $filename);

            DB::table('trade_mark_tickets')
                ->where('id', $trademarkId)
                ->update(['img_paths' => $filename]);
        }

        // Handle opponent trademark if applicable
        $opponentTrademarkId = null;
        if (($data['has_opponent_trademark'] ?? null) == '1') {
            $option = $data['opponent_trademark_option'] ?? null;

            if ($option == 'new' && ($data['new_opponent_name'] ?? null)) {
                $opponentData = [
                    'opponent_name' => $data['new_opponent_name'],
                    'reference' => $data['new_opponent_reference'] ?? null,
                    'class' => $data['new_opponent_class'] ?? null,
                    'filing_no' => $data['new_opponent_filing_no'] ?? null,
                    'filing_date' => $data['new_opponent_filing_date'] ?? null,
                    'case_id' => $caseId, // may be null on the modal if the case doesn't exist yet
                    'related_trademark_id' => $trademarkId, // CRITICAL: Link to trademark
                    'assigned_to' => $user->id,
                    'created_at' => Carbon::now(),
                ];
                if ($fromCaseForm) {
                    $opponentData['updated_at'] = Carbon::now();
                }

                if ($files['opponent_logo'] ?? null) {
                    $logoFile = $files['opponent_logo'];
                    $extension = $logoFile->guessExtension();
                    $logoFilename = 'opponent_' . time() . '_' . uniqid() . '.' . $extension;

                    // Use relative path like TradeMarksController for production compatibility
                    $logoPath = 'public/OpponentImages';
                    if (!file_exists($logoPath)) {
                        mkdir($logoPath, 0755, true);
                    }

                    $logoFile->move($logoPath, $logoFilename);
                    $opponentData['logo_path'] = $logoFilename;
                }

                $opponentTrademarkId = DB::table('li_opponent_trademarks')->insertGetId($opponentData);

                Log::info('Opponent trademark created and linked to case', [
                    'opponent_trademark_id' => $opponentTrademarkId,
                    'case_id' => $caseId,
                    'trademark_id' => $trademarkId,
                    'user' => $user->name
                ]);
            } elseif ($option == 'existing' && ($data['opponent_trademark_id'] ?? null)) {
                $opponentTrademarkId = $data['opponent_trademark_id'];

                $opponentUpdate = ['related_trademark_id' => $trademarkId];
                if ($fromCaseForm) {
                    $opponentUpdate['case_id'] = $caseId; // CRITICAL: Ensure case_id is set
                    $opponentUpdate['updated_at'] = Carbon::now();
                }

                $updated = DB::table('li_opponent_trademarks')
                    ->where('id', $opponentTrademarkId)
                    ->update($opponentUpdate);

                Log::info('Existing opponent trademark linked to case and trademark', [
                    'opponent_trademark_id' => $opponentTrademarkId,
                    'case_id' => $caseId,
                    'trademark_id' => $trademarkId,
                    'updated' => $updated,
                    'user' => $user->name
                ]);
            }
        }

        // IMPORTANT: Link trademark to case in li_cases_ids table
        if ($caseId && $trademarkId) {
            $existingLink = DB::table('li_cases_ids')
                ->where('case_id', $caseId)
                ->where('id_tkt', $trademarkId)
                ->where('type', 2)
                ->first();

            if (!$existingLink) {
                $link = [
                    'case_id' => $caseId,
                    'id_tkt' => $trademarkId,
                    'type' => 2, // TM type
                    'added_by' => $user->id,
                    'created_at' => Carbon::now(),
                ];
                if ($fromCaseForm) {
                    $link['updated_at'] = Carbon::now();
                }

                $this->insertCaseLink($link);

                Log::info('Linked trademark to case', [
                    'case_id' => $caseId,
                    'trademark_id' => $trademarkId,
                    'user' => $user->name
                ]);
            }
        }

        return [
            'trademark_id' => $trademarkId,
            'li_client_id' => $liClientId,
            'opponent_trademark_id' => $opponentTrademarkId
        ];
    }

    /**
     * Litigation-created trademarks skip the pending-approval queue.
     */
    private function litigationTrademarkApprovalFields($user): array
    {
        if (!Schema::hasColumn('trade_mark_tickets', 'approval_status')) {
            return [];
        }

        return [
            'approval_status' => 'approved',
            'approved_by' => $user->id,
            'approved_at' => Carbon::now(),
        ];
    }

    private function isDuplicateKey(QueryException $e): bool
    {
        // MySQL/MariaDB ER_DUP_ENTRY
        return (int) ($e->errorInfo[1] ?? 0) === 1062;
    }
}
