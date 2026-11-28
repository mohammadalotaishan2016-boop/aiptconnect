<?php

namespace Modules\TaskOps\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\TaskOps\Entities\WorkItem;

/**
 * Optional outbound pings (Telegram bot). Configure TASKOPS_TELEGRAM_BOT_TOKEN + TASKOPS_TELEGRAM_CHAT_ID.
 */
class TaskOpsOutboundNotifier
{
    public function notifyAssigneeIfConfigured(WorkItem $workItem): void
    {
        $token = config('taskops.telegram_bot_token', env('TASKOPS_TELEGRAM_BOT_TOKEN'));
        $chatId = config('taskops.telegram_default_chat_id', env('TASKOPS_TELEGRAM_CHAT_ID'));

        if (! $token || ! $chatId) {
            return;
        }

        $url = route('taskops.work-items.show', $workItem);
        $text = 'TaskOps: '.$workItem->reference."\n".$workItem->title."\n".$url;

        try {
            Http::timeout(5)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $text,
            ]);
        } catch (\Throwable $e) {
            Log::warning('TaskOps Telegram notify failed', ['e' => $e->getMessage()]);
        }
    }
}
