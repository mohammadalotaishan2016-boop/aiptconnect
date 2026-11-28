<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class CountriesTrademarksExport implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths, WithEvents
{
    protected $data;

    public function __construct($data)
    {
        $this->data = collect($data);
    }

    public function collection()
    {
        return $this->data;
    }

    public function headings(): array
    {
        return [
            'Country ID',
            'Country Name',
            'Country Code',
            'Total Trademarks',
            'Recent (30 days)',
            'Percentage',
            'First Ticket Date',
            'Last Ticket Date'
        ];
    }

    public function map($row): array
    {
        return [
            $row['Country ID'],
            $row['Country Name'],
            $row['Country Code'],
            $row['Total Trademarks'],
            $row['Recent (30 days)'],
            $row['Percentage'],
            $row['First Ticket Date'],
            $row['Last Ticket Date']
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 12, // Country ID
            'B' => 25, // Country Name
            'C' => 15, // Country Code
            'D' => 18, // Total Trademarks
            'E' => 18, // Recent (30 days)
            'F' => 12, // Percentage
            'G' => 18, // First Ticket Date
            'H' => 18, // Last Ticket Date
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Style the header row
            1 => [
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
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                
                // Get the highest row and column
                $highestRow = $sheet->getHighestRow();
                $highestColumn = $sheet->getHighestColumn();
                
                // Apply borders to all cells
                $sheet->getStyle('A1:' . $highestColumn . $highestRow)->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '000000']
                        ]
                    ]
                ]);
                
                // Center align all data cells
                $sheet->getStyle('A2:' . $highestColumn . $highestRow)->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);
                
                // Auto-fit row heights
                foreach ($sheet->getRowIterator() as $row) {
                    $sheet->getRowDimension($row->getRowIndex())->setRowHeight(-1);
                }
                
                // Add summary row
                $summaryRow = $highestRow + 2;
                $sheet->setCellValue('A' . $summaryRow, 'SUMMARY');
                $sheet->setCellValue('B' . $summaryRow, 'Total Countries: ' . ($highestRow - 1));
                $sheet->setCellValue('C' . $summaryRow, 'Total Trademarks: ' . $this->data->sum('Total Trademarks'));
                
                // Style summary row
                $sheet->getStyle('A' . $summaryRow . ':C' . $summaryRow)->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'E7E6E6']
                    ]
                ]);
            }
        ];
    }
}
