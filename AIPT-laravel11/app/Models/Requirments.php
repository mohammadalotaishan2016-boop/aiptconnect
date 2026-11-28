<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class Requirments extends Model
{
    use HasFactory;
    protected $fillable = [
        'Requirements', 'country_id', 'procedure_id', 'include_fee_table', 'include_vat', 'approval_status', 'approved_by', 'disapproval_reason', 'approved_at'
    ];

    protected $casts = [
        'include_fee_table' => 'boolean',
        'include_vat' => 'boolean',
    ];

    public function approvedByUser()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}