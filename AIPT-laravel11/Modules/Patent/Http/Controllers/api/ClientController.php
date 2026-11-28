<?php

namespace Modules\Patent\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponseTrait;
use Illuminate\Support\Facades\DB;

class ClientController extends Controller
{
    use ApiResponseTrait;

    public function index()
    {
        $clients = DB::table('external_clients')
            ->select('id', 'client_name', 'department')
            ->orderBy('client_name')
            ->get()
            ->groupBy(function ($client) {
                return strtolower(trim($client->client_name));
            })
            ->map(function ($group) {
                $first = $group->first();

                return [
                    'client_name' => $first->client_name,
                    'is_duplicate' => $group->count() > 1,
                    'departments' => $group->map(function ($client) {
                        return [
                            'department' => $client->department,
                            'id' => $client->id,
                        ];
                    })->unique(function ($row) {
                        return $row['department'].'|'.$row['id'];
                    })->values(),
                ];
            })
            ->values();

        return $this->successResponse(
            $clients,
            'Clients retrieved successfully'
        );
    }
}