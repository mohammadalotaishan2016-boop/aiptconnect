<?php

namespace App\Models;

use Modules\Litigation\Entities\LiCases;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AccTransaction extends Model
{
    use HasFactory;
 
public $timestamps = true;

 	protected $table = 'acc_transactions'; // ✅ Explicit table name

    protected $fillable = [
    'reference_no',
    'stages',
    'role_ranks',
    'department_id',
    'country',
    'deadline',
    'bill_deadline',
    'type',
    'id_type',
    'procedure',
    'transaction_date',
    'value',
    'value_usd',
    'description',
    'exchangeRate',
    'currency',
    'currency_code',
    'related_table',
    'related_id',
    'has_bills',
    'created_by',
    'aiptref',
    'InvoiceNo',
    'status',
    'clientref',
    'type_transactions_id',
    'accounting_memo',
    'updated_by',
    'approval_date',
    ];

    protected $casts = [
    //'stages' => 'array',
    // role_ranks: custom accessor/mutator below (handles double-encoded JSON and ensures single encoding on write)
    'has_bills' => 'boolean',
    'deadline' => 'date',
    'bill_deadline' => 'date',
    'transaction_date' => 'date',
    'approval_date' => 'date',
    ];

    /**
     * Normalize role_ranks from DB or form input.
     * Handles: JSON array of objects, double-encoded JSON strings, array of JSON strings,
     * and a single {role_id, rank, status} object stored without a wrapping array.
     *
     * @param mixed $value Raw value (JSON string from DB or already decoded)
     * @return array
     */
    public static function normalizeRoleRanksFromDb($value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $decoded = $value;
        $guard = 0;
        while (is_string($decoded) && $guard++ < 3) {
            $next = json_decode(html_entity_decode($decoded, ENT_QUOTES, 'UTF-8'), true);
            if ($next === null && json_last_error() !== JSON_ERROR_NONE) {
                break;
            }
            $decoded = $next;
        }

        if (!is_array($decoded)) {
            return [];
        }

        // Single object stored instead of a list: {"role_id":38,"rank":1,"status":"F"}
        if (isset($decoded['role_id'])) {
            $decoded = [$decoded];
        }

        $out = [];
        foreach ($decoded as $item) {
            if (is_string($item)) {
                $entry = json_decode(html_entity_decode($item, ENT_QUOTES, 'UTF-8'), true);
                if (is_array($entry) && isset($entry['role_id'])) {
                    $out[] = $entry;
                }
            } elseif (is_array($item) && isset($item['role_id'])) {
                $out[] = $item;
            }
        }
        return $out;
    }

    /**
     * Parse role_ranks_data from the action-type form.
     * Accepts structured fields (role_ranks_data[0][role_id]) or JSON strings.
     */
    public static function parseRoleRanksFormData($raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $out = [];
        foreach (array_values($raw) as $index => $item) {
            if (is_string($item)) {
                $item = json_decode(html_entity_decode($item, ENT_QUOTES, 'UTF-8'), true);
                if (is_string($item)) {
                    $item = json_decode($item, true);
                }
            }
            if (!is_array($item) || !isset($item['role_id'])) {
                continue;
            }
            $out[] = [
                'role_id' => (int) $item['role_id'],
                'rank'    => (int) ($item['rank'] ?? ($index + 1)),
            ];
        }

        return $out;
    }

    /**
     * Get role_ranks attribute (normalized: always array of assoc arrays).
     */
    public function getRoleRanksAttribute($value): array
    {
        return self::normalizeRoleRanksFromDb($value);
    }

    /**
     * Set role_ranks attribute (store as single JSON array of objects).
     */
    public function setRoleRanksAttribute($value): void
    {
        $arr = self::normalizeRoleRanksFromDb($value);
        $this->attributes['role_ranks'] = empty($arr) ? null : json_encode(array_values($arr));
    }

    public function department()
    {
    return $this->belongsTo(Department::class);
    }

    public function creator()
    {
    return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Get the user who last updated the transaction.
     */
    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

      /**
     * Get the department that owns the transaction.
     */
 

    /**
     * Get the transaction type that owns the transaction.
     */
    public function transactionType()
    {
        return $this->belongsTo(ActionsTypeTransaction::class, 'type_transactions_id');
    }

    /**
     * Get the user who created the transaction.
     */
 

    /**
     * Get the bills associated with the transaction.
     */
   // public function bills()
   // {
   //     return $this->hasMany(Bill::class);
   // }

    /**
     * Scope a query to only include transactions with specific status.
     */
    public function scopeWithStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to only include transactions within date range.
     */
    public function scopeWithinDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    /**
     * Scope a query to only include transactions with specific country.
     */
    public function scopeFromCountry($query, $country)
    {
        return $query->where('country', $country);
    }

    /**
     * Copy the trademark's current country onto its accounting transactions.
     * The transaction stores the country name as it was when the transaction was created.
     */
    public static function syncCountryForTrademark(int $trademarkId, int $countryId): int
    {
        $countryName = DB::table('countries')->where('id', $countryId)->value('country_name');
        if (!$countryName) {
            return 0;
        }

        return static::query()
            ->where('related_table', 'trade_mark_tickets')
            ->where('related_id', $trademarkId)
            ->where('country', '!=', $countryName)
            ->update([
                'country' => $countryName,
                'updated_at' => now(),
            ]);
    }

    /**
     * Scope a query to only include transactions with value range.
     */
    public function scopeWithValueRange($query, $minValue, $maxValue)
    {
        return $query->whereBetween('value_usd', [$minValue, $maxValue]);
    }

    /**
     * Scope a query to search across multiple fields.
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('aiptref', 'LIKE', "%{$search}%")
              ->orWhere('clientref', 'LIKE', "%{$search}%")
              ->orWhere('InvoiceNo', 'LIKE', "%{$search}%")
              ->orWhere('description', 'LIKE', "%{$search}%")
              ->orWhere('country', 'LIKE', "%{$search}%")
              ->orWhere('type', 'LIKE', "%{$search}%")
              ->orWhere('procedure', 'LIKE', "%{$search}%")
              ->orWhere('status', 'LIKE', "%{$search}%");
        });
    }

    /**
     * Scope a query to only include fully approved transactions.
     * A transaction is fully approved when all roles in role_ranks have status = 'T'
     * Uses JSON_SEARCH which is compatible with MySQL 5.7+ and MariaDB 10.2.7+
     */
    public function scopeFullyApproved($query)
    {
        // Using JSON_SEARCH to check if all roles have status = 'T'
        // This checks that there are no roles with status != 'T' or missing status
        return $query->whereNotNull('role_ranks')
            ->whereRaw("JSON_LENGTH(role_ranks) > 0")
            // Check that there are no roles with status = 'F' (not approved)
            ->whereRaw("JSON_SEARCH(role_ranks, 'one', 'F', NULL, '$[*].status') IS NULL")
            // Check that there are no roles with null or missing status
            ->whereRaw("JSON_SEARCH(role_ranks, 'one', NULL, NULL, '$[*].status') IS NULL");
    }

    /**
     * Check if transaction is fully approved.
     * 
     * @return bool
     */
    public function isFullyApproved()
    {
        if (!$this->role_ranks || !is_array($this->role_ranks)) {
            return false;
        }

        foreach ($this->role_ranks as $role) {
            if (!isset($role['status']) || $role['status'] !== 'T') {
                return false;
            }
        }

        return true;
    }

    /**
     * Get formatted value attribute.
     */
    public function getFormattedValueAttribute()
    {
        return number_format($this->value, 2);
    }

    /**
     * Get formatted USD value attribute.
     */
    public function getFormattedValueUsdAttribute()
    {
        return '$' . number_format($this->value_usd, 2);
    }

    /**
     * Get status badge color.
     */
    public function getStatusBadgeAttribute()
    {
        $statusColors = [
            'pending' => 'warning',
            'approved' => 'success',
            'rejected' => 'danger',
            'processing' => 'info',
            'completed' => 'success',
            'cancelled' => 'secondary',
        ];

        return $statusColors[strtolower($this->status)] ?? 'secondary';
    }

    /**
     * Check if transaction is overdue.
     */
    public function getIsOverdueAttribute()
    {
        return $this->deadline && $this->deadline->isPast();
    }

    /**
     * Get days until deadline.
     */
    public function getDaysUntilDeadlineAttribute()
    {
        if (!$this->deadline) {
            return null;
        }

        return (int) now()->diffInDays($this->deadline, false);
    }

    /**
     * Get the related model instance.
     */
    public function getRelatedModelAttribute()
    {
        if (!$this->related_table || !$this->related_id) {
            return null;
        }

        $modelClass = 'App\\Models\\' . str_replace('_', '', ucwords($this->related_table, '_'));
        
        if (class_exists($modelClass)) {
            return $modelClass::find($this->related_id);
        }

        return null;
    }

    public function case()
    {
        return $this->belongsTo(LiCases::class, 'related_id');
    }

    public function trademark()
    {
        return $this->belongsTo(TradeMarkTicket::class, 'related_id');
    }
    /**
     * Local scope for filtering by multiple values.
     */
    public function scopeWhereInMultiple($query, $field, $values)
    {
        if (!empty($values) && is_array($values)) {
            return $query->whereIn($field, $values);
        }
        
        return $query;
    }

    /**
     * Local scope for date filtering.
     */
    public function scopeWhereDateBetween($query, $field, $startDate, $endDate)
    {
        if ($startDate && $endDate) {
            return $query->whereBetween($field, [$startDate, $endDate]);
        } elseif ($startDate) {
            return $query->where($field, '>=', $startDate);
        } elseif ($endDate) {
            return $query->where($field, '<=', $endDate);
        }
        
        return $query;
    }

    /**
     * Boot the model.
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($transaction) {
            $transaction->created_by = auth()->id();
        });

        static::updating(function ($transaction) {
            $transaction->updated_by = auth()->id();
        });
    }


}
