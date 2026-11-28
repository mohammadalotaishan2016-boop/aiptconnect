<?php

namespace Modules\HR\Entities;

use Illuminate\Database\Eloquent\Relations\{
    BelongsTo,
    MorphTo,
    MorphMany
};
use Modules\HR\Entities\Branch;
use Modules\HR\Entities\Employee;
use App\Traits\Auditable;

/**
 * Document Entity
 * 
 * Manages HR-related documents including:
 * - Employee contracts and agreements
 * - Performance reviews and evaluations
 * - Training certificates and records
 * - Policy documents and handbooks
 * - Compliance and legal documents
 * - File storage and versioning
 */
class Document extends BaseEntity
{
    use Auditable;
    protected $table = 'hr_documents';

    protected $fillable = [
        'title',
        'description',
        'file_name',
        'file_path',
        'file_size',
        'file_type',
        'category',
        'status',
        'access_level',
        'uploaded_by',
        'documentable_id',
        'documentable_type',
        'effective_date',
        'expiry_date',
        'review_date',
        'version',
        'tags',
        'requires_acknowledgment',
        'is_confidential',
        'metadata',
    ];

    protected $casts = [
        'tags' => 'array',
        'metadata' => 'array',
        'is_confidential' => 'boolean',
        'requires_acknowledgment' => 'boolean',
        'expiry_date' => 'date',
        'effective_date' => 'date',
        'review_date' => 'date',
        'file_size' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected $encrypted = [
        'description',
        'rejection_reason',
        'metadata',
    ];

    protected $cached = [
        'file_url',
        'download_url',
        'preview_url',
        'is_expired',
        'needs_review',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Documentable entity (polymorphic)
     */
    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Uploader
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'uploaded_by', 'user_id');
    }

