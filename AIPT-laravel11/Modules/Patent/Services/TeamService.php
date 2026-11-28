<?php

namespace Modules\Patent\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Patent teams: members (department 1 users) and method/country filters.
 */
class TeamService
{
    private const TABLE = 'pt_teams';

    private const PATENT_DEPARTMENT_ID = 1;

    /**
     * @return array{teams: \Illuminate\Support\Collection, teamUsers: \Illuminate\Support\Collection, teamFilters: \Illuminate\Support\Collection}
     */
    public function indexData(): array
    {
        $teams = DB::table(self::TABLE)->get();

        $teamUsers = DB::table('pt_team_users')
            ->join('users', 'users.id', '=', 'pt_team_users.user_id')
            ->select('pt_team_users.team_id', 'users.name')->where('department_id', self::PATENT_DEPARTMENT_ID)
            ->get()
            ->groupBy('team_id');

        $teamFilters = DB::table('pt_team_filters')
            ->leftJoin('pt_methodes', 'pt_methodes.id', '=', 'pt_team_filters.method_id')
            ->leftJoin('pt_countries', 'pt_countries.id', '=', 'pt_team_filters.country_id')
            ->select(
                'pt_team_filters.team_id',
                'pt_methodes.methode_name as method_name',
                'pt_countries.name as country_name'
            )
            ->get()
            ->groupBy('team_id');

        return compact('teams', 'teamUsers', 'teamFilters');
    }

    /**
     * @return array{users: \Illuminate\Support\Collection, methods: \Illuminate\Support\Collection, countries: \Illuminate\Support\Collection}
     */
    public function createFormData(): array
    {
        return [
            'users' => DB::table('users')->where('department_id', self::PATENT_DEPARTMENT_ID)->get(),
            'methods' => DB::table('pt_methodes')->get(),
            'countries' => DB::table('pt_countries')->get(),
        ];
    }

    /**
     * Null when the team does not exist.
     */
    public function editFormData(int $id): ?array
    {
        $team = DB::table(self::TABLE)->where('id', $id)->first();
        if (! $team) {
            return null;
        }

        return [
            'team' => $team,
            'users' => DB::table('users')->where('department_id', self::PATENT_DEPARTMENT_ID)->select('id', 'name')->get(),
            'methods' => DB::table('pt_methodes')->select('id', 'methode_name')->get(),
            'countries' => DB::table('pt_countries')->select('id', 'name')->get(),
            'selectedUsers' => DB::table('pt_team_users')->where('team_id', $id)->pluck('user_id')->toArray(),
            'selectedFilters' => DB::table('pt_team_filters')->where('team_id', $id)->get(),
        ];
    }

    /**
     * @param array{name: mixed, table_type: mixed, users: array, filters: array} $data
     */
    public function create(array $data, User $user): void
    {
        $teamId = DB::table(self::TABLE)->insertGetId([
            'name' => $data['name'] ?? null,
            'table_type' => $data['table_type'] ?? null,
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($data['users'] as $userId) {
            DB::table('pt_team_users')->insert([
                'team_id' => $teamId,
                'user_id' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($data['filters'] as $filter) {
            DB::table('pt_team_filters')->insert([
                'team_id' => $teamId,
                'method_id' => $filter['method_id'],
                'country_id' => $filter['country_id'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Log::info('Patent team created', ['data' => $data, 'by' => $user->name]);
    }

    /**
     * Replaces the members and filters. Filters: methods only, countries only, or every method × country.
     */
    public function update(int $id, array $data, User $user): void
    {
        DB::table(self::TABLE)->where('id', $id)->update([
            'name' => $data['name'],
            'table_type' => $data['table_type'],
            'updated_at' => now(),
        ]);

        DB::table('pt_team_users')->where('team_id', $id)->delete();
        foreach ($data['users'] ?? [] as $userId) {
            DB::table('pt_team_users')->insert([
                'team_id' => $id,
                'user_id' => $userId,
            ]);
        }

        DB::table('pt_team_filters')->where('team_id', $id)->delete();

        $methodIds = $data['method_ids'] ?? [];
        $countryIds = $data['country_ids'] ?? [];

        if (! empty($methodIds) && empty($countryIds)) {
            foreach ($methodIds as $methodId) {
                $this->insertFilter($id, $methodId, null);
            }
        }

        if (empty($methodIds) && ! empty($countryIds)) {
            foreach ($countryIds as $countryId) {
                $this->insertFilter($id, null, $countryId);
            }
        }

        if (! empty($methodIds) && ! empty($countryIds)) {
            foreach ($methodIds as $methodId) {
                foreach ($countryIds as $countryId) {
                    $this->insertFilter($id, $methodId, $countryId);
                }
            }
        }

        Log::info('Patent team updated', ['id' => $id, 'data' => $data, 'by' => $user->name]);
    }

    public function delete(int $id, User $user): void
    {
        DB::table('pt_team_users')->where('team_id', $id)->delete();
        DB::table('pt_team_filters')->where('team_id', $id)->delete();
        DB::table(self::TABLE)->where('id', $id)->delete();

        Log::info('Patent team deleted', ['id' => $id, 'by' => $user->name]);
    }

    private function insertFilter(int $teamId, $methodId, $countryId): void
    {
        DB::table('pt_team_filters')->insert([
            'team_id' => $teamId,
            'method_id' => $methodId,
            'country_id' => $countryId,
        ]);
    }
}
