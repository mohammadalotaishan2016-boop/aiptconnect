<?php

namespace App\Exports;

use App\Support\IdentityMasker;
use App\Models\TradeMarkTicket;
use Maatwebsite\Excel\Concerns\FromCollection;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Spatie\Browsershot\Browsershot;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\FromView;
use Illuminate\Contracts\View\View;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;
use DB;
use Session;

class TradeMarkTicketExport implements FromCollection, WithHeadings, WithColumnWidths, WithDrawings, WithStyles
{
    use Exportable;

    protected $fname;
    protected $selectedColumns;
    protected $dataCache;

    protected $statusLetter = null;
    protected $logoLetter = null;
    protected $lastLetter = 'A';

    protected $defaultColumns = [
        'reference',
        'procedure',
        'applicant',
        'associate',
        'trademark_name',
        'logo',
        'class',
        'filing_no',
        'country',
        'filing_date',
        'renewal_date',
        'status',
    ];

    protected $columnsMeta = [
        'reference'       => ['label' => 'Reference',          'width' => 18],
        'clientref'       => ['label' => 'Client Ref',         'width' => 18],
        'procedure'       => ['label' => 'Procedure',          'width' => 30],
        'applicant'       => ['label' => "Applicant's Name",   'width' => 35],
        'associate'       => ['label' => 'Associate Name',     'width' => 30],
        'trademark_name'  => ['label' => 'Trademark Name',     'width' => 40],
        'logo'            => ['label' => 'LOGO',               'width' => 18],
        'class'           => ['label' => 'Class',              'width' => 10],
        'filing_no'       => ['label' => 'Filing No.',         'width' => 20],
        'country'         => ['label' => 'Countries',          'width' => 20],
        'filing_date'     => ['label' => 'Filing date.',        'width' => 20],
        'renewal_date'    => ['label' => 'Renewal date',       'width' => 20],
        'register_no'     => ['label' => 'Reg. No.',           'width' => 20],
        'client'          => ['label' => 'Client',             'width' => 30],
        'status'          => ['label' => 'Status',             'width' => 20],
        'assigned_to'     => ['label' => 'Assigned To',        'width' => 22],
        'client_comments' => ['label' => 'Client Comments',    'width' => 50],
        'received_date'   => ['label' => 'Received Date',      'width' => 20],
        'created_at'      => ['label' => 'Created At',         'width' => 22],
    ];

    public static function colLetter(int $index): string
    {
        $index = max(0, $index);
        $letter = '';
        while ($index >= 0) {
            $letter = chr(65 + ($index % 26)) . $letter;
            $index = (int)($index / 26) - 1;
        }
        return $letter;
    }

    public function __construct($fname, $selectedColumns = null)
    {
        $this->fname = $fname;

        if (!empty($selectedColumns) && is_array($selectedColumns)) {
            $raw = $selectedColumns;
        } else {
            $raw = $this->defaultColumns;
        }

        $validated = [];
        foreach ($raw as $k) {
            $k = trim((string)$k);
            if ($k === '' || $k === 'show' || $k === 'actions_latest') continue;
            if (isset($this->columnsMeta[$k])) {
                $validated[] = $k;
            }
        }

        if (empty($validated)) {
            $validated = $this->defaultColumns;
        }

        $this->selectedColumns = $validated;

        $i = 0;
        foreach ($this->selectedColumns as $col) {
            $l = self::colLetter($i);
            if ($col === 'status') $this->statusLetter = $l;
            if ($col === 'logo')   $this->logoLetter   = $l;
            $this->lastLetter = $l;
            $i++;
        }
    }

    public function collection()
    {
        if (empty($this->fname) || !is_array($this->fname)) {
            return collect([]);
        }

        $max = 1000;
      //  $limitedIds = array_slice($this->fname, 0, $max);
        if (empty($this->fname)) {
            return collect([]);
        }

        try {
            $rows = DB::table('trade_mark_tickets')
                ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
                ->leftJoin('associates', 'associates.id', '=', 'trade_mark_tickets.associate_id')
                ->leftJoin('applicants', 'applicants.id', '=', 'trade_mark_tickets.applicant_id')
                ->leftJoin('clients', 'clients.id', '=', 'trade_mark_tickets.client_id')
                ->leftJoin('methodes', 'methodes.id', '=', 'trade_mark_tickets.methode_id')
                ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
                ->leftJoin('users as assigned_users', 'assigned_users.id', '=', 'trade_mark_tickets.assigned_to')
                ->whereIn('trade_mark_tickets.id', $this->fname)
                ->select(
                    'trade_mark_tickets.id as _id',
                    'trade_mark_tickets.aiptref as reference',
                    'trade_mark_tickets.clientref',
                    'trade_mark_tickets.trademark_name',
                    'trade_mark_tickets.img_paths',
                    'trade_mark_tickets.class',
                    'trade_mark_tickets.filing_no',
                    'trade_mark_tickets.filing_date',
                    'trade_mark_tickets.renewal_date',
                    'trade_mark_tickets.register_no',
                    'trade_mark_tickets.client_comments',
                    'trade_mark_tickets.received_date',
                    'trade_mark_tickets.created_at',
                    'countries.country_name as country',
                    'associates.associate_name as associate',
                    'associates.code as associate_code',
                    'applicants.name as applicant',
                    'applicants.code as applicant_code',
                    'clients.client_name as client',
                    'clients.code as client_code',
                    'methodes._methode_name as status',
                    'methodes.color as status_color',
                    'procedures.procedure_name as procedure',
                    'assigned_users.username as assigned_to'
                )
                ->orderByRaw("FIELD(trade_mark_tickets.id, " . implode(',', array_map('intval', $this->fname)) . ")")
                ->get();

            $this->dataCache = $rows;
            IdentityMasker::mask($rows);

            return $rows->map(function ($r) {
                $out = [];
                foreach ($this->selectedColumns as $col) {
                    if ($col === 'logo') {
                        $out[] = '';
                        continue;
                    }
                    $val = '';
                    if (isset($r->$col)) $val = $r->$col;
                    if (is_string($val)) {
                        $val = trim($val);
                        if (preg_match('/^(.+?)\s*\/?\s*n\/?a\s*$/iu', $val, $m)) {
                            $val = trim($m[1], " \t\n\r\0\x0B,/-");
                        }
                        if (strcasecmp($val, 'n/a') === 0) $val = '';
                    }
                    $out[] = $val;
                }
                return $out;
            });
        } catch (\Exception $e) {
            \Log::error('Export collection error: ' . $e->getMessage());
            return collect([]);
        }
    }

