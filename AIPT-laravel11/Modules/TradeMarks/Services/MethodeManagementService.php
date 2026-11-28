<?php

namespace Modules\TradeMarks\Services;

use App\Models\Methode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MethodeManagementService
{
    public function getIndexRows()
    {
        return DB::table('methodes')
            ->join('departments', 'departments.id', '=', 'methodes.department_id')
            ->join('users', 'users.id', '=', 'methodes.added_by')
            ->select(
                'methodes.id',
                'methodes._methode_name',
                'methodes.color',
                'users.username',
                'departments.department_name'
            )
            ->groupBy('methodes._methode_name')
            ->get();
    }

    public function getForEdit(int $id)
    {
        return DB::table('methodes')
            ->select('id', '_methode_name', 'color')
            ->where('id', $id)
            ->get();
    }

    public function create(string $name, string $color, int $departmentId, int $userId, array $requestData, string $userName): Methode
    {
        $methode = Methode::create([
            '_methode_name' => $name,
            'color' => $color,
            'department_id' => $departmentId,
            'added_by' => $userId,
        ]);

        Log::info(json_encode($requestData) . '/' . $userName);

        return $methode;
    }

    public function update(int $id, string $name, ?string $color, array $requestData, string $userName): int
    {
        $updated = DB::table('methodes')
            ->where('id', $id)
            ->update([
                '_methode_name' => $name,
                'color' => $color,
            ]);

        Log::info(json_encode($requestData) . '/' . $userName);

        return $updated;
    }

    public function delete(int $id, string $userName): int
    {
        $deleted = DB::table('methodes')->where('id', $id)->delete();

        Log::info($id . '/' . $userName);

        return $deleted;
    }
}
