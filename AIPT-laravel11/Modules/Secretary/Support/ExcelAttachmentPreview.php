<?php

namespace Modules\Secretary\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Illuminate\Support\Facades\Storage;

/**
 * Turns a stored .xls/.xlsx attachment into plain rows for an on-page preview.
 */
class ExcelAttachmentPreview
{
    public const MAX_ROWS = 3000;

    public const MAX_COLUMNS = 20;

    /**
     * @return array<int, array{title: string, rows: array<int, array<int, string>>, total_rows: int, truncated: bool}>|null
     */
    public static function fromPublicPath(?string $path): ?array
    {
        if (! is_string($path) || $path === '' || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        try {
            $spreadsheet = IOFactory::load(Storage::disk('public')->path($path));
        } catch (\Throwable $e) {
            return null;
        }

        $sheets = [];
        foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
            $totalRows = (int) $sheet->getHighestDataRow();
            $totalColumns = Coordinate::columnIndexFromString($sheet->getHighestDataColumn() ?: 'A');
            $rowCount = min($totalRows, self::MAX_ROWS);
            $columnCount = min(max($totalColumns, 1), self::MAX_COLUMNS);

            $rows = [];
            for ($row = 1; $row <= $rowCount; $row++) {
                $line = [];
                for ($column = 1; $column <= $columnCount; $column++) {
                    $line[] = (string) $sheet->getCell([$column, $row])->getFormattedValue();
                }
                $rows[] = $line;
            }

            $sheets[] = [
                'title' => $sheet->getTitle(),
                'rows' => $rows,
                'total_rows' => $totalRows,
                'truncated' => $totalRows > self::MAX_ROWS || $totalColumns > self::MAX_COLUMNS,
            ];
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return $sheets;
    }
}
