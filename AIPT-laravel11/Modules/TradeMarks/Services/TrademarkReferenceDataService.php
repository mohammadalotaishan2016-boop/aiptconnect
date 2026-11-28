<?php

namespace Modules\TradeMarks\Services;

use Illuminate\Support\Facades\DB;

class TrademarkReferenceDataService
{
    public function getCreateFormData(): array
    {
        return [
            'countries' => DB::select('SELECT countries.id, countries.country_name FROM countries WHERE countries.deleted_at IS NULL;'),
            'clients' => DB::select('SELECT clients.id, clients.client_name, clients.code FROM clients WHERE clients.deleted_at IS NULL;'),
            'associates' => DB::select('SELECT associates.id, associates.associate_name, associates.code FROM associates WHERE associates.deleted_at IS NULL;'),
            'methodes' => DB::select('SELECT methodes.id, methodes._methode_name, methodes.color FROM methodes WHERE id != 2646 AND methodes.deleted_at IS NULL;'),
            'procedures' => DB::select('SELECT procedures.id, procedures.procedure_name FROM procedures WHERE methode_id != 2646 AND procedures.deleted_at IS NULL;'),
            'users' => DB::select('SELECT users.id, users.name FROM users WHERE users.deleted_at IS NULL;'),
            'applicants' => DB::select('SELECT applicants.id, applicants.name, applicants.code FROM applicants WHERE applicants.deleted_at IS NULL;'),
        ];
    }

    public function getReportFilterData(): array
    {
        return [
            'countries' => DB::table('countries')
                ->whereNull('deleted_at')
                ->get(['id', 'country_name']),
            'clients' => DB::table('clients')
                ->whereNull('deleted_at')
                ->get(['id', 'client_name', 'code']),
            'associates' => DB::table('associates')
                ->whereNull('deleted_at')
                ->get(['id', 'associate_name', 'code']),
            'methodes' => DB::table('methodes')
                ->whereNull('deleted_at')
                ->get(['id', '_methode_name']),
            'procedures' => DB::table('procedures')
                ->whereNull('deleted_at')
                ->get(['id', 'procedure_name']),
            'users' => DB::table('users')
                ->whereNull('deleted_at')
                ->get(['id', 'username']),
            'applicants' => DB::select('SELECT applicants.id, applicants.name, applicants.code FROM applicants WHERE applicants.deleted_at IS NULL'),
        ];
    }

    public function getBreachedReportFilterData(): array
    {
        return [
            'countries' => DB::table('countries')->whereNull('deleted_at')->get(['id', 'country_name']),
            'clients' => DB::table('clients')->whereNull('deleted_at')->get(['id', 'client_name', 'code']),
            'associates' => DB::table('associates')->whereNull('deleted_at')->get(['id', 'associate_name', 'code']),
            'methodes' => DB::table('methodes')
                ->whereIn('id', [5, 6, 8, 118, 113, 1327])
                ->whereNull('deleted_at')
                ->get(['id', '_methode_name']),
            'procedures' => DB::table('procedures')->whereNull('deleted_at')->get(['id', 'procedure_name']),
            'users' => DB::table('users')->whereNull('deleted_at')->get(['id', 'username']),
            'applicants' => DB::select('SELECT applicants.id, applicants.name, applicants.code FROM applicants WHERE applicants.deleted_at IS NULL'),
        ];
    }

    public function countryName(int $countryId): ?string
    {
        return DB::table('countries')->where('id', $countryId)->value('country_name');
    }
}
