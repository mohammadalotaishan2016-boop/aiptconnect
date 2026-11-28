<?php

namespace Modules\Patent\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The old patent ticket pages (PatentController) — queries moved as-is.
 *
 * PatentController is not routed (no route points to it) and its views (patent::tkts.*) do not exist; the list query
 * also joins columns pt_patent_tkts may not have (service_type_id, assigned_to). Kept only so the controller has no SQL.
 */
class PatentTicketService
{
    public function paginate(): LengthAwarePaginator
    {
        return DB::table('pt_patent_tkts')
            ->leftJoin('pt_associates', 'pt_patent_tkts.associate_id', '=', 'pt_associates.id')
            ->leftJoin('pt_procedures', 'pt_patent_tkts.procedure_id', '=', 'pt_procedures.id')
            ->leftJoin('pt_methodes', 'pt_patent_tkts.methode_id', '=', 'pt_methodes.id')
            ->leftJoin('pt_service_types', 'pt_patent_tkts.service_type_id', '=', 'pt_service_types.id')
            ->leftJoin('users as assigned', 'pt_patent_tkts.assigned_to', '=', 'assigned.id')
            ->select(
                'pt_patent_tkts.*',
                'pt_associates.associate_name',
                'pt_procedures.procedure_name',
                'pt_methodes.methode_name',
                'pt_service_types.service_name',
                'assigned.name as assigned_to_name'
            )
            ->orderByDesc('pt_patent_tkts.id')
            ->paginate(20);
    }

    public function associates(): Collection
    {
        return DB::table('pt_associates')->pluck('associate_name', 'id');
    }

    public function procedures(): Collection
    {
        return DB::table('pt_procedures')->pluck('procedure_name', 'id');
    }

    public function methodes(): Collection
    {
        return DB::table('pt_methodes')->pluck('methode_name', 'id');
    }

    public function services(): Collection
    {
        return DB::table('pt_service_types')->pluck('service_name', 'id');
    }

    public function users(): Collection
    {
        return DB::table('users')->pluck('name', 'id');
    }

    public function find($id): ?object
    {
        return DB::table('pt_patent_tkts')->where('id', $id)->first();
    }

    public function insert(array $data): void
    {
        DB::table('pt_patent_tkts')->insert($data);
    }

    public function update($id, array $data): void
    {
        DB::table('pt_patent_tkts')->where('id', $id)->update($data);
    }

    public function delete($id): void
    {
        DB::table('pt_patent_tkts')->where('id', $id)->delete();
    }
}
