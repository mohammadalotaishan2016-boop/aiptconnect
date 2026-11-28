<?php

namespace Modules\TradeMarks\Services\EmailSync;

interface MailInboxClientInterface
{
    public function providerName(): string;

    public function mailbox(): string;

    public function isConfigured(): bool;

    /**
     * @return array<int, string>
     */
    public function configurationProblems(): array;

    /**
     * @return array{
     *   messages: array<int, array<string, mixed>>,
     *   cursor: string|null,
     *   removed_ids: array<int, string>
     * }
     */
    public function fetchMessages(?string $cursor = null, int $limit = 50): array;
}