    /**
     * Uploaded By (Employee)
     */
    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'uploaded_by');
    }

    /**
     * Signatures (placeholder for future implementation)
     */
    // public function signatures(): MorphMany
    // {
    //     return $this->morphMany(\Modules\HR\Entities\DocumentSignature::class, 'signable');
    // }

    /**
     * Approver
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'approved_by', 'user_id');
    }

    /**
     * Document versions (placeholder for future implementation)
     */
    // public function versions(): MorphMany
    // {
    //     return $this->morphMany(DocumentVersion::class, 'versionable');
    // }

    /**
     * Document access logs (placeholder for future implementation)
     */
    // public function accessLogs(): MorphMany
    // {
    //     return $this->morphMany(DocumentAccessLog::class, 'loggable');
    // }

    /**
     * Branch this document belongs to
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Accessors & Mutators
    |--------------------------------------------------------------------------
    */

    /**
     * Get file URL
     */
    public function getFileUrlAttribute(): string
    {
        return asset('storage/' . $this->file_path);
    }

    /**
     * Get download URL
     */
    public function getDownloadUrlAttribute(): string
    {
        return route('hr.documents.download', $this->id);
    }

    /**
     * Get preview URL
     */
    public function getPreviewUrlAttribute(): string
    {
        if ($this->isPreviewable()) {
            return route('hr.documents.preview', $this->id);
        }
        
        return $this->download_url;
    }

    /**
     * Check if document is expired
     */
    public function getIsExpiredAttribute(): bool
    {
        return $this->expiry_date && $this->expiry_date->isPast();
    }

    /**
     * Check if document needs review
     */
    public function getNeedsReviewAttribute(): bool
    {
        return $this->effective_date && $this->effective_date->isPast();
    }

    /**
     * Get file size formatted
     */
    public function getFileSizeFormattedAttribute(): string
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * Get document type name
     */
    public function getDocumentTypeNameAttribute(): string
    {
        $types = [
            'contract' => 'Employment Contract',
            'agreement' => 'Agreement',
            'policy' => 'Policy Document',
            'handbook' => 'Employee Handbook',
            'certificate' => 'Certificate',
            'evaluation' => 'Performance Evaluation',
            'review' => 'Performance Review',
            'training' => 'Training Material',
            'compliance' => 'Compliance Document',
            'legal' => 'Legal Document',
            'financial' => 'Financial Document',
            'medical' => 'Medical Document',
            'other' => 'Other Document',
        ];
        
        return $types[$this->document_type] ?? ucfirst($this->document_type);
    }

    /**
     * Get status badge
     */
    public function getStatusBadgeAttribute(): string
    {
        $statuses = [
            'draft' => 'bg-secondary',
            'pending' => 'bg-warning',
            'approved' => 'bg-success',
            'rejected' => 'bg-danger',
            'archived' => 'bg-dark',
            'expired' => 'bg-danger',
        ];
        
        $status = $this->status;
        $badgeClass = $statuses[$status] ?? 'bg-secondary';
        
        return '<span class="badge ' . $badgeClass . '">' . e(ucfirst((string) $status)) . '</span>';
    }

    /**
     * Check if document is previewable
     */
    public function isPreviewable(): bool
    {
        $previewableTypes = [
            'pdf', 'txt', 'doc', 'docx', 'xls', 'xlsx',
            'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'gif'
        ];
        
        return in_array(strtolower($this->file_extension), $previewableTypes);
    }

    /**
     * Check if document is downloadable
     */
    public function isDownloadable(): bool
    {
        return $this->status === 'approved' && !$this->is_expired;
    }

    /**
     * Check if document is editable
     */
    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'pending', 'rejected']);
    }

    /**
     * Check if document can be approved
     */
    public function canBeApproved(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if document can be rejected
     */
    public function canBeRejected(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if document can be archived
     */
    public function canBeArchived(): bool
    {
        return in_array($this->status, ['approved', 'rejected', 'expired']);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Scope for approved documents
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Scope for pending documents
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope for draft documents
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Scope for expired documents
     */
    public function scopeExpired($query)
    {
        return $query->where('expiry_date', '<', now());
    }

    /**
     * Scope for documents needing review
     */
    public function scopeNeedsReview($query)
    {
        return $query->where('effective_date', '<', now());
    }

    /**
     * Scope for documents by type
     */
    public function scopeByType($query, $type)
    {
        return $query->where('document_type', $type);
    }

    /**
     * Scope for documents by category
     */
    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope for documents by uploader
     */
    public function scopeByUploader($query, $uploaderId)
    {
        return $query->where('uploaded_by', $uploaderId);
    }

    /**
     * Scope for public documents
     */
    public function scopePublic($query)
    {
        return $query->where('is_public', true);
    }

    /**
     * Scope for confidential documents
     */
    public function scopeConfidential($query)
    {
        return $query->where('is_confidential', true);
    }

    /*
    |--------------------------------------------------------------------------
    | Business Logic Methods
    |--------------------------------------------------------------------------
    */

    /**
     * Approve document
     */
    public function approve($approverId, $notes = null): bool
    {
        if (!$this->canBeApproved()) {
            return false;
        }

        $this->update([
            'status' => 'approved',
            'approved_by' => $approverId,
            'approved_at' => now(),
        ]);

        // Log approval
        $this->logApproval($approverId, $notes);

        return true;
    }

    /**
     * Reject document
     */
    public function reject($rejectorId, $reason): bool
    {
        if (!$this->canBeRejected()) {
            return false;
        }

        $this->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
        ]);

        // Log rejection
        $this->logRejection($rejectorId, $reason);

        return true;
    }

    /**
     * Archive document
     */
    public function archive(): bool
    {
        if (!$this->canBeArchived()) {
            return false;
        }

        $this->update([
            'status' => 'archived',
            'is_archived' => true,
        ]);

        return true;
    }

    /**
     * Log approval
     */
    protected function logApproval($approverId, $notes = null): void
    {
        $this->accessLogs()->create([
            'action' => 'approved',
            'performed_by' => $approverId,
            'notes' => $notes,
            'timestamp' => now(),
        ]);
    }

    /**
     * Log rejection
     */
    protected function logRejection($rejectorId, $reason): void
    {
        $this->accessLogs()->create([
            'action' => 'rejected',
            'performed_by' => $rejectorId,
            'notes' => $reason,
            'timestamp' => now(),
        ]);
    }

    /**
     * Increment download count
     */
    public function incrementDownloadCount(): void
    {
        $this->increment('download_count');
        $this->update(['last_downloaded_at' => now()]);
    }

    /**
     * Get document summary
     */
    public function getDocumentSummary(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'document_type' => $this->document_type_name,
            'category' => $this->category,
            'status' => $this->status,
            'status_badge' => $this->status_badge,
            'file_name' => $this->file_name,
            'file_size' => $this->file_size_formatted,
            'file_type' => strtoupper($this->file_extension),
            'uploaded_by' => $this->uploader ? $this->uploader->full_name : 'Unknown',
            'uploaded_at' => $this->created_at->format('M d, Y H:i'),
            'expiry_date' => $this->expiry_date ? $this->expiry_date->format('M d, Y') : 'No expiry',
            'effective_date' => $this->effective_date ? $this->effective_date->format('M d, Y') : 'No effective date',
            'is_expired' => $this->is_expired,
            'needs_review' => $this->needs_review,
            'download_count' => $this->download_count,
            'is_public' => $this->is_public,
            'is_confidential' => $this->is_confidential,
            'is_archived' => $this->is_archived,
            'can_download' => $this->isDownloadable(),
            'can_edit' => $this->isEditable(),
            'can_approve' => $this->canBeApproved(),
            'can_reject' => $this->canBeRejected(),
            'can_archive' => $this->canBeArchived(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    /**
     * Get validation rules
     */
    public static function getValidationRules(string $action = 'create'): array
    {
        $rules = [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'file_name' => 'required|string|max:255',
            'file_path' => 'required|string|max:500',
            'file_size' => 'required|integer|min:1',
            'file_type' => 'required|string|max:100',
            'mime_type' => 'required|string|max:100',
            'file_extension' => 'required|string|max:10',
            'document_type' => 'required|in:contract,agreement,policy,handbook,certificate,evaluation,review,training,compliance,legal,financial,medical,other',
            'category' => 'nullable|string|max:100',
            'subcategory' => 'nullable|string|max:100',
            'tags' => 'nullable|array',
            'version' => 'nullable|string|max:20',
            'is_public' => 'boolean',
            'is_confidential' => 'boolean',
            'is_archived' => 'boolean',
            'expiry_date' => 'nullable|date|after:today',
            'effective_date' => 'nullable|date|after:today',
            'status' => 'nullable|in:draft,pending,approved,rejected,archived,expired',
            'uploaded_by' => 'required|exists:hr_employees,user_id',
            'approved_by' => 'nullable|exists:hr_employees,user_id',
            'approved_at' => 'nullable|date',
            'rejection_reason' => 'nullable|string|max:500',
            'access_level' => 'nullable|in:public,private,confidential,restricted',
            'checksum' => 'nullable|string|max:64',
            'metadata' => 'nullable|array',
        ];

        return $rules;
    }

    /**
     * Get validation messages
     */
    public static function getValidationMessages(): array
    {
        return [
            'title.required' => 'Document title is required.',
            'title.max' => 'Document title cannot exceed 255 characters.',
            'file_name.required' => 'File name is required.',
            'file_path.required' => 'File path is required.',
            'file_size.required' => 'File size is required.',
            'file_size.integer' => 'File size must be a whole number.',
            'file_size.min' => 'File size must be greater than 0.',
            'file_type.required' => 'File type is required.',
            'mime_type.required' => 'MIME type is required.',
            'file_extension.required' => 'File extension is required.',
            'file_extension.max' => 'File extension cannot exceed 10 characters.',
            'document_type.required' => 'Document type is required.',
            'document_type.in' => 'Document type must be one of the allowed values.',
            'expiry_date.date' => 'Expiry date must be a valid date.',
            'expiry_date.after' => 'Expiry date must be in the future.',
            'effective_date.date' => 'Effective date must be a valid date.',
            'effective_date.after' => 'Effective date must be in the future.',
            'status.in' => 'Status must be one of the allowed values.',
            'uploaded_by.required' => 'Uploader is required.',
            'uploaded_by.exists' => 'Selected uploader is invalid.',
            'approved_by.exists' => 'Selected approver is invalid.',
            'approved_at.date' => 'Approved at must be a valid date.',
            'rejection_reason.max' => 'Rejection reason cannot exceed 500 characters.',
            'access_level.in' => 'Access level must be one of the allowed values.',
            'checksum.max' => 'Checksum cannot exceed 64 characters.',
        ];
    }

    /**
     * Get validation attributes
     */
    public static function getValidationAttributes(): array
    {
        return [
            'title' => 'document title',
            'description' => 'description',
            'file_name' => 'file name',
            'file_path' => 'file path',
            'file_size' => 'file size',
            'file_type' => 'file type',
            'mime_type' => 'MIME type',
            'file_extension' => 'file extension',
            'document_type' => 'document type',
            'category' => 'category',
            'subcategory' => 'subcategory',
            'tags' => 'tags',
            'version' => 'version',
            'is_public' => 'public status',
            'is_confidential' => 'confidential status',
            'is_archived' => 'archived status',
            'expiry_date' => 'expiry date',
            'effective_date' => 'effective date',
            'status' => 'status',
            'uploaded_by' => 'uploader',
            'approved_by' => 'approver',
            'approved_at' => 'approved at',
            'rejection_reason' => 'rejection reason',
            'access_level' => 'access level',
            'checksum' => 'checksum',
            'metadata' => 'metadata',
        ];
    }
}


















