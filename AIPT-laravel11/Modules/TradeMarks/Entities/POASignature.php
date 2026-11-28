<?php

namespace Modules\TradeMarks\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User;

class POASignature extends Model
{
    use HasFactory;

    protected $table = 'poa_signatures';

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return \Modules\TradeMarks\Database\Factories\POASignatureFactory::new();
    }

    protected $fillable = [
        'poa_template_id',
        'document_reference',
        'variables_data',
        'signature_data',
        'signer_name',
        'signer_email',
        'signer_ip',
        'signer_user_agent',
        'signed_at',
        'signed_by',
        'signature_notes',
        'is_verified',
        'verification_code',
    ];

    protected $casts = [
        'variables_data' => 'array',
        'signed_at' => 'datetime',
        'is_verified' => 'boolean',
    ];

    /**
     * Get the template that this signature belongs to
     */
    public function template()
    {
        return $this->belongsTo(POATemplate::class, 'poa_template_id');
    }

    /**
     * Get the user who signed (if authenticated)
     */
    public function signer()
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    /**
     * Generate unique document reference
     */
    public static function generateReference()
    {
        return 'POA-' . strtoupper(uniqid()) . '-' . now()->format('Ymd');
    }

    /**
     * Verify signature with code
     */
    public function verify($code)
    {
        if ($this->verification_code === $code) {
            $this->is_verified = true;
            $this->save();
            return true;
        }
        return false;
    }

    /**
     * Get signature image as data URL
     */
    public function getSignatureImageAttribute()
    {
        return $this->signature_data;
    }
}

