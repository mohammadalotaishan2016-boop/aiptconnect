<?php

namespace Modules\TradeMarks\Services;

use Illuminate\Support\Facades\Log;

class TrademarkStoreWorkflowService
{
    public function ensureLogoDirectory(): string
    {
        if (str_contains((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), 'public_html')) {
            $logoDirectory = $_SERVER['DOCUMENT_ROOT'] . '/public/TradeMarksLogo';

            Log::info('Production logo directory (using DOCUMENT_ROOT)', [
                'directory' => $logoDirectory,
                'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? null,
                'base_path' => base_path(),
                'public_path' => public_path(),
            ]);
        } else {
            $logoDirectory = public_path('TradeMarksLogo');

            Log::info('Local logo directory', [
                'directory' => $logoDirectory,
                'public_path' => public_path(),
            ]);
        }

        if (!is_dir($logoDirectory) && !mkdir($logoDirectory, 0755, true) && !is_dir($logoDirectory)) {
            $error = error_get_last();
            Log::error('Failed to create logo directory', [
                'directory' => $logoDirectory,
                'error' => $error,
            ]);
            throw new \RuntimeException('Failed to create image directory: ' . ($error['message'] ?? 'Unknown error'));
        }

        if (!is_writable($logoDirectory)) {
            Log::error('Logo directory is not writable', ['directory' => $logoDirectory]);
            throw new \RuntimeException('Image directory is not writable. Please check permissions.');
        }

        return $logoDirectory;
    }
}
