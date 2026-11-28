<?php

namespace Modules\POA\Services;

use Illuminate\Support\Collection;
use Modules\POA\Entities\POAAgent;

class POAAgentFormatter
{
    public function formatEn(Collection $agents): string
    {
        if ($agents->isEmpty()) {
            return '';
        }

        $lines = $agents->map(function (POAAgent $agent) {
            $name = $agent->name_en;
            if ($agent->civil_record_no) {
                $name .= ' civil record No. ' . $agent->civil_record_no;
            }
            if ($agent->company_type_en) {
                $name .= ' (' . $agent->company_type_en . ')';
            }

            return '<strong>'.$name.'</strong> with address at '.$agent->address_en;
        })->values();

        if ($lines->count() === 1) {
            return $lines->first();
        }

        return $lines
            ->map(fn (string $line) => '• ' . $line)
            ->implode("\nand/or\n");
    }

    public function formatAr(Collection $agents): string
    {
        if ($agents->isEmpty()) {
            return '';
        }

        $lines = $agents->map(function (POAAgent $agent) {
            $name = $agent->name_ar ?: $agent->name_en;
            $type = $agent->company_type_ar ?: $agent->company_type_en;
            $address = $agent->address_ar ?: $agent->address_en;

            if ($type) {
                $name .= " ({$type})";
            }
            if ($agent->civil_record_no) {
                $name .= '، سجل مدني رقم ' . $agent->civil_record_no;
            }

            return '<strong>'.$name.'</strong> بالعنوان '.$address;
        })->values();

        if ($lines->count() === 1) {
            return $lines->first();
        }

        return $lines
            ->map(fn (string $line) => '• ' . $line)
            ->implode("\nو/أو\n");
    }
}
