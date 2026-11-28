<?php

namespace Modules\TradeMarks\Services\EmailSync;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class MicrosoftGraphMailClient implements MailInboxClientInterface
{
    protected string $tenantId;
    protected string $clientId;
    protected string $clientSecret;
    protected string $graphBase;

    public function __construct()
    {
        $cfg = config('trademarks.microsoft_mail', []);
        $this->tenantId = (string) ($cfg['tenant_id'] ?? '');
        $this->clientId = (string) ($cfg['client_id'] ?? '');
        $this->clientSecret = (string) ($cfg['client_secret'] ?? '');
        $this->graphBase = rtrim((string) ($cfg['graph_base_url'] ?? 'https://graph.microsoft.com/v1.0'), '/');
    }

    public function providerName(): string
    {
        return 'microsoft';
    }

    public function isConfigured(): bool
    {
        return $this->tenantId !== ''
            && $this->clientId !== ''
            && $this->clientSecret !== ''
            && $this->mailbox() !== ''
            && $this->mailboxLooksLikeMicrosoft365();
    }

    /**
     * Graph Mail.Read only works for Microsoft 365 / Exchange Online mailboxes,
     * not Gmail, Yahoo, or other providers.
     */
    public function mailboxLooksLikeMicrosoft365(): bool
    {
        $mailbox = strtolower($this->mailbox());
        if ($mailbox === '' || !str_contains($mailbox, '@')) {
            return false;
        }

        $domain = substr($mailbox, strpos($mailbox, '@') + 1);
        $nonMicrosoft = ['gmail.com', 'googlemail.com', 'yahoo.com', 'hotmail.com', 'outlook.com', 'live.com'];

        return !in_array($domain, $nonMicrosoft, true);
    }

    /**
     * @return array<int, string>
     */
    public function configurationProblems(): array
    {
        $problems = [];

        if ($this->tenantId === '') {
            $problems[] = 'TM_MS_TENANT_ID is missing.';
        }
        if ($this->clientId === '') {
            $problems[] = 'TM_MS_CLIENT_ID is missing.';
        }
        if ($this->clientSecret === '') {
            $problems[] = 'TM_MS_CLIENT_SECRET is missing.';
        }
        if ($this->mailbox() === '') {
            $problems[] = 'TM_EMAIL_MAILBOX (or TM_MS_MAILBOX) is missing.';
        } elseif (!$this->mailboxLooksLikeMicrosoft365()) {
            $problems[] = 'TM_MS_MAILBOX must be a Microsoft 365 work mailbox (e.g. trademarks@yourcompany.com), not Gmail or personal Outlook.';
        }

        return $problems;
    }

    protected function authFailureHint(string $error, string $description): string
    {
        if (str_contains($description, 'AADSTS90002') || str_contains($description, 'not found')) {
            return 'Tenant ID is wrong or the Azure directory does not exist. Copy Tenant ID from Azure Portal → Microsoft Entra ID → Overview.';
        }
        if (str_contains($description, 'AADSTS7000215') || str_contains($description, 'invalid_client')) {
            return 'Client secret is invalid or expired. Create a new secret under App registration → Certificates & secrets.';
        }
        if (str_contains($description, 'AADSTS700016') || str_contains($description, 'was not found in the directory')) {
            return 'Client ID does not belong to this tenant. Register the app in the same Entra tenant as the mailbox.';
        }
        if ($error === 'unauthorized_client') {
            return 'Add Microsoft Graph Application permission Mail.Read and grant admin consent.';
        }

        return '';
    }

    public function mailbox(): string
    {
        return (string) config('trademarks.email_sync.mailbox', config('trademarks.microsoft_mail.mailbox', ''));
    }

    public function getAccessToken(): string
    {
        $cacheKey = 'trademarks_ms_graph_token_' . md5($this->clientId);

        return Cache::remember($cacheKey, 50 * 60, function () {
            $response = Http::asForm()->post(
                "https://login.microsoftonline.com/{$this->tenantId}/oauth2/v2.0/token",
                [
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret,
                    'scope' => 'https://graph.microsoft.com/.default',
                    'grant_type' => 'client_credentials',
                ]
            );

            if (!$response->successful()) {
                $azureError = (string) ($response->json('error') ?? '');
                $azureDescription = (string) ($response->json('error_description') ?? $response->body());

                Log::error('Microsoft Graph token request failed', [
                    'status' => $response->status(),
                    'error' => $azureError,
                    'description' => $azureDescription,
                ]);

                $hint = $this->authFailureHint($azureError, $azureDescription);
                throw new RuntimeException(
                    'Microsoft Graph authentication failed'
                    . ($azureError !== '' ? " [{$azureError}]" : '')
                    . ': ' . mb_substr($azureDescription, 0, 300)
                    . ($hint !== '' ? ' — ' . $hint : '')
                );
            }

            $token = (string) ($response->json('access_token') ?? '');
            if ($token === '') {
                throw new RuntimeException('Microsoft Graph returned an empty access token.');
            }

            return $token;
        });
    }

