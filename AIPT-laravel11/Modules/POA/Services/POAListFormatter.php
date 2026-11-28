<?php

namespace Modules\POA\Services;

class POAListFormatter
{
    /**
     * Format a list of labels with Oxford-comma style.
     *
     * @param  array<int, string>  $items
     */
    public function formatEn(array $items): string
    {
        $items = array_values(array_filter($items));

        if (count($items) === 0) {
            return '';
        }

        if (count($items) === 1) {
            return $items[0];
        }

        if (count($items) === 2) {
            return $items[0] . ' and ' . $items[1];
        }

        $last = array_pop($items);

        return implode(', ', $items) . ' and ' . $last;
    }

    /**
     * @param  array<int, string>  $items
     */
    public function formatAr(array $items): string
    {
        $items = array_values(array_filter($items));

        if (count($items) === 0) {
            return '';
        }

        if (count($items) === 1) {
            return $items[0];
        }

        if (count($items) === 2) {
            return $items[0] . ' و' . $items[1];
        }

        $last = array_pop($items);

        return implode('، ', $items) . ' و' . $last;
    }

    /**
     * Bullet list used by Legalized (توكيل مصدق) bilingual layout.
     *
     * @param  array<int, string>  $items
     */
    public function formatBullets(array $items, bool $trailingComma = true): string
    {
        $items = array_values(array_filter(array_map('trim', $items)));
        if ($items === []) {
            return '';
        }

        $lastIndex = count($items) - 1;
        $lines = [];
        foreach ($items as $i => $item) {
            $item = rtrim($item, ',،');
            $suffix = ($trailingComma && $i < $lastIndex) ? ',' : '';
            $lines[] = '• ' . $item . $suffix;
        }

        return implode("\n", $lines);
    }

    /**
     * Court-faithful Legalized powers list.
     * EN: commas between items, period on last.
     * AR: Arabic commas (،) between items, period on last.
     *
     * @param  array<int, string>  $items
     */
    public function formatCourtPowerBullets(array $items, string $locale = 'en'): string
    {
        $items = array_values(array_filter(array_map('trim', $items)));
        if ($items === []) {
            return '';
        }

        $lastIndex = count($items) - 1;
        $isAr = $locale === 'ar';
        $lines = [];

        foreach ($items as $i => $item) {
            $item = rtrim($item, " \t.,،");
            if ($i === $lastIndex) {
                $suffix = '.';
            } else {
                $suffix = $isAr ? '،' : ',';
            }
            $lines[] = '• '.$item.$suffix;
        }

        return implode("\n", $lines);
    }
}
