<?php

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Cleans rich-text HTML (Summernote) before it is saved or shown: keeps the formatting (bold, lists, tables, colours,
 * links, pasted images) and drops scripts, on* attributes and javascript: links.
 */
final class HtmlSanitizer
{
    private static ?HTMLPurifier $purifier = null;

    public static function clean(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        if (self::$purifier === null) {
            $config = HTMLPurifier_Config::createDefault();
            $config->set('Cache.SerializerPath', storage_path('framework/cache'));
            // data: keeps the images Summernote pastes as base64
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true, 'data' => true]);
            $config->set('Attr.AllowedFrameTargets', ['_blank']);
            self::$purifier = new HTMLPurifier($config);
        }

        return self::$purifier->purify($html);
    }

    /**
     * Safe HTML for a page: formatted editor content stays formatted, older plain text keeps its line breaks.
     */
    public static function forDisplay(?string $html): string
    {
        $html = (string) $html;
        if (trim($html) === '') {
            return '';
        }

        if ($html === strip_tags($html)) {
            return nl2br(e($html));
        }

        return self::clean($html);
    }
}
