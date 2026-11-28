<?php 

namespace Modules\Accounting\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Attachment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'acc_attachments';

    protected $fillable = [
        'attachable_type',
        'attachable_id',
        'filename',
        'mime_type',
        'size',
        'path'
    ];

    protected $casts = [
        'size' => 'integer'
    ];

    /**
     * Get the factory for this model.
     */
    protected static function newFactory()
    {
        return \Database\Factories\Modules\Accounting\Database\factories\AttachmentFactory::new();
    }

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }
}
