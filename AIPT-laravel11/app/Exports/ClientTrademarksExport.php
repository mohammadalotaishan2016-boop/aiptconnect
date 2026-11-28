<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithDrawings;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Maatwebsite\Excel\Concerns\Exportable;
use App\Support\IdentityMasker;
use DB;

class ClientTrademarksExport implements FromCollection, WithHeadings, WithColumnWidths, WithStyles, WithTitle, WithDrawings
{
    use Exportable;

    protected $clientId; 
    protected $clientName;
    protected $startDate;
    protected $endDate;
    protected $selectedColumns;
    protected $sortBy;
    protected $sortDirection;
    protected $exportAll;
    protected $cachedData = null;
    protected $imageData = [];

    protected $availableColumns = [
        'received_date' => ['field' => 'trade_mark_tickets.received_date', 'header' => 'Received Date', 'width' => 15],
        'creation_date' => ['field' => 'trade_mark_tickets.created_at', 'header' => 'System Created Date', 'width' => 18],
        'aiptref' => ['field' => 'trade_mark_tickets.aiptref', 'header' => 'AIPT Ref.', 'width' => 20],
        'procedure' => ['field' => 'procedures.procedure_name', 'header' => 'Procedure', 'width' => 20],
        'trademark_name' => ['field' => 'trade_mark_tickets.trademark_name', 'header' => 'TM Name', 'width' => 30],
        'filing_no' => ['field' => 'trade_mark_tickets.filing_no', 'header' => 'Filing No.', 'width' => 20],
        'class' => ['field' => 'trade_mark_tickets.class', 'header' => 'Class', 'width' => 10],
        'country' => ['field' => 'countries.country_name', 'header' => 'Country', 'width' => 15],
        'client_name' => ['field' => 'clients.client_name', 'header' => 'Client Name', 'width' => 25],
        'status' => ['field' => 'methodes._methode_name', 'header' => 'Status', 'width' => 20],
        'client_comments' => ['field' => 'trade_mark_tickets.client_comments', 'header' => 'Client Comment', 'width' => 40],
        'filing_date' => ['field' => 'trade_mark_tickets.filing_date', 'header' => 'Filing Date', 'width' => 18],
        'renewal_date' => ['field' => 'trade_mark_tickets.renewal_date', 'header' => 'Renewal Date', 'width' => 18],
        'register_no' => ['field' => 'trade_mark_tickets.register_no', 'header' => 'Registration No.', 'width' => 20],
        'logo' => ['field' => 'trade_mark_tickets.img_paths', 'header' => 'Logo', 'width' => 35],
    ];

    // Fixed dimensions for all logos - ensures consistent cell sizes
    const LOGO_WIDTH = 180;   // pixels
    const LOGO_HEIGHT = 135;  // pixels
    const LOGO_PADDING = 10;  // padding inside cell
    
    // Excel units (1 column width unit ≈ 7 pixels, 1 row height unit ≈ 1 pixel)
    const EXCEL_COL_WIDTH = 28;  // Excel column width units (≈196px)
    const EXCEL_ROW_HEIGHT = 155; // Excel row height points (≈206px)

    public function __construct($clientId, $clientName, $startDate, $endDate, $selectedColumns = null, $sortBy = 'creation_date', $sortDirection = 'desc', $exportAll = false)
    {
        $this->clientId = $clientId;
        $this->clientName = $clientName;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->selectedColumns = $selectedColumns ?? array_keys($this->availableColumns);
        $this->sortBy = $sortBy;
        $this->sortDirection = strtolower($sortDirection);
        $this->exportAll = $exportAll;
    }

