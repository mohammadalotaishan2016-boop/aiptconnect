<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExcelGeneratorController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:recogniser-use', ['only' => ['downloadSampleExcel']]);

        // No authentication middleware for public downloads
    }

    public function downloadSampleExcel()
    {
        return Excel::download(new SampleProductsExport, 'sample_products.xlsx');
    }
}

class SampleProductsExport implements FromArray, WithHeadings, WithStyles, ShouldAutoSize
{
    public function array(): array
    {
        return [
            ['', '', '', '', ''],
            ['', 'Abrading instruments [hand instruments]', 'AB001', '', 8],
            ['', 'Hand tools and equipment', 'HT002', '', 8],
            ['', 'Electronic devices', 'ED003', '', 9],
            ['', 'Shampoo and hair care products', 'SH004', '', 3],
            ['', 'Soap and cleaning products', 'SP005', '', 3],
            ['', 'Perfume and fragrances', 'PF006', '', 3],
            ['', 'Coffee and beverages', 'CF007', '', 30],
            ['', 'Tea and herbal products', 'TE008', '', 30],
            ['', 'Milk and dairy products', 'ML009', '', 29],
            ['', 'Water and drinks', 'WT010', '', 32],
            ['', 'Clothing and apparel', 'CL011', '', 25],
            ['', 'Footwear and shoes', 'FW012', '', 25],
            ['', 'Jewelry and accessories', 'JW013', '', 14],
            ['', 'Cosmetics and beauty products', 'CM014', '', 3],
            ['', 'Pharmaceutical products', 'PH015', '', 5],
            ['', 'Food and nutrition', 'FD016', '', 29],
            ['', 'Automotive parts', 'AP017', '', 12],
            ['', 'Computer software', 'CS018', '', 9],
            ['', 'Sports equipment', 'SE019', '', 28],
            ['', 'Musical instruments', 'MI020', '', 15],
        ];
    }

    public function headings(): array
    {
        return [
            'id',
            'en',
            'number',
            'ar',
            'class'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            // Style the header row
            1 => [
                'font' => [
                    'bold' => true,
                    'size' => 12,
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'color' => ['rgb' => 'E0E0E0'],
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    ],
                ],
            ],
            // Style the data rows
            'A:E' => [
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    ],
                ],
            ],
        ];
    }
}
