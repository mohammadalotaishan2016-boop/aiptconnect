<?php

namespace Modules\Tasks\Support;

use Illuminate\Http\UploadedFile;

/**
 * Validation for browser MediaRecorder voice uploads (incl. Windows Edge/Chrome quirks).
 */
class VoiceRecordingRules
{
    /** @return array<int, string> */
    public static function arrayRules(int $maxFiles = 5): array
    {
        return ['nullable', 'array', 'max:' . $maxFiles];
    }

    /** @return array<int, mixed> */
    public static function fileRules(int $maxKilobytes = 20480): array
    {
        return [
            'file',
            'max:' . $maxKilobytes,
            function (string $attribute, UploadedFile $value, \Closure $fail): void {
                if (! self::isAcceptable($value)) {
                    $fail('The voice recording must be a supported audio format (WebM, OGG, MP3, MP4, or WAV).');
                }
            },
        ];
    }

    public static function isAcceptable(UploadedFile $file): bool
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');
        if (in_array($ext, self::allowedExtensions(), true)) {
            return true;
        }

        $name = strtolower($file->getClientOriginalName());
        if (preg_match('/\.(webm|ogg|oga|mp3|mp4|m4a|wav|weba)$/', $name)) {
            return true;
        }

        foreach (self::normalizedMimes($file) as $mime) {
            if (in_array($mime, self::allowedMimes(), true)) {
                return true;
            }
            if (str_starts_with($mime, 'audio/')) {
                return true;
            }
            if ($mime === 'video/webm' || $mime === 'video/ogg') {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    private static function normalizedMimes(UploadedFile $file): array
    {
        $mimes = [];
        foreach ([$file->getClientMimeType(), $file->getMimeType()] as $raw) {
            $raw = strtolower(trim((string) $raw));
            if ($raw === '') {
                continue;
            }
            $mimes[] = explode(';', $raw)[0];
        }

        return array_values(array_unique($mimes));
    }

    /** @return list<string> */
    private static function allowedMimes(): array
    {
        return [
            'audio/webm',
            'video/webm',
            'audio/ogg',
            'video/ogg',
            'application/ogg',
            'audio/mpeg',
            'audio/mp3',
            'audio/mp4',
            'audio/x-m4a',
            'audio/aac',
            'audio/wav',
            'audio/x-wav',
            'audio/wave',
            'application/octet-stream',
        ];
    }

    /** @return list<string> */
    private static function allowedExtensions(): array
    {
        return ['webm', 'ogg', 'oga', 'mp3', 'mpeg', 'mp4', 'm4a', 'wav', 'weba'];
    }
}
