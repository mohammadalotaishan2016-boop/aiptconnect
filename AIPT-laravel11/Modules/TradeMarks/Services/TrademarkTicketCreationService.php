<?php

namespace Modules\TradeMarks\Services;

use App\Models\TrademarkTicketHistory;
use App\Models\User;
use App\Services\TrademarkChangeLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\TradeMarks\Support\TrademarkInput;

class TrademarkTicketCreationService
{
    public function __construct(private TrademarkTicketDataService $ticketDataService)
    {
    }

    public function create(
        array $input,
        UploadedFile $file,
        array $classes,
        string $logoDirectory,
        User $user
    ): array {
        $ticketDataService = $this->ticketDataService;
        $hasApprovalColumns = $ticketDataService->hasApprovalColumns();
        $isManager = $ticketDataService->isManager($user);
        $createdIds = [];
        $failedUploads = [];
        $firstFilePath = null;
        $lastInsertData = null;
        $extension = $file->getClientOriginalExtension();

        foreach ($classes as $class) {
            $insertData = $ticketDataService->buildTicketData($input, $user, $class, $hasApprovalColumns);
            $lastInsertData = $insertData;
            $ticketId = DB::table('trade_mark_tickets')->insertGetId($insertData);
            $createdIds[] = $ticketId;

            Log::info('Trademark record created', [
                'trademark_id' => $ticketId,
                'class' => $class,
            ]);

            $filename = 'trademark_' . $ticketId . '.' . $extension;
            $destinationPath = $logoDirectory . '/' . $filename;
            $fileSaved = false;

            Log::info('Attempting to save file', [
                'trademark_id' => $ticketId,
                'filename' => $filename,
                'destination_path' => $destinationPath,
                'source_path' => $file->getRealPath(),
                'source_exists' => file_exists($file->getRealPath()),
                'source_size' => file_exists($file->getRealPath()) ? filesize($file->getRealPath()) : 0,
            ]);

            if (count($createdIds) === 1) {
                try {
                    $sourceFile = $file->getRealPath();
                    if (!file_exists($sourceFile)) {
                        throw new \RuntimeException('Source file does not exist: ' . $sourceFile);
                    }

                    $fileContent = file_get_contents($sourceFile);
                    if ($fileContent === false) {
                        throw new \RuntimeException('Failed to read uploaded file from: ' . $sourceFile);
                    }

                    Log::info('File content read successfully', [
                        'trademark_id' => $ticketId,
                        'content_length' => strlen($fileContent),
                    ]);

                    $bytesWritten = @file_put_contents($destinationPath, $fileContent);
                    if ($bytesWritten === false) {
                        $error = error_get_last();
                        throw new \RuntimeException(
                            'Failed to write file to: ' . $destinationPath . ' Error: ' . ($error['message'] ?? 'Unknown')
                        );
                    }

                    Log::info('File written to destination', [
                        'trademark_id' => $ticketId,
                        'bytes_written' => $bytesWritten,
                        'destination' => $destinationPath,
                    ]);

                    if (!file_exists($destinationPath)) {
                        throw new \RuntimeException('File does not exist after write: ' . $destinationPath);
                    }
                    $savedSize = filesize($destinationPath);
                    if ($savedSize === 0) {
                        throw new \RuntimeException('File is empty after write: ' . $destinationPath);
                    }

                    $firstFilePath = $destinationPath;
                    $fileSaved = true;
                    @chmod($destinationPath, 0644);
                    DB::table('trade_mark_tickets')->where('id', $ticketId)->update([
                        'imageexport' => '/' . $filename,
                        'img_paths' => $filename,
                    ]);

                    Log::info('First trademark image saved successfully', [
                        'trademark_id' => $ticketId,
                        'filename' => $filename,
                        'file_path' => $destinationPath,
                        'file_size' => $savedSize,
                        'bytes_written' => $bytesWritten,
                    ]);
                } catch (\Exception $exception) {
                    Log::error('Exception during first file save', [
                        'trademark_id' => $ticketId,
                        'filename' => $filename,
                        'logo_directory' => $logoDirectory,
                        'destination_path' => $destinationPath,
                        'directory_exists' => file_exists($logoDirectory),
                        'directory_writable' => is_writable($logoDirectory),
                        'exception_message' => $exception->getMessage(),
                        'exception_file' => $exception->getFile(),
                        'exception_line' => $exception->getLine(),
                    ]);
                    $failedUploads[] = $ticketId;
                }
            } elseif ($firstFilePath && file_exists($firstFilePath)) {
                try {
                    $fileContent = file_get_contents($firstFilePath);
                    if ($fileContent === false) {
                        throw new \RuntimeException('Failed to read first file: ' . $firstFilePath);
                    }

                    $bytesWritten = @file_put_contents($destinationPath, $fileContent);
                    if ($bytesWritten === false) {
                        $error = error_get_last();
                        throw new \RuntimeException('Failed to write copied file: ' . ($error['message'] ?? 'Unknown'));
                    }
                    if (!file_exists($destinationPath)) {
                        throw new \RuntimeException('Copied file does not exist: ' . $destinationPath);
                    }

                    $sourceSize = filesize($firstFilePath);
                    $destinationSize = filesize($destinationPath);
                    if ($destinationSize === 0 || $destinationSize !== $sourceSize) {
                        throw new \RuntimeException(
                            "File size mismatch - source: {$sourceSize} bytes, destination: {$destinationSize} bytes"
                        );
                    }

                    $fileSaved = true;
                    @chmod($destinationPath, 0644);
                    DB::table('trade_mark_tickets')->where('id', $ticketId)->update([
                        'imageexport' => '/' . $filename,
                        'img_paths' => $filename,
                    ]);
                    Log::info('Trademark image copied successfully', [
                        'trademark_id' => $ticketId,
                        'filename' => $filename,
                        'from' => $firstFilePath,
                        'to' => $destinationPath,
                        'file_size' => $destinationSize,
                    ]);
                } catch (\Exception $exception) {
                    Log::error('Exception while copying trademark image', [
                        'trademark_id' => $ticketId,
                        'filename' => $filename,
                        'from' => $firstFilePath,
                        'to' => $destinationPath,
                        'exception_message' => $exception->getMessage(),
                    ]);
                    $failedUploads[] = $ticketId;
                }
            } else {
                Log::error('First trademark file not found for copying', [
                    'first_file_path' => $firstFilePath,
                    'trademark_id' => $ticketId,
                ]);
                $failedUploads[] = $ticketId;
            }

            $historyComment = ' create the trademark ' . (!empty($class) ? '(Class ' . $class . ')' : '');
            $historyComment .= $fileSaved ? ' - Image uploaded successfully' : ' - WARNING: Image upload failed';
            TrademarkTicketHistory::create([
                'type' => 'status update',
                'comment' => $historyComment,
                'status' => $fileSaved ? 'created successfully' : 'created with image error',
                'related_TKT' => $ticketId,
                'added_by' => $user->id,
                'created_at' => now(),
            ]);

            $this->recordInitialDeadline($input, $ticketId, $user->id);
        }

        return [
            'created_ids' => $createdIds,
            'failed_uploads' => $failedUploads,
            'is_manager' => $isManager,
            'last_insert_data' => $lastInsertData,
        ];
    }

