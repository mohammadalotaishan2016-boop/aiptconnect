<?php 

namespace Modules\Accounting\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'acc_invoice_items';

    protected $fillable = [
        'invoice_id',
        'acc_sections_id',
        'acc_services_id',
        'description',
        'quantity',
        'currency',
        'from_amount',
        'from_currency',
        'exchange_rate',
        'to_amount',
        'to_currency',
        'line_net',
        'tax_percentage',
        'tax_value',
        'line_gross'
    ];

    protected $casts = [
        'from_amount' => 'decimal:2',
        'exchange_rate' => 'decimal:8',
        'to_amount' => 'decimal:2',
        'line_net' => 'decimal:2',
        'tax_percentage' => 'decimal:2',
        'tax_value' => 'decimal:2',
        'line_gross' => 'decimal:2'
    ];

    /**
     * Get the factory for this model.
     */
    protected static function newFactory()
    {
        return \Database\Factories\Modules\Accounting\Database\factories\InvoiceItemFactory::new();
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'acc_sections_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'acc_services_id');
    }
}