    public function collection()
    {
        if ($this->cachedData !== null) {
            return $this->cachedData;
        }

        try {
            \Log::info('ClientTrademarksExport: Processing collection with dynamic columns', [
                'client_id' => $this->clientId,
                'export_all' => $this->exportAll,
                'start_date' => $this->exportAll ? 'N/A (All records)' : $this->startDate,
                'end_date' => $this->exportAll ? 'N/A (All records)' : $this->endDate,
                'selected_columns' => $this->selectedColumns,
                'sort_by' => $this->sortBy,
                'sort_direction' => $this->sortDirection
            ]);

            $selectFields = [];
            foreach ($this->selectedColumns as $columnKey) {
                if (isset($this->availableColumns[$columnKey])) {
                    $field = $this->availableColumns[$columnKey]['field'];
                    $selectFields[] = "$field as $columnKey";
                }
            }

            if (in_array('status', $this->selectedColumns)) {
                $selectFields[] = 'methodes.color as status_color';
            }
            
            if (in_array('logo', $this->selectedColumns)) {
                if (!in_array('trade_mark_tickets.id as trademark_id', $selectFields)) {
                    $selectFields[] = 'trade_mark_tickets.id as trademark_id';
                }
                if (!in_array('trade_mark_tickets.img_paths as logo', $selectFields)) {
                    $selectFields = array_filter($selectFields, function($field) {
                        return !str_contains($field, 'img_paths as logo');
                    });
                    $selectFields[] = 'trade_mark_tickets.img_paths as logo';
                }
            }

            if (empty($selectFields)) {
                \Log::warning('ClientTrademarksExport: No fields selected');
                $this->cachedData = collect([]);
                return $this->cachedData;
            }

            $selectFields[] = 'clients.code as client_code';
            $selectFields[] = 'clients.id as client_id';

            $query = DB::table('trade_mark_tickets')
                ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
                ->leftJoin('clients', 'clients.id', '=', 'trade_mark_tickets.client_id')
                ->leftJoin('methodes', 'methodes.id', '=', 'trade_mark_tickets.methode_id')
                ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
                ->where('trade_mark_tickets.client_id', $this->clientId)
                ->whereNull('trade_mark_tickets.deleted_at')
                ->select($selectFields);

            // Filter by the selected date field (same as sort field)
            if (!$this->exportAll && $this->startDate && $this->endDate) {
                $filterFieldMap = [
                    'received_date' => 'trade_mark_tickets.received_date',
                    'creation_date' => 'trade_mark_tickets.created_at',
                    'filing_date' => 'trade_mark_tickets.filing_date',
                    'renewal_date' => 'trade_mark_tickets.renewal_date',
                ];
                
                $filterField = $filterFieldMap[$this->sortBy] ?? 'trade_mark_tickets.created_at';
                $query->whereBetween($filterField, [$this->startDate, $this->endDate]);
                
                \Log::info('ClientTrademarksExport: Filtering by date field', [
                    'filter_field' => $filterField,
                    'start_date' => $this->startDate,
                    'end_date' => $this->endDate
                ]);
            }

            $sortFieldMap = [
                'received_date' => 'trade_mark_tickets.received_date',
                'creation_date' => 'trade_mark_tickets.created_at',
                'filing_date' => 'trade_mark_tickets.filing_date',
                'renewal_date' => 'trade_mark_tickets.renewal_date',
            ];
            
            $sortField = $sortFieldMap[$this->sortBy] ?? 'trade_mark_tickets.created_at';
            $sortDirection = $this->sortDirection === 'asc' ? 'asc' : 'desc';
            
            $query->orderBy($sortField, $sortDirection);

            $trademarks = $query->get();
            IdentityMasker::mask($trademarks);

            \Log::info('ClientTrademarksExport: Query executed', [
                'records_count' => $trademarks->count()
            ]);

            if ($trademarks->isEmpty()) {
                $totalCount = DB::table('trade_mark_tickets')
                    ->where('client_id', $this->clientId)
                    ->whereNull('deleted_at')
                    ->count();
                \Log::warning('ClientTrademarksExport: No records found', [
                    'client_id' => $this->clientId,
                    'total_trademarks_for_client' => $totalCount
                ]);
            }

            $rowIndex = 0;
            $formattedData = $trademarks->map(function($trademark) use (&$rowIndex) {
                $row = [];
                
                $row[] = $rowIndex + 1;
                
                $trademarkArray = (array) $trademark;
                
                $logoColumnIndex = null;
                $columnIndex = 1;
                
                foreach ($this->selectedColumns as $columnKey) {
                    if ($columnKey === 'logo') {
                        $logoColumnIndex = $columnIndex;
                    }
                    
                    $value = $trademarkArray[$columnKey] ?? null;
                    
                    if ($columnKey === 'logo') {
                        if ($value && !empty($value)) {
                            $possiblePaths = [
                                '/home/aipter5/public_html/public/TradeMarksLogo/' . $value,
                                public_path('public/TradeMarksLogo/' . $value),
                                public_path('TradeMarksLogo/' . $value),
                                base_path('public/public/TradeMarksLogo/' . $value),
                                base_path('public/TradeMarksLogo/' . $value),
                            ];
                            
                            $imagePath = null;
                            foreach ($possiblePaths as $path) {
                                if (file_exists($path) && is_readable($path)) {
                                    $imagePath = $path;
                                    break;
                                }
                            }
                            
                            if ($imagePath) {
                                $imageInfo = @getimagesize($imagePath);
                                if ($imageInfo !== false) {
                                    $originalWidth = $imageInfo[0];
                                    $originalHeight = $imageInfo[1];
                                    
                                    $excelDataRow = $rowIndex + 1;
                                    
                                    $this->imageData[] = [
                                        'row' => $excelDataRow,
                                        'column' => $logoColumnIndex,
                                        'path' => $value,
                                        'full_path' => $imagePath,
                                        'original_width' => $originalWidth,
                                        'original_height' => $originalHeight,
                                    ];
                                    
                                    \Log::info('ClientTrademarksExport: Image added for export', [
                                        'data_row_index' => $rowIndex,
                                        'excel_row' => $excelDataRow,
                                        'logo_column_index' => $logoColumnIndex,
                                        'original_size' => $originalWidth . 'x' . $originalHeight,
                                        'fixed_export_size' => self::LOGO_WIDTH . 'x' . self::LOGO_HEIGHT,
                                        'image_file' => $value,
                                        'full_path' => $imagePath
                                    ]);
                                } else {
                                    \Log::warning('ClientTrademarksExport: Could not read image dimensions', [
                                        'path' => $imagePath,
                                        'file' => $value
                                    ]);
                                }
                            } else {
                                \Log::warning('ClientTrademarksExport: Image file not found', [
                                    'filename' => $value,
                                    'tried_paths' => $possiblePaths
                                ]);
                            }
                            $value = '';
                        } else {
                            $value = 'No Logo';
                        }
                    }
                    else if (is_null($value) || $value === '') {
                        $value = ($columnKey === 'client_comments') ? '' : 'N/A';
                    }
                    
                    if (in_array($columnKey, ['received_date', 'creation_date', 'filing_date', 'renewal_date']) && $value && $value !== 'N/A') {
                        try {
                            $value = date('Y-m-d', strtotime($value));
                        } catch (\Exception $e) {
                            // Keep original value
                        }
                    }
                    
                    $row[] = $value;
                    $columnIndex++;
                }
                
                $rowIndex++;
                return $row;
            });

            $this->cachedData = $formattedData->values();
            return $this->cachedData;

        } catch (\Exception $e) {
            \Log::error('ClientTrademarksExport: Error in collection method', [
                'error' => $e->getMessage(),
                'client_id' => $this->clientId
            ]);
            $this->cachedData = collect([]);
            return $this->cachedData;
        }
    }