    public function logCreated(int $ticketId, array $insertData): void
    {
        try {
            TrademarkChangeLogger::logChanges(
                $ticketId,
                [],
                $insertData,
                'created',
                'Trademark ticket created via store'
            );
        } catch (\Throwable $exception) {
            Log::error('Failed to log trademark creation', [
                'trademark_id' => $ticketId,
                'error' => $exception->getMessage(),
            ]);
        }
    }

    private function recordInitialDeadline(array $input, int $ticketId, int $userId): void
    {
        if ((int) ($input['methode'] ?? 0) !== 6 || !TrademarkInput::filled($input, 'testdate2')) {
            return;
        }

        $ticket = DB::table('trade_mark_tickets')->where('id', $ticketId)->first();
        if (!$ticket) {
            return;
        }

        $deadlineDate = new \DateTime($input['testdate2']);
        $deadlineDate->modify('+2 days');
        $formattedDate = $deadlineDate->format('Y-m-d');
        $preDeadlineDate = (clone $deadlineDate)->sub(new \DateInterval('P2D'));

        DB::table('deadline_dates_messages')->insert([
            'predate' => $preDeadlineDate,
            'date' => $formattedDate,
            'current_status' => 1,
            'noti_to' => $ticket->assigned_to,
            'client_id' => $ticket->client_id,
            'associate_id' => $ticket->associate_id,
            'methode_id' => $ticket->methode_id,
            'country_id' => $ticket->country_id,
            'applicant_id' => $ticket->applicant_id,
            'related_TKT' => $ticketId,
            'added_by' => $userId,
            'created_at' => today(),
        ]);
    }
}
