<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use App\Support\IdentityMasker;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class TrademarkActionsTimelineExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    /** @var \Illuminate\Support\Collection<int, object> */
    protected Collection $rows;

    /** @var array<int, string> */
    protected array $selectedColumns;

    /** @var array<string, string> */
    protected array $availableColumns = [
        'action_date' => 'Action Date',
        'entered_at' => 'Entered At',
        'type' => 'Type',
        'from' => 'From',
        'to' => 'To',
        'changed_by' => 'By',
        'reference' => 'Reference',
        'procedure' => 'Procedure',
        'applicant' => 'Applicant',
        'associate' => 'Associate',
        'trademark_name' => 'Trademark Name',
        'logo' => 'Logo',
        'class' => 'Class',
        'filing_no' => 'Filing No.',
        'filing_date' => 'Filing Date',
        'renewal_date' => 'Renewal Date',
        'client' => 'Client',
        'status' => 'Status',
        'country' => 'Country',
    ];

    /**
     * @param \Illuminate\Support\Collection<int, object> $rows
     * @param array<int, string>|null $selectedColumns
     */
    public function __construct(Collection $rows, ?array $selectedColumns = null)
    {
        $this->rows = $rows;
        IdentityMasker::mask($this->rows);
        $this->selectedColumns = $selectedColumns && count($selectedColumns) > 0
            ? array_values(array_filter($selectedColumns, fn ($k) => isset($this->availableColumns[$k])))
            : [
                'action_date',
                'type',
                'from',
                'to',
                'reference',
                'trademark_name',
                'client',
                'status',
                'changed_by',
                'entered_at',
            ];
    }

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return array_map(fn ($k) => $this->availableColumns[$k] ?? $k, $this->selectedColumns);
    }

    public function map($row): array
    {
        $actionAt = $row->effective_at ?? $row->entered_at ?? null;
        $typeLabel = ($row->field_name ?? null) === 'methode_id'
            ? 'Status'
            : ((($row->field_name ?? null) === 'procedure_id') ? 'Procedure' : ($row->field_name ?? '—'));

        $out = [];
        foreach ($this->selectedColumns as $k) {
            $out[] = match ($k) {
                'action_date' => $actionAt ? (string) \Carbon\Carbon::parse($actionAt)->format('Y-m-d') : '',
                'entered_at' => ($row->entered_at ?? null) ? (string) \Carbon\Carbon::parse($row->entered_at)->format('Y-m-d H:i') : '',
                'type' => $typeLabel,
                'from' => (string) ($row->old_value ?? ''),
                'to' => (string) ($row->new_value ?? ''),
                'changed_by' => (string) ($row->changed_by_name ?? 'System'),
                'reference' => (string) ($row->aiptref ?? ''),
                'procedure' => (string) ($row->procedure_name ?? ''),
                'applicant' => (string) ($row->applicant_name ?? ''),
                'associate' => (string) ($row->associate_name ?? ''),
                'trademark_name' => (string) ($row->trademark_name ?? ''),
                // Export as a usable path/URL (not embedded image)
                'logo' => !empty($row->img_paths)
                    ? (string) (rtrim(config('app.url'), '/') . '/public/TradeMarksLogo/' . ltrim((string) $row->img_paths, '/'))
                    : '',
                'class' => (string) ($row->class ?? ''),
                'filing_no' => (string) ($row->filing_no ?? ''),
                'filing_date' => (string) ($row->filing_date ?? ''),
                'renewal_date' => (string) ($row->renewal_date ?? ''),
                'client' => (string) ($row->client_name ?? ''),
                'status' => (string) ($row->methode_name ?? ''),
                'country' => (string) ($row->country_name ?? ''),
                default => '',
            };
        }

        return $out;
    }
}

