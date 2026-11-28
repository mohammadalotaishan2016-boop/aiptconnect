<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * Colours and formats shared by the trademark statistics Excel sheets (same palette as the PDF).
 */
final class TrademarkStatisticsStyle
{
    public const NAVY = '1F3864';
    public const BLUE = '2E75B6';
    public const SKY = 'DDEBF7';
    public const ICE = 'F3F7FC';
    public const GOLD = 'FFC000';
    public const LINE = 'C9D3E0';
    public const TEXT = '1F2D3D';
    public const MUTED = '6B7A90';

    public const NUMBER = '#,##0';
    /** Zero counts are shown as a dash; the cell value stays 0. */
    public const COUNT = '#,##0;-#,##0;"–"';
    public const CHANGE = '+#,##0;-#,##0;0';
    public const PERCENT = '0.0"%"';

    public static function subtitle(): array
    {
        return [
            'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => self::MUTED]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ];
    }

    public static function sectionTitle(): array
    {
        return [
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => self::NAVY]],
            'alignment' => ['vertical' => Alignment::VERTICAL_BOTTOM],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::GOLD]]],
        ];
    }

    public static function header(): array
    {
        return [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::NAVY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::NAVY]]],
        ];
    }

    public static function body(bool $striped): array
    {
        return [
            'font' => ['color' => ['rgb' => self::TEXT]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $striped ? self::ICE : 'FFFFFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => self::LINE]]],
        ];
    }

    public static function total(): array
    {
        return [
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::BLUE]],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::NAVY]]],
        ];
    }

    public static function grand(): array
    {
        return [
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => self::NAVY]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::GOLD]],
        ];
    }
}
