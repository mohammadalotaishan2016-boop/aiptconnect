<?php

namespace Modules\TradeMarks\Services\EmailSync;

use InvalidArgumentException;

class MailInboxClientFactory
{
    public function make(?string $provider = null): MailInboxClientInterface
    {
        $provider = strtolower((string) ($provider ?? config('trademarks.email_sync.provider', 'imap')));

        return match ($provider) {
            'imap' => app(ImapMailClient::class),
            'microsoft' => app(MicrosoftGraphMailClient::class),
            default => throw new InvalidArgumentException("Unknown email sync provider [{$provider}]. Use imap or microsoft."),
        };
    }
}
