<?php

namespace Modules\Patent\Import;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Carbon\Carbon;

class DesignTicketsImport implements ToCollection, WithHeadingRow
{
    const TABLE_TYPE = 'pt_design_tkts';

public function collection(Collection $rows)
{
    DB::beginTransaction();

    try {
        // 🔹 جلب البيانات مرة واحدة لتسريع البحث
        $allCountries  = DB::table('pt_countries')->select('id', 'name')->get();
        $allClients    = DB::table('pt_clients')->select('id', 'client_name')->get();
        $allApplicants = DB::table('pt_applicants')->select('id', 'name')->get();
        $allMethodes   = DB::table('pt_methodes')->where('table_type', self::TABLE_TYPE)->select('id', 'methode_name')->get();
        $allProcedures = DB::table('pt_procedures')->where('table_type', self::TABLE_TYPE)->select('id', 'procedure_name')->get();

        foreach ($rows as $row) {

            /* ================= Normalize ================= */
            $designTitle = trim($row['design_title'] ?? '');
            $aiptRef     = trim($row['aipt_ref'] ?? '');

            if ($designTitle === '' || $aiptRef === '') continue;

            /* ================= Dates ================= */
            $filingDate = null;
            if (!empty($row['filing_date'])) {
                $filingDate = is_numeric($row['filing_date'])
                    ? \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($row['filing_date'])->format('Y-m-d')
                    : \Carbon\Carbon::parse($row['filing_date'])->format('Y-m-d');
            }

            $registrationDate = null;
            if (!empty($row['registration_date'])) {
                $registrationDate = is_numeric($row['registration_date'])
                    ? \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($row['registration_date'])->format('Y-m-d')
                    : \Carbon\Carbon::parse($row['registration_date'])->format('Y-m-d');
            }

            /* ================= Methode & Procedure ================= */
            // Methode أقرب اسم أو إضافة جديد
            $methodeName = trim($row['methode'] ?? '');
            $methodeId = null;
            $maxPercent = 0;
            foreach ($allMethodes as $methode) {
                similar_text(mb_strtolower($methodeName), mb_strtolower($methode->methode_name), $percent);
                if ($percent > $maxPercent) {
                    $maxPercent = $percent;
                    $methodeId = $methode->id;
                }
            }
            if (!$methodeId && $methodeName !== '') {
                $methodeId = DB::table('pt_methodes')->insertGetId([
                    'methode_name' => $methodeName,
                    'table_type'   => self::TABLE_TYPE,
                    'added_by'     => Auth::id(),
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
                $allMethodes->push((object)['id' => $methodeId, 'methode_name' => $methodeName]);
            }

            // Procedure أقرب اسم أو إضافة جديد
            $procedureName = trim($row['procedure'] ?? '');
            $procedureId = null;
            $maxPercentProc = 0;
            foreach ($allProcedures as $proc) {
                similar_text(mb_strtolower($procedureName), mb_strtolower($proc->procedure_name), $percent);
                if ($percent > $maxPercentProc) {
                    $maxPercentProc = $percent;
                    $procedureId = $proc->id;
                }
            }
            if (!$procedureId && $procedureName !== '') {
                $procedureId = DB::table('pt_procedures')->insertGetId([
                    'procedure_name' => $procedureName,
                    'table_type'     => self::TABLE_TYPE,
                    'added_by'       => Auth::id(),
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);
                $allProcedures->push((object)['id' => $procedureId, 'procedure_name' => $procedureName]);
            }

            /* ================= UPSERT MAIN TICKET ================= */
            $existingTicket = DB::table('pt_design_tkts')
                ->where('aipt_ref', $aiptRef)
                ->where('design_title', $designTitle)
                ->first();

            if ($existingTicket) {
                DB::table('pt_design_tkts')
                    ->where('id', $existingTicket->id)
                    ->update([
                        'application_status'=> $row['application_status'] ?? null,  
                        'client_ref'       => $row['client_ref'] ?? null,
                        'filing_no'        => $row['filing_no'] ?? null,
                        'filing_date'      => $filingDate,
                        'registration_no'  => $row['registration_no'] ?? null,
                        'registration_date'=> $registrationDate,
                        'methode_id'       => $methodeId,
                        'procedure_id'     => $procedureId,
                        'updated_at'       => now(),
                    ]);
                $ticketId = $existingTicket->id;
            } else {

                $ticketId = DB::table('pt_design_tkts')->insertGetId([
                    'application_status'=> $row['application_status'] ?? null,
                    'client_ref'       => $row['client_ref'] ?? null,
                    'aipt_ref'         => $aiptRef,
                    'design_title'     => $designTitle,
                    'filing_no'        => $row['filing_no'] ?? null,
                    'filing_date'      => $filingDate,
                    'registration_no'  => $row['registration_no'] ?? null,
                    'registration_date'=> $registrationDate,
                    'methode_id'       => $methodeId,
                    'procedure_id'     => $procedureId,
                    'added_by'         => Auth::id(),
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            }

            /* ================= CLIENTS ================= */
            if (!empty($row['clients'])) {
                $clientNames = array_map('trim', explode(',', $row['clients']));
                foreach ($clientNames as $clientName) {
                    if ($clientName === '') continue;
                    $normalized = mb_strtolower(preg_replace('/\s+/', ' ', $clientName));
                    $closestId = null;
                    $maxPercent = 0;
                    foreach ($allClients as $client) {
                        similar_text($normalized, mb_strtolower($client->client_name), $percent);
                        if ($percent > $maxPercent) {
                            $maxPercent = $percent;
                            $closestId = $client->id;
                        }
                    }
                    if (!$closestId) {
                        $closestId = DB::table('pt_clients')->insertGetId([
                            'client_name' => $clientName,
                            'added_by'    => Auth::id(),
                            'created_at'  => now(),
                            'updated_at'  => now(),
                        ]);
                        $allClients->push((object)['id' => $closestId, 'client_name' => $clientName]);
                    }
                    DB::table('pt_clients_fks')->insertOrIgnore([
                        'table_id'     => $ticketId,
                        'table_type'   => self::TABLE_TYPE,
                        'pt_client_id' => $closestId,
                    ]);
                }
            }

            /* ================= APPLICANTS ================= */
            if (!empty($row['applicants'])) {
                $names = array_map('trim', explode(',', $row['applicants']));
                foreach ($names as $name) {
                    if ($name === '') continue;
                    $normalized = mb_strtolower(preg_replace('/\s+/', ' ', $name));
                    $closestId = null;
                    $maxPercent = 0;
                    foreach ($allApplicants as $applicant) {
                        similar_text($normalized, mb_strtolower($applicant->name), $percent);
                        if ($percent > $maxPercent) {
                            $maxPercent = $percent;
                            $closestId = $applicant->id;
                        }
                    }
                    if (!$closestId) {
                        $closestId = DB::table('pt_applicants')->insertGetId([
                            'name'       => $name,
                            'added_by'   => Auth::id(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $allApplicants->push((object)['id' => $closestId, 'name' => $name]);
                    }
                    DB::table('pt_applicants_fks')->insertOrIgnore([
                        'table_id'        => $ticketId,
                        'table_type'      => self::TABLE_TYPE,
                        'pt_applicant_id' => $closestId,
                    ]);
                }
            }

            /* ================= ASSOCIATES ================= */
            if (!empty($row['associates'])) {
                $names = array_map('trim', explode(',', $row['associates']));
                $ids = DB::table('pt_associates')->whereIn('associate_name', $names)->pluck('id');
                foreach ($ids as $id) {
                    DB::table('pt_associates_fks')->insertOrIgnore([
                        'table_id'     => $ticketId,
                        'table_type'   => self::TABLE_TYPE,
                        'associate_id' => $id,
                    ]);
                }
            }

            /* ================= COUNTRIES + DETAILS ================= */
            if (!empty($row['countries'])) {
                $countryNames = array_map('trim', explode(',', $row['countries']));
                foreach ($countryNames as $countryName) {
                    if ($countryName === '') continue;
                    $normalized = mb_strtolower(preg_replace('/\s+/', ' ', $countryName));
                    $closestId = null;
                    $maxPercent = 0;
                    foreach ($allCountries as $country) {
                        similar_text($normalized, mb_strtolower($country->name), $percent);
                        if ($percent > $maxPercent) {
                            $maxPercent = $percent;
                            $closestId = $country->id;
                        }
                    }
                    if (!$closestId) continue;

                    DB::table('pt_country_fks')->insertOrIgnore([
                        'table_id'   => $ticketId,
                        'table_type' => self::TABLE_TYPE,
                        'country_id' => $closestId,
                    ]);

                    DB::table('pt_country_details_tkts')->updateOrInsert(
                        [
                            'table_id'   => $ticketId,
                            'table_type' => self::TABLE_TYPE,
                            'country_id' => $closestId,
                        ],
                        [
                            'route'          => $row['route'] ?? null,
                            'methode_id'     => $methodeId,
                            'client_ref'     => $row['client_ref'] ?? '0000',
                            'aipt_ref'       => $aiptRef,
                            'filing_no'      => $row['filing_no'] ?? null,
                            'filing_date'    => $filingDate,
                            'priority_no'    => $row['registration_no'] ?? null,
                            'priority_date'  => $registrationDate,
                            'updated_at'     => now(),
                            'created_at'     => now(),
                        ]
                    );
                }
            }

            /* ================= SERVICES ================= */
            if (!empty($row['services'])) {
                $names = array_map('trim', explode(',', $row['services']));
                $ids = DB::table('pt_service_types')->whereIn('service_name', $names)->pluck('id');
                foreach ($ids as $id) {
                    DB::table('pt_service_types_fks')->insertOrIgnore([
                        'table_id'           => $ticketId,
                        'table_type'         => self::TABLE_TYPE,
                        'pt_service_type_id' => $id,
                    ]);
                }
            }

            /* ================= HISTORY ================= */
            DB::table('pt_histories')->insert([
                'type'       => $existingTicket ? 'Updated' : 'Created',
                'comment'    => 'Imported from Excel',
                'table_id'   => $ticketId,
                'table_type' => self::TABLE_TYPE,
                'added_by'   => Auth::id(),
                'created_at' => now(),
            ]);
        }

        DB::commit();

    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('Design Import Error', [
            'message' => $e->getMessage(),
            'line'    => $e->getLine(),
        ]);
        throw $e;
    }
}


}