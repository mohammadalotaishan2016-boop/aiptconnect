<?php

namespace App\Exports;

use Modules\HR\Entities\Employee;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class EmployeesExport implements FromCollection, WithHeadings, WithMapping, WithDrawings, WithEvents
{
    protected $columns;
    protected $isTemplate;

    private $rowIndex = 0;
    private $rowMapping = [];

    const IMAGE_WIDTH = 100;
    const IMAGE_HEIGHT = 100;

    public function __construct(array $columns, bool $isTemplate = false)
    {
        $this->columns = $columns;
        $this->isTemplate = $isTemplate;
    }

    public function collection()
    {
        if ($this->isTemplate) {
            return collect([]);
        }

        return Employee::with('department', 'position')->get();
    }

    public function headings(): array
    {
        return $this->columns;
    }

    public function map($employee): array
    {
        $this->rowIndex++;

        if (!empty($employee->image)) {
            $this->rowMapping[] = [
                'row' => $this->rowIndex,
                'image' => $employee->image
            ];
        }

        $data = [];

        foreach ($this->columns as $column) {

            if ($column === 'image') {
                $data[] = '';
                continue;
            }

            switch ($column) {

                case 'department':
                    $data[] = $employee->department->name ?? '';
                    break;

                case 'position':
                    $data[] = $employee->position->title ?? '';
                    break;

                case 'created_at':
                    $data[] = optional($employee->created_at)->format('Y-m-d');
                    break;

                default:
                    $data[] = $employee->{$column} ?? '';
                    break;
            }
        }

        return $data;
    }

    public function drawings()
    {
        $drawings = [];

        $imageColumnIndex = array_search('image', $this->columns);

        if ($imageColumnIndex === false) {
            return $drawings;
        }

        $colLetter = $this->getExcelColumn($imageColumnIndex);

        foreach ($this->rowMapping as $mapping) {

            $imagePath = public_path('public/employee_images/' . $mapping['image']);

            if (!file_exists($imagePath)) {
                continue;
            }

            $drawing = new Drawing();
            $drawing->setName('Employee Image');
            $drawing->setDescription('Employee Image');
            $drawing->setPath($imagePath);
            $drawing->setResizeProportional(false);

            $drawing->setWidth(self::IMAGE_WIDTH);
            $drawing->setHeight(self::IMAGE_HEIGHT);

            $drawing->setCoordinates($colLetter . ($mapping['row'] + 1));

            // ✔ Centering FIX (stable, no calculations)
            $drawing->setOffsetX(20);
            $drawing->setOffsetY(10);

            $drawings[] = $drawing;
        }

        return $drawings;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {

                $sheet = $event->sheet->getDelegate();

                $totalColumns = count($this->columns);
                $lastRow = $sheet->getHighestRow();

                $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($totalColumns);

                /*
            =========================
            📏 عرض الأعمدة
            =========================
            */
                for ($i = 1; $i <= $totalColumns; $i++) {
                    $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);

                    if ($col === 'B') {
                        // عمود الصورة
                        $sheet->getColumnDimension($col)->setWidth(18);
                    } else {
                        // باقي الأعمدة
                        $sheet->getColumnDimension($col)->setWidth(20);
                    }
                }

                /*
            =========================
            📐 ارتفاع الصفوف
            =========================
            */
                for ($r = 1; $r <= $lastRow; $r++) {
                    $sheet->getRowDimension($r)->setRowHeight(90);
                }

                /*
            =========================
            🎯 توسيط النص
            =========================
            */
                $sheet->getStyle('A1:' . $lastCol . $lastRow)
                    ->getAlignment()
                    ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
                    ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);

                /*
            =========================
            🧾 الهيدر (بدون ألوان)
            =========================
            */
                $sheet->getStyle('A1:' . $lastCol . '1')
                    ->applyFromArray([
                        'font' => [
                            'bold' => true,
                        ],
                        'alignment' => [
                            'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                            'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                        ],
                        'fill' => [
                            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_NONE,
                        ],
                    ]);
            }
        ];
    }

    private function getExcelColumn(int $index): string
    {
        $column = '';
        $index++;

        while ($index > 0) {
            $remainder = ($index - 1) % 26;
            $column = chr(65 + $remainder) . $column;
            $index = (int)(($index - $remainder) / 26);
        }

        return $column;
    }
}
