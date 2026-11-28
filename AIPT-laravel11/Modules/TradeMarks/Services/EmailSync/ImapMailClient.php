<?php

namespace Modules\TradeMarks\Services\EmailSync;

use Illuminate\Support\Facades\Log;
use RuntimeException;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Message;

/**
 * Universal inbox reader via IMAP — works with Gmail, Yahoo, cPanel, Exchange IMAP, etc.
 */
class ImapMailClient implements MailInboxClientInterface
{
    public function providerName(): string
    {
        return 'imap';
    }

    public function mailbox(): string
    {
        return (string) config('trademarks.email_sync.mailbox', '');
    }

    public function isConfigured(): bool
    {
        return empty($this->configurationProblems());
    }

    /**
     * @return array<int, string>
     */
    public function configurationProblems(): array
    {
        $problems = [];
        $cfg = (array) config('trademarks.email_sync.imap', []);

        if ($this->mailbox() === '') {
            $problems[] = 'TM_EMAIL_MAILBOX is missing.';
        }
        if (empty($cfg['username'])) {
            $problems[] = 'TM_IMAP_USERNAME is missing.';
        }
        if (empty($cfg['password'])) {
            $problems[] = 'TM_IMAP_PASSWORD is missing (use a Gmail App Password, not your login password).';
        }
        if (empty($cfg['host'])) {
            $problems[] = 'TM_IMAP_HOST is missing.';
        }

        return $problems;
    }

    /**
     * @return array{messages: array<int, array<string, mixed>>, cursor: string|null, removed_ids: array<int, string>}
     */
    public function fetchMessages(?string $cursor = null, int $limit = 50): array
    {
        $cfg = (array) config('trademarks.email_sync.imap', []);
        $lastUid = $this->parseCursor($cursor);

        try {
            $client = (new ClientManager())->make([
                'host' => $cfg['host'],
                'port' => (int) ($cfg['port'] ?? 993),
                'encryption' => $cfg['encryption'] ?? 'ssl',
                'validate_cert' => (bool) ($cfg['validate_cert'] ?? true),
                'username' => $cfg['username'],
                'password' => $cfg['password'],
                'protocol' => 'imap',
                'timeout' => 30,
            ]);

            $client->connect();
            $folder = $client->getFolder($cfg['folder'] ?? 'INBOX');

            // Gmail rejects quoted UID ranges (e.g. UID "123:*"). Use ALL + PHP-side UID filter.
            $fetchLimit = min(200, max($limit, $limit + ($lastUid > 0 ? 25 : 0)));
            $collection = $folder->query()
                ->all()
                ->limit($fetchLimit, 1)
                ->fetchOrderDesc()
                ->softFail(true)
                ->get();

            $messages = [];
            $maxUid = $lastUid;

            foreach ($collection as $message) {
                if (!$message instanceof Message) {
                    continue;
                }

                $uid = (int) $message->getUid();
                if ($uid <= 0) {
                    continue;
                }

                if ($lastUid > 0 && $uid <= $lastUid) {
                    continue;
                }

                if ($uid > $maxUid) {
                    $maxUid = $uid;
                }

                $messages[] = $this->normalizeMessage($message, $uid);

                if (count($messages) >= $limit) {
                    break;
                }
            }

            $client->disconnect();

            // Process oldest-first so trademark updates follow email chronology.
            usort($messages, function (array $a, array $b) {
                return strtotime((string) ($a['received_at'] ?? '')) <=> strtotime((string) ($b['received_at'] ?? ''));
            });

            return [
                'messages' => $messages,
                'cursor' => $maxUid > $lastUid ? $this->buildCursor($maxUid) : $cursor,
                'removed_ids' => [],
            ];
        } catch (\Throwable $e) {
            Log::error('IMAP mail fetch failed', ['error' => $e->getMessage()]);
            $hint = str_contains(strtolower($e->getMessage()), 'authenticate')
                ? ' Check TM_IMAP_USERNAME / TM_IMAP_PASSWORD (Gmail requires an App Password).'
                : '';
            throw new RuntimeException('IMAP connection failed: ' . $e->getMessage() . $hint);
        }
    }

    protected function normalizeMessage(Message $message, int $uid): array
    {
        $from = $message->getFrom()?->first();
        $bodyHtml = (string) ($message->getHTMLBody() ?? '');
        $bodyText = (string) ($message->getTextBody() ?? '');
        if ($bodyText === '' && $bodyHtml !== '') {
            $bodyText = html_entity_decode(strip_tags($bodyHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $receivedAt = now()->toIso8601String();
        try {
            $dateAttr = $message->getDate();
            if ($dateAttr) {
                $receivedAt = $dateAttr->toDate()->format('c');
            }
        } catch (\Throwable) {
            // keep default
        }

        return [
            'graph_message_id' => 'imap:' . $uid . ':' . md5((string) $message->getMessageId()),
            'internet_message_id' => (string) ($message->getMessageId() ?? ''),
            'conversation_id' => null,
            'subject' => (string) ($message->getSubject() ?? ''),
            'body_preview' => mb_substr(trim($bodyText), 0, 500),
            'body_text' => trim($bodyText),
            'body_html' => $bodyHtml !== '' ? $bodyHtml : null,
            'from_email' => strtolower((string) ($from?->mail ?? '')),
            'from_name' => (string) ($from?->personal ?? ''),
            'to_emails' => $this->mapAddresses($message->getTo()),
            'cc_emails' => $this->mapAddresses($message->getCc()),
            'received_at' => $receivedAt,
        ];
    }

    /**
     * @param mixed $addresses
     * @return array<int, array{email: string, name: string}>
     */
    protected function mapAddresses($addresses): array
    {
        $mapped = [];
        if (!$addresses) {
            return $mapped;
        }

        // webklex returns an Attribute object whose Address values are only
        // exposed via toArray()/get() — iterating the Attribute itself yields nothing.
        if (is_object($addresses) && method_exists($addresses, 'toArray')) {
            $addresses = $addresses->toArray();
        }

        if (!is_iterable($addresses)) {
            $addresses = [$addresses];
        }

        foreach ($addresses as $address) {
            $email = strtolower((string) ($address->mail ?? ($address->email ?? '')));
            if ($email === '') {
                continue;
            }
            $mapped[] = [
                'email' => $email,
                'name' => (string) ($address->personal ?? ($address->name ?? '')),
            ];
        }

        return $mapped;
    }

    protected function buildCursor(int $uid): string
    {
        return 'imap:' . $uid;
    }

    protected function parseCursor(?string $cursor): int
    {
        if ($cursor && str_starts_with($cursor, 'imap:')) {
            return max(0, (int) substr($cursor, 5));
        }

        return 0;
    }
}
