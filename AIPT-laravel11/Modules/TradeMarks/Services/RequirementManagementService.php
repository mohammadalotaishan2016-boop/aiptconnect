<?php

namespace Modules\TradeMarks\Services;

use App\Models\Requirments;
use Illuminate\Support\Facades\DB;

class RequirementManagementService
{
    public function getIndexRows()
    {
        return $this->joinedRequirements()->paginate(10);
    }

    public function getFormOptions(): array
    {
        return [
            'countries' => DB::table('countries')->get(['id', 'country_name']),
            'procedures' => DB::table('procedures')
                ->where('methode_id', 2646)
                ->get(['id', 'procedure_name']),
        ];
    }

    public function create(array $attributes): Requirments
    {
        foreach (['include_fee_table', 'include_vat'] as $flag) {
            if (array_key_exists($flag, $attributes)) {
                $attributes[$flag] = filter_var($attributes[$flag], FILTER_VALIDATE_BOOLEAN);
            }
        }

        return Requirments::create($attributes);
    }

    public function getById(int $id)
    {
        return $this->joinedRequirements()
            ->where('requirments.id', $id)
            ->first();
    }

    public function getEditData(int $id): array
    {
        $options = $this->getFormOptions();
        $options['requirments'] = Requirments::query()
            ->select('requirments.id', 'requirments.country_id', 'requirments.procedure_id', 'requirments.Requirements', 'requirments.include_fee_table', 'requirments.include_vat')
            ->where('requirments.id', $id)
            ->first();

        return $options;
    }

    public function update(int $id, array $attributes): Requirments
    {
        $requirement = Requirments::findOrFail($id);
        $changes = [
            'Requirements' => $attributes['Requirements'],
            'procedure_id' => $attributes['procedure_id'],
            'country_id' => $attributes['country_id'],
            'approval_status' => 'pending',
            'approved_by' => null,
            'disapproval_reason' => null,
            'approved_at' => null,
        ];
        foreach (['include_fee_table', 'include_vat'] as $flag) {
            if (array_key_exists($flag, $attributes)) {
                $changes[$flag] = filter_var($attributes[$flag], FILTER_VALIDATE_BOOLEAN);
            }
        }
        $requirement->update($changes);

        return $requirement;
    }

    public function delete(int $id): void
    {
        Requirments::find($id)->delete();
    }

    public function filter($procedureId, $countryId): array
    {
        $query = $this->joinedRequirements();
        $hasProcedure = $procedureId && $procedureId != '0';
        $hasCountry = $countryId && $countryId != '0';

        if ($hasProcedure) {
            $query->where('requirments.procedure_id', (int) $procedureId);
        }

        if ($hasCountry) {
            $query->where('requirments.country_id', (int) $countryId);
        }

        if ($hasProcedure && $hasCountry) {
            return [
                'single' => true,
                'requirements' => $query->first(),
            ];
        }

        return [
            'single' => false,
            'requirements' => $query->paginate(10),
        ];
    }

    public function approve(int $id, int $userId): Requirments
    {
        $requirement = Requirments::findOrFail($id);
        $requirement->update([
            'approval_status' => 'approved',
            'approved_by' => $userId,
            'approved_at' => now(),
            'disapproval_reason' => null,
        ]);

        return $requirement;
    }

    public function disapprove(int $id, string $reason, int $userId): Requirments
    {
        $requirement = Requirments::findOrFail($id);
        $requirement->update([
            'approval_status' => 'disapproved',
            'approved_by' => $userId,
            'disapproval_reason' => $reason,
            'approved_at' => now(),
        ]);

        return $requirement;
    }

    private function joinedRequirements()
    {
        return Requirments::leftJoin('procedures', 'procedures.id', '=', 'requirments.procedure_id')
            ->leftJoin('countries', 'countries.id', '=', 'requirments.country_id')
            ->leftJoin('users', 'users.id', '=', 'requirments.approved_by')
            ->select(
                'requirments.*',
                'procedures.procedure_name',
                'countries.country_name',
                'users.name as approver_name'
            );
    }
}