    public function headings(): array
    {
        return array_map(function ($k) {
            return $this->columnsMeta[$k]['label'] ?? $k;
        }, $this->selectedColumns);
    }

    public function columnWidths(): array
    {
        $widths = [];
        $i = 0;
        foreach ($this->selectedColumns as $col) {
            $l = self::colLetter($i);
            $widths[$l] = $this->columnsMeta[$col]['width'] ?? 25;
            $i++;
        }
        return $widths;
    }

    public function drawings()
    {
        $arr = [];
        if ($this->logoLetter === null || empty($this->fname) || !is_array($this->fname)) {
            return $arr;
        }

        try {
            $data = $this->dataCache ?? $this->collection();
            if ($data === null || $data->count() === 0) return $arr;

            $max = 100;
            $data = $data->slice(0, $max)->values();

            $row = 2;
            foreach ($data as $item) {
                $img = $item->img_paths ?? '';
                if (empty($img)) { $row++; continue; }

                $path = public_path('TradeMarksLogo/' . $img);
                if (!file_exists($path) || !is_readable($path)) {
                    $alt = '/home/aipter5/public_html/public/TradeMarksLogo/' . $img;
                    if (file_exists($alt) && is_readable($alt)) {
                        $path = $alt;
                    } else {
                        $row++; continue;
                    }
                }
                $sz = @filesize($path);
                if ($sz === false || $sz > 5 * 1024 * 1024) { $row++; continue; }

                try {
                    $d = new Drawing();
                    $d->setName('logo_' . ($item->_id ?? $row));
                    $d->setDescription('Logo');
                    $d->setPath($path);
                    $d->setHeight(80);
                    $d->setWidth(80);
                    $d->setOffsetX(4);
                    $d->setOffsetY(4);
                    $d->setCoordinates($this->logoLetter . $row);
                    $arr[] = $d;
                } catch (\Exception $e) {}
                $row++;
            }
        } catch (\Exception $e) {}
        return $arr;
    }

    public function styles(Worksheet $sheet)
    {
        $headerRange = 'A1:' . $this->lastLetter . '1';
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '00ccff']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
        ]);

        try {
            $colorMap = DB::table('methodes')->whereNotNull('color')->pluck('color', '_methode_name')->toArray();
        } catch (\Exception $e) { $colorMap = []; }

        try {
            $data = $this->dataCache ?? $this->collection();
        } catch (\Exception $e) { $data = collect([]); }

        $row = 2;
        foreach ($data as $item) {
            if ($this->statusLetter !== null) {
                $cell = $this->statusLetter . $row;
                $sn = $item->status ?? null;
                if ($sn && isset($colorMap[$sn])) {
                    $bg = strtoupper(ltrim($colorMap[$sn], '#'));
                    if (preg_match('/^[0-9A-F]{6}$/', $bg)) {
                        $r = hexdec(substr($bg,0,2)); $g = hexdec(substr($bg,2,2)); $b = hexdec(substr($bg,4,2));
                        $lum = (0.299*$r + 0.587*$g + 0.114*$b)/255;
                        $fg = $lum > 0.6 ? '000000' : 'FFFFFF';
                        $sheet->getStyle($cell)->applyFromArray([
                            'fill'  => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
                            'font'  => ['bold' => true, 'color' => ['rgb' => $fg]],
                        ]);
                    }
                }
            }
            $sheet->getRowDimension($row)->setRowHeight(90);
            $row++;
        }

        $i = 0;
        foreach ($this->selectedColumns as $col) {
            $l = self::colLetter($i);
            if ($col !== 'logo') {
                $sheet->getColumnDimension($l)->setAutoSize(true);
            } else {
                $sheet->getColumnDimension($l)->setWidth(18);
            }
            $i++;
        }
    }
}
