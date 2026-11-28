<?php

namespace Modules\POA\Entities;

use Illuminate\Database\Eloquent\Model;

class POASignature extends Model
{
    protected $table = 'poa_signatures';

    protected $fillable = [
        'poa_template_id', 'poa_document_id', 'document_reference',
        'variables_data', 'signature_data', 'signer_name', 'signer_email',
        'signer_ip', 'signer_user_agent', 'signed_at', 'signed_by',
        'signature_notes', 'is_verified', 'verification_code',
    ];

    protected $casts = [
        'variables_data' => 'array',
        'signed_at' => 'datetime',
        'is_verified' => 'boolean',
    ];

    public function template()
    {
        return $this->belongsTo(POATemplate::class, 'poa_template_id');
    }

    public function document()
    {
        return $this->belongsTo(POADocument::class, 'poa_document_id');
    }

    public function signer()
    {
        return $this->belongsTo(\App\Models\User::class, 'signed_by');
    }

    public static function generateReference(): string
    {
        return POADocument::generateReference();
    }

    public function verify(string $code): bool
    {
        if ($this->verification_code === $code) {
            $this->is_verified = true;
            $this->save();

            return true;
        }

        return false;
    }

    /**
     * Safe data URL for HTML img src (PNG only).
     */
    public function safeSignatureData(): string
    {
        $data = (string) ($this->signature_data ?? '');

        if (! preg_match('/^data:image\/png;base64,([A-Za-z0-9+\/=\s]+)$/u', $data, $matches)) {
            return '';
        }

        $payload = preg_replace('/\s+/', '', $matches[1]);
        $binary = base64_decode($payload, true);

        if ($binary === false || ! str_starts_with($binary, "\x89PNG\r\n\x1a\n")) {
            return '';
        }

        return 'data:image/png;base64,'.$payload;
    }
}
