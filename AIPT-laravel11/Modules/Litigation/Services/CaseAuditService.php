<?php

namespace Modules\Litigation\Services;

use Modules\Litigation\Entities\LiCaseAuditLog;
use Illuminate\Http\Request;
use Carbon\Carbon;

class CaseAuditService
{
    /**
     * Log a case action
     */
    public static function log($caseId, $action, $description = null, $fieldName = null, $oldValue = null, $newValue = null, $changes = null)
    {
        $request = request();
        
        return LiCaseAuditLog::create([
            'case_id' => $caseId,
            'user_id' => auth()->id(),
            'action' => $action,
            'field_name' => $fieldName,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'description' => $description,
            'changes' => $changes,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);
    }

    /**
     * Log case creation
     */
    public static function logCaseCreated($caseId, $caseData)
    {
        return self::log(
            $caseId,
            'created',
            'Case was created',
            null,
            null,
            null,
            ['case_data' => $caseData]
        );
    }
    
    /**
     * Log case moved to trash
     */
    public static function logCaseDeleted($caseId)
    {
        return self::log($caseId, 'deleted', 'Case was moved to trash');
    }

    /**
     * Log case restored from trash
     */
    public static function logCaseRestored($caseId)
    {
        return self::log($caseId, 'restored', 'Case was restored from trash');
    }

    /**
     * Log case updates with detailed change tracking
     */
    public static function logCaseUpdated($caseId, $oldData, $newData)
    {
        $changes = [];
        $hasChanges = false;

        // Define fields to track
        $trackableFields = [
            'aiptref' => 'AIPT Reference',
            'department' => 'Department',
            'case_number' => 'Case Number',
            'title' => 'Title',
            'client_id' => 'Client',
            'attorney_id' => 'Attorney',
            'country_id' => 'Country',
            'methode_id' => 'Status',
            'case_type' => 'Case Type',
            'filing_date' => 'Filing Date',
            'closing_date' => 'Closing Date',
            'description' => 'Description',
            'associate_id' => 'Associate',
            'procedure_id' => 'Next Procedure',
            'next_procedure_date' => 'Procedure Date'
        ];

        foreach ($trackableFields as $field => $label) {
            $oldValue = $oldData->$field ?? null;
            $newValue = $newData[$field] ?? null;

            if ($oldValue != $newValue) {
                $changes[$field] = [
                    'old' => $oldValue,
                    'new' => $newValue,
                    'label' => $label
                ];
                $hasChanges = true;
            }
        }

        if ($hasChanges) {
            return self::log(
                $caseId,
                'updated',
                'Case information was updated',
                null,
                null,
                null,
                $changes
            );
        }

        return null;
    }

    /**
     * Log specific field changes
     */
    public static function logFieldChange($caseId, $fieldName, $oldValue, $newValue, $description = null)
    {
        $fieldLabels = [
            'aiptref' => 'AIPT Reference',
            'department' => 'Department',
            'case_number' => 'Case Number',
            'title' => 'Title',
            'client_id' => 'Client',
            'attorney_id' => 'Attorney',
            'country_id' => 'Country',
            'methode_id' => 'Status',
            'case_type' => 'Case Type',
            'filing_date' => 'Filing Date',
            'closing_date' => 'Closing Date',
            'description' => 'Description',
            'associate_id' => 'Associate',
            'procedure_id' => 'Next Procedure',
            'next_procedure_date' => 'Procedure Date'
        ];

        $label = $fieldLabels[$fieldName] ?? ucfirst(str_replace('_', ' ', $fieldName));
        $description = $description ?: "{$label} changed from \"{$oldValue}\" to \"{$newValue}\"";

        return self::log(
            $caseId,
            'updated',
            $description,
            $fieldName,
            $oldValue,
            $newValue
        );
    }

    /**
     * Log status changes
     */
    public static function logStatusChange($caseId, $oldStatus, $newStatus)
    {
        return self::log(
            $caseId,
            'status_changed',
            "Status changed from \"{$oldStatus}\" to \"{$newStatus}\"",
            'methode_id',
            $oldStatus,
            $newStatus
        );
    }

    /**
     * Log procedure changes
     */
    public static function logProcedureChange($caseId, $oldProcedure, $newProcedure, $oldDate = null, $newDate = null)
    {
        $description = "Procedure changed from \"{$oldProcedure}\" to \"{$newProcedure}\"";
        if ($oldDate && $newDate) {
            $description .= " and date from \"{$oldDate}\" to \"{$newDate}\"";
        }

        return self::log(
            $caseId,
            'procedure_changed',
            $description,
            'procedure_id',
            $oldProcedure,
            $newProcedure,
            [
                'procedure' => ['old' => $oldProcedure, 'new' => $newProcedure],
                'date' => ['old' => $oldDate, 'new' => $newDate]
            ]
        );
    }

    /**
     * Log file uploads
     */
    public static function logFileUpload($caseId, $fileName, $fileType = 'image')
    {
        return self::log(
            $caseId,
            'file_uploaded',
            "{$fileType} file uploaded: {$fileName}",
            'img_path',
            null,
            $fileName
        );
    }

    /**
     * Log note additions
     */
    public static function logNoteAdded($caseId, $noteContent)
    {
        return self::log(
            $caseId,
            'note_added',
            'Note added to case',
            'note',
            null,
            $noteContent
        );
    }

    /**
     * Get audit logs for a case
     */
    public static function getCaseLogs($caseId, $limit = 50)
    {
        return LiCaseAuditLog::forCase($caseId)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get recent activity summary
     */
    public static function getRecentActivity($caseId, $days = 7)
    {
        return LiCaseAuditLog::forCase($caseId)
            ->recent($days)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy(function ($item) {
                return $item->created_at->format('Y-m-d');
            });
    }
}
