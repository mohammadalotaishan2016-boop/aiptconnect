<?php

namespace Modules\TradeMarks\Support;

class TrademarkReportColumns
{
    /**
     * All selectable trademark report columns (key => label).
     */
    public static function definitions(): array
    {
        return [
            'reference' => 'Reference (AIPT Ref)',
            'clientref' => 'Client Ref',
            'trademark_name' => 'Trademark Name',
            'logo' => 'Logo',
            'class' => 'Class',
            'filing_no' => 'Filing No.',
            'filing_date' => 'Filing Date',
            'renewal_date' => 'Renewal Date',
            'register_no' => 'Registration No.',
            'procedure' => 'Procedure',
            'applicant' => "Applicant's Name",
            'associate' => 'Associate Name',
            'client' => 'Client',
            'country' => 'Country',
            'status' => 'Status',
            'assigned_to' => 'Assigned To',
            'added_by' => 'Added By',
            'client_comments' => 'Client Comments',
            'related_TKT' => 'Related Ticket',
            'folder_path' => 'Folder Path',
            'imageexport' => 'Image Export',
            'approval_status' => 'Approval Status',
            'approved_by' => 'Approved By',
            'approved_at' => 'Approved At',
            'received_date' => 'Received Date',
            'created_at' => 'Creation Date',
            'updated_at' => 'Last Updated',
            'renewal_status' => 'Renewal Status',
            'renewal_marked_done_at' => 'Renewal Marked Done At',
            'renewal_marked_done_by' => 'Renewal Marked Done By',
            'actions_latest' => 'Actions (latest)',
            'show' => 'Show',
        ];
    }

    /**
     * Default visible columns (original report layout + common extras).
     */
    public static function defaultSelected(bool $includeActionsTimeline = false): array
    {
        $columns = [
            'reference',
            'procedure',
            'applicant',
            'associate',
            'trademark_name',
            'logo',
            'class',
            'filing_no',
            'filing_date',
            'renewal_date',
            'client',
            'country',
            'status',
        ];

        if ($includeActionsTimeline) {
            $columns[] = 'actions_latest';
        }

        $columns[] = 'show';

        return $columns;
    }

    public static function parseSelected($raw, bool $includeActionsTimeline = false): array
    {
        $list = [];

        if (is_array($raw)) {
            $list = $raw;
        } elseif (is_string($raw) && $raw !== '') {
            $list = array_values(array_filter(explode(',', $raw)));
        }

        if (empty($list)) {
            $list = self::defaultSelected($includeActionsTimeline);
        }

        $available = self::definitions();

        return array_values(array_filter($list, fn ($key) => isset($available[$key])));
    }
}
