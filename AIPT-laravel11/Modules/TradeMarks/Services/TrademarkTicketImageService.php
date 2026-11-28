<?php

namespace Modules\TradeMarks\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TrademarkTicketImageService
{
    public function updateLogo(int $ticketId, UploadedFile $file, ?string $oldImageName, string $logoDirectory): ?string
    {
        if (!file_exists($logoDirectory) && !mkdir($logoDirectory, 0755, true)) {
            Log::error('Failed to create logo directory in update method', [
                'directory' => $logoDirectory,
            ]);

            return 'Failed to create image directory. Please contact administrator.';
        }

        if (!empty($oldImageName)) {
            $oldFilePath = $logoDirectory . '/' . $oldImageName;
            if (file_exists($oldFilePath)) {
                @copy($oldFilePath, $logoDirectory . '/' . $oldImageName . '.old');
            }
        }

        $extension = $file->extension();
        $filename = 'trademark_' . $ticketId . '.' . $extension;
        $destinationPath = $logoDirectory . '/' . $filename;

        try {
            $fileContent = file_get_contents($file->getRealPath());
            if ($fileContent === false) {
                throw new \RuntimeException('Failed to read uploaded file');
            }

            $bytesWritten = file_put_contents($destinationPath, $fileContent);
            if ($bytesWritten === false) {
                throw new \RuntimeException('Failed to write file to destination: ' . $destinationPath);
            }
            if (!file_exists($destinationPath) || filesize($destinationPath) === 0) {
                throw new \RuntimeException('File not found or empty after write: ' . $destinationPath);
            }

            @chmod($destinationPath, 0644);
            DB::table('trade_mark_tickets')->where('id', $ticketId)->update([
                'img_paths' => $filename,
                'imageexport' => $filename,
            ]);

            Log::info('Trademark image updated successfully', [
                'trademark_id' => $ticketId,
                'filename' => $filename,
                'file_path' => $destinationPath,
                'file_size' => filesize($destinationPath),
                'bytes_written' => $bytesWritten,
            ]);

            return null;
        } catch (\Exception $exception) {
            Log::error('Exception during image update', [
                'trademark_id' => $ticketId,
                'filename' => $filename,
                'logo_directory' => $logoDirectory,
                'destination_path' => $destinationPath,
                'directory_exists' => file_exists($logoDirectory),
                'directory_writable' => is_writable($logoDirectory),
                'exception_message' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString(),
            ]);

            return 'Failed to update image. Please check logs.';
        }
    }
}
