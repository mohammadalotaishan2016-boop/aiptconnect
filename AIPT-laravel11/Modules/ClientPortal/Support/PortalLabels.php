<?php

namespace Modules\ClientPortal\Support;

class PortalLabels
{
    public static function empty(mixed $value): string
    {
        $text = trim((string) $value);

        return $text === '' ? __('clientportal::portal.na') : $text;
    }

    public static function choice(mixed $value): string
    {
        $text = trim((string) $value);
        $key = [
            'active' => 'active',
            'under filing' => 'under_filing',
            'closed' => 'closed',
            'open' => 'open',
            'pending' => 'pending',
            'approved' => 'approved',
            'registered' => 'registered',
            'rejected' => 'rejected',
            'settled' => 'settled',
            'completed' => 'completed',
            'low' => 'low',
            'medium' => 'medium',
            'high' => 'high',
            'urgent' => 'urgent',
            'resolved' => 'resolved',
            'unresolved' => 'unresolved',
            'general' => 'general',
            'trademark' => 'trademarks',
            'patent' => 'patents',
            'litigation case' => 'cases',
        ][strtolower(str_replace('_', ' ', $text))] ?? null;

        return $key ? __('clientportal::portal.'.$key) : ($text === '' ? __('clientportal::portal.na') : $text);
    }
}
