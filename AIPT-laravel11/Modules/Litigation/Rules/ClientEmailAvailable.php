<?php

namespace Modules\Litigation\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Modules\Litigation\Entities\LiClient;

/**
 * The email is not used by another li_client (li_clients.email is unique, soft-deleted rows included).
 * The same client (same name, or the row being edited) may keep its own email.
 */
class ClientEmailAvailable implements ValidationRule
{
    public function __construct(private ?string $clientName = null, private ?int $ignoreId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value)) {
            return;
        }

        $owner = LiClient::withTrashed()->where('email', $value)->first();
        if (! $owner || $owner->id === $this->ignoreId) {
            return;
        }
        if ($this->clientName !== null && strcasecmp(trim($owner->client_name), trim($this->clientName)) === 0) {
            return;
        }

        $fail('This email already belongs to another client. Choose that client from the existing clients list.');
    }
}
