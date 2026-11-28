<?php 

namespace Modules\Accounting\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    use HasFactory;

    protected $table = 'acc_services';

    protected $fillable = [
        'service_name',
        'section_name',
        'description',
        'acc_sections_id'
    ];

    public function feeSchedules(): HasMany
    {
        return $this->hasMany(ServiceFee::class, 'acc_services_id');
    }

    public function officialFeeSchedules(): HasMany
    {
        return $this->hasMany(OfficialFee::class, 'acc_services_id');
    }

    /**
     * Get the factory for this model.
     */
    protected static function newFactory()
    {
        return \Database\Factories\Modules\Accounting\Database\factories\ServiceFactory::new();
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'acc_sections_id');
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'acc_services_id');
    }
}