    /**
     * @return array{messages: array<int, array<string, mixed>>, cursor: string|null, removed_ids: array<int, string>}
     */
    public function fetchMessages(?string $cursor = null, int $limit = 50): array
    {
        $result = $this->fetchGraphMessages($cursor, $limit);

        return [
            'messages' => $result['messages'],
            'cursor' => $result['delta_link'],
            'removed_ids' => $result['removed_ids'],
        ];
    }

    /**
     * @return array{messages: array<int, array<string, mixed>>, delta_link: string|null, removed_ids: array<int, string>}
     */
    protected function fetchGraphMessages(?string $deltaLink = null, int $top = 50): array
    {
        $mailbox = rawurlencode($this->mailbox());
        $url = $deltaLink ?: "{$this->graphBase}/users/{$mailbox}/mailFolders/inbox/messages/delta";

        if (!$deltaLink) {
            $url .= '?' . http_build_query([
                '$top' => $top,
                '$select' => implode(',', [
                    'id',
                    'internetMessageId',
                    'conversationId',
                    'subject',
                    'bodyPreview',
                    'body',
                    'from',
                    'toRecipients',
                    'ccRecipients',
                    'receivedDateTime',
                ]),
            ]);
        }

        $token = $this->getAccessToken();
        $messages = [];
        $removedIds = [];
        $nextDelta = null;
        $nextUrl = $url;

        while ($nextUrl) {
            $response = Http::withToken($token)
                ->timeout(60)
                ->get($nextUrl);

            if (!$response->successful()) {
                Log::error('Microsoft Graph messages fetch failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'url' => $nextUrl,
                ]);
                throw new RuntimeException('Failed to fetch emails from Microsoft Graph.');
            }

            $payload = $response->json();
            foreach ((array) ($payload['value'] ?? []) as $item) {
                if (isset($item['@removed'])) {
                    $removedIds[] = (string) ($item['id'] ?? '');
                    continue;
                }
                $messages[] = $this->normalizeMessage($item);
            }

            $nextUrl = $payload['@odata.nextLink'] ?? null;
            $nextDelta = $payload['@odata.deltaLink'] ?? $nextDelta;
        }

        return [
            'messages' => $messages,
            'delta_link' => $nextDelta,
            'removed_ids' => array_values(array_filter($removedIds)),
        ];
    }

    /**
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    protected function normalizeMessage(array $item): array
    {
        $bodyContent = (string) data_get($item, 'body.content', '');
        $bodyType = strtolower((string) data_get($item, 'body.contentType', 'text'));

        $bodyText = $bodyType === 'html'
            ? html_entity_decode(strip_tags($bodyContent), ENT_QUOTES | ENT_HTML5, 'UTF-8')
            : $bodyContent;

        $bodyHtml = $bodyType === 'html' ? $bodyContent : '';

        return [
            'graph_message_id' => (string) ($item['id'] ?? ''),
            'internet_message_id' => (string) ($item['internetMessageId'] ?? ''),
            'conversation_id' => (string) ($item['conversationId'] ?? ''),
            'subject' => (string) ($item['subject'] ?? ''),
            'body_preview' => (string) ($item['bodyPreview'] ?? ''),
            'body_text' => trim($bodyText),
            'body_html' => $bodyHtml !== '' ? $bodyHtml : null,
            'from_email' => strtolower((string) data_get($item, 'from.emailAddress.address', '')),
            'from_name' => (string) data_get($item, 'from.emailAddress.name', ''),
            'to_emails' => $this->mapRecipients((array) ($item['toRecipients'] ?? [])),
            'cc_emails' => $this->mapRecipients((array) ($item['ccRecipients'] ?? [])),
            'received_at' => (string) ($item['receivedDateTime'] ?? ''),
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $recipients
     * @return array<int, array{email: string, name: string}>
     */
    protected function mapRecipients(array $recipients): array
    {
        $mapped = [];
        foreach ($recipients as $recipient) {
            $email = strtolower((string) data_get($recipient, 'emailAddress.address', ''));
            if ($email === '') {
                continue;
            }
            $mapped[] = [
                'email' => $email,
                'name' => (string) data_get($recipient, 'emailAddress.name', ''),
            ];
        }

        return $mapped;
    }
}