    public function headings(): array
    {
        return [];
    }

    public function title(): string
    {
        return substr($this->clientName . ' Trademarks', 0, 31);
    }

    public function drawings()
    {
        $drawings = [];
        
        if (empty($this->imageData)) {
            \Log::info('ClientTrademarksExport: No images to add to export');
            return $drawings;
        }
        
        \Log::info('ClientTrademarksExport: Processing images for drawing', [
            'image_count' => count($this->imageData)
        ]);
        
        foreach ($this->imageData as $index => $imageInfo) {
            try {
                $imagePath = $imageInfo['full_path'] ?? null;
                
                if (!$imagePath || !file_exists($imagePath)) {
                    $possiblePaths = [
                        '/home/aipter5/public_html/public/TradeMarksLogo/' . $imageInfo['path'],
                        public_path('public/TradeMarksLogo/' . $imageInfo['path']),
                        public_path('TradeMarksLogo/' . $imageInfo['path']),
                        base_path('public/public/TradeMarksLogo/' . $imageInfo['path']),
                        base_path('public/TradeMarksLogo/' . $imageInfo['path']),
                    ];
                    
                    foreach ($possiblePaths as $path) {
                        if (file_exists($path) && is_readable($path)) {
                            $imagePath = $path;
                            break;
                        }
                    }
                }
                
                if (!$imagePath || !file_exists($imagePath)) {
                    \Log::warning('ClientTrademarksExport: Image file not found in drawings', [
                        'index' => $index,
                        'filename' => $imageInfo['path'],
                        'expected_row' => $imageInfo['row']
                    ]);
                    continue;
                }
                
                $drawing = new Drawing();
                $drawing->setName('Logo_' . ($index + 1));
                $drawing->setDescription('Trademark Logo');
                $drawing->setPath($imagePath);
                
                $columnLetter = chr(65 + $imageInfo['column']);
                $rowNumber = $imageInfo['row'];
                $coordinate = $columnLetter . $rowNumber;
                
                $drawing->setCoordinates($coordinate);
                
                // CRITICAL: Disable proportional resizing to force exact dimensions
                $drawing->setResizeProportional(false);
                
                // Set fixed dimensions for all logos
                $drawing->setWidth(self::LOGO_WIDTH);
                $drawing->setHeight(self::LOGO_HEIGHT);
                $drawing->setWidthAndHeight(self::LOGO_WIDTH, self::LOGO_HEIGHT);
                
                // Center the image within the cell with padding
                $drawing->setOffsetX(self::LOGO_PADDING);
                $drawing->setOffsetY(self::LOGO_PADDING);
                
                $drawings[] = $drawing;
                
                \Log::info('ClientTrademarksExport: Successfully added drawing', [
                    'index' => $index,
                    'coordinate' => $coordinate,
                    'dimensions' => self::LOGO_WIDTH . 'x' . self::LOGO_HEIGHT,
                    'offsets' => self::LOGO_PADDING . 'px',
                    'file' => $imageInfo['path']
                ]);
                
            } catch (\Exception $e) {
                \Log::error('ClientTrademarksExport: Error creating drawing', [
                    'index' => $index,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                    'image_info' => $imageInfo
                ]);
            }
        }
        
        \Log::info('ClientTrademarksExport: Finished processing drawings', [
            'total_images' => count($this->imageData),
            'successful_drawings' => count($drawings)
        ]);
        
        return $drawings;
    }

