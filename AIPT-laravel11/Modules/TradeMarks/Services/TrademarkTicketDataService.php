<?php

namespace Modules\TradeMarks\Services;

use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Modules\TradeMarks\Support\TrademarkAccess;
use Modules\TradeMarks\Support\TrademarkInput;

class TrademarkTicketDataService
{
    public function parseClasses(?string $classesInput): array
    {
        $classes = [];
        if (!empty($classesInput)) {
            $classes = array_filter(
                array_map('trim', preg_split('/[,\s]+/', $classesInput)),
                fn ($class) => !empty($class)
            );
        }

        return empty($classes) ? [''] : array_values($classes);
    }

    public function isManager(User $user): bool
    {
        return TrademarkAccess::isManager($user);
    }

    public function buildTicketData(array $input, User $user, $class, bool $includeApprovalFields): array
    {
        $data = [
            'aiptref' => $input['aiptref'] ?? null,
            'clientref' => $input['clientref'] ?? null,
            'trademark_name' => $input['Name_TradeMark'] ?? null,
            'client_id' => $input['client'] ?? null,
            'added_by' => $user->id,
            'assigned_to' => $user->id,
            'associate_id' => $input['associate'] ?? null,
            'procedure_id' => $input['procedure'] ?? null,
            'country_id' => $input['country'] ?? null,
            'methode_id' => $input['methode'] ?? null,
            'register_no' => $input['registrationno'] ?? null,
            'filing_no' => $input['filing_no'] ?? null,
            'filing_date' => $input['filing_date'] ?? null,
            'renewal_date' => $input['renewal_date'] ?? null,
            'class' => $class,
            'applicant_id' => $input['applicant'] ?? null,
            'folder_path' => $input['folder_path'] ?? 'C:\\',
            'created_at' => today(),
        ];

        if ($includeApprovalFields) {
            $isManager = $this->isManager($user);
            $data['approval_status'] = $isManager ? 'approved' : 'pending';
            $data['approved_by'] = $isManager ? $user->id : null;
            $data['approved_at'] = $isManager ? now() : null;
        }

        return $data;
    }

    public function hasApprovalColumns(): bool
    {
        return Schema::hasColumn('trade_mark_tickets', 'approval_status');
    }

    public function prepareUpdateData(array $input, array $oldData): array
    {
        $assigned = $input['assigned'] ?? null;
        if ($assigned === null) {
            $assigned = $oldData['assigned_to'];
        }

        $procedureId = TrademarkInput::filled($input, 'procedure')
            ? $input['procedure']
            : ($oldData['procedure_id'] ?? null);
        $methodeId = TrademarkInput::filled($input, 'methode')
            ? $input['methode']
            : ($oldData['methode_id'] ?? null);
        // A status change needs its own confirmation; status_deadline_done only completes the
        // current status's deadline and does not confirm a change.
        $statusChangeNotConfirmed = ($input['status_change_confirmed'] ?? null) !== '1'
            && $methodeId != ($oldData['methode_id'] ?? null);

        if ($statusChangeNotConfirmed) {
            $methodeId = $oldData['methode_id'] ?? null;
        }

        return [
            'data' => [
                'aiptref' => $input['aiptref'] ?? null,
                'clientref' => $input['clientref'] ?? null,
                'trademark_name' => $input['Name_TradeMark'] ?? null,
                'client_id' => $input['client'] ?? null,
                'assigned_to' => $assigned,
                'associate_id' => $input['associate'] ?? null,
                'procedure_id' => $procedureId,
                'country_id' => $input['country'] ?? null,
                'applicant_id' => $input['applicant'] ?? null,
                'methode_id' => $methodeId,
                'register_no' => $input['registrationno'] ?? null,
                'filing_no' => $input['filing_no'] ?? null,
                'renewal_date' => $input['renewal_date'] ?? null,
                'filing_date' => $input['filing_date'] ?? null,
                'received_date' => $input['received_date'] ?? null,
                'class' => $input['class'] ?? null,
                'folder_path' => $input['inputPfolderlink'] ?? null,
                'client_comments' => $input['client_comments'] ?? null,
                'created_at' => today(),
            ],
            'status_change_not_confirmed' => $statusChangeNotConfirmed,
        ];
    }
}