    public function styles(Worksheet $sheet)
    {
        $columnCount = count($this->selectedColumns) + 1;
        $lastColumnLetter = chr(64 + $columnCount);
        
        $sheet->insertNewRowBefore(1, 2);
        
        // ROW 1: Statement header
        if ($this->exportAll) {
            $statement = "Statement of {$this->clientName}'s All Trademarks";
        } else {
            $statement = "Statement of {$this->clientName}'s trademarks from {$this->startDate} until {$this->endDate}";
        }
        
        $sheet->mergeCells("A1:{$lastColumnLetter}1");
        $sheet->setCellValue('A1', $statement);
        
        $sheet->getStyle('A1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 14,
                'color' => ['rgb' => '000000']
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E8F4F8']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ]
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        // ROW 2: Column headers
        $headers = ['No.'];
        foreach ($this->selectedColumns as $columnKey) {
            if (isset($this->availableColumns[$columnKey])) {
                $headers[] = $this->availableColumns[$columnKey]['header'];
            }
        }
        
        $col = 0;
        foreach ($headers as $header) {
            $columnLetter = chr(65 + $col);
            $sheet->setCellValue("{$columnLetter}2", $header);
            $col++;
        }
        
        $sheet->getStyle("A2:{$lastColumnLetter}2")->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4472C4']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER
            ]
        ]);

        $statusColumnIndex = null;
        if (in_array('status', $this->selectedColumns)) {
            $statusColumnIndex = array_search('status', $this->selectedColumns) + 1;
            $colorMap = DB::table('methodes')
                ->whereNotNull('color')
                ->pluck('color', '_methode_name')
                ->toArray();
        }

        $logoColumnIndex = null;
        if (in_array('logo', $this->selectedColumns)) {
            $logoColumnIndex = array_search('logo', $this->selectedColumns) + 1;
        }

        try {
            $data = $this->collection();
            $row = 3;

            foreach ($data as $item) {
                // Set uniform row height for all rows when logo column exists
                if ($logoColumnIndex !== null) {
                    $sheet->getRowDimension($row)->setRowHeight(self::EXCEL_ROW_HEIGHT);
                } else {
                    $sheet->getRowDimension($row)->setRowHeight(25);
                }
                
                if ($statusColumnIndex !== null && $statusColumnIndex !== false) {
                    $statusColumnLetter = chr(65 + $statusColumnIndex);
                    $statusCell = "{$statusColumnLetter}{$row}";
                    $status = $item[$statusColumnIndex] ?? null;

                    if ($status && isset($colorMap[$status])) {
                        $color = $this->sanitizeColor($colorMap[$status]);
                        
                        if ($this->isValidHexColor($color)) {
                            $textColor = $this->getContrastColor($color);
                            
                            $sheet->getStyle($statusCell)->applyFromArray([
                                'fill' => [
                                    'fillType' => Fill::FILL_SOLID,
                                    'startColor' => ['rgb' => $color]
                                ],
                                'font' => [
                                    'color' => ['rgb' => $textColor],
                                    'bold' => true
                                ],
                                'alignment' => [
                                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                                    'vertical' => Alignment::VERTICAL_CENTER
                                ]
                            ]);
                        }
                    }
                }

                $sheet->getStyle("A{$row}:{$lastColumnLetter}{$row}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                            'color' => ['rgb' => 'CCCCCC']
                        ]
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true
                    ]
                ]);

                $row++;
            }
        } catch (\Exception $e) {
            \Log::error('ClientTrademarksExport: Error applying styles', ['error' => $e->getMessage()]);
        }

        // Set column widths
        for ($i = 0; $i < $columnCount; $i++) {
            $columnLetter = chr(65 + $i);
            
            if ($i === 0) {
                $sheet->getColumnDimension($columnLetter)->setWidth(6);
                $sheet->getColumnDimension($columnLetter)->setAutoSize(false);
            }
            elseif ($i === $logoColumnIndex) {
                // Fixed width for logo column to ensure images fit perfectly
                $sheet->getColumnDimension($columnLetter)->setWidth(self::EXCEL_COL_WIDTH);
                $sheet->getColumnDimension($columnLetter)->setAutoSize(false);
            } else {
                $sheet->getColumnDimension($columnLetter)->setAutoSize(true);
            }
        }
        
        \Log::info('ClientTrademarksExport: Column widths configured', [
            'total_columns' => $columnCount,
            'logo_column_index' => $logoColumnIndex,
            'logo_column_width' => self::EXCEL_COL_WIDTH
        ]);

        return $sheet;
    }

    public function columnWidths(): array
    {
        $widths = [];
        
        $widths['A'] = 6;
        
        $columnLetter = 'B';
        foreach ($this->selectedColumns as $columnKey) {
            if ($columnKey === 'logo') {
                $widths[$columnLetter] = self::EXCEL_COL_WIDTH;
            }
            $columnLetter++;
        }
        return $widths;
    }

    private function sanitizeColor($color)
    {
        return strtoupper(ltrim($color, '#'));
    }

    private function isValidHexColor($color)
    {
        return preg_match('/^[0-9A-F]{6}$/i', $color);
    }

    private function getContrastColor($hexColor)
    {
        $r = hexdec(substr($hexColor, 0, 2));
        $g = hexdec(substr($hexColor, 2, 2));
        $b = hexdec(substr($hexColor, 4, 2));

        $luminance = (0.2126 * $r + 0.7152 * $g + 0.0722 * $b) / 255;
        
        return $luminance > 0.6 ? '000000' : 'FFFFFF';
    }
}