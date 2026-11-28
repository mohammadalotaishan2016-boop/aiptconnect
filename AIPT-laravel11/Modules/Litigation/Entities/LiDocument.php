<?php

namespace Modules\Litigation\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class LiDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'case_id', 'attorney_id', 'document_name', 'document_type', 'file_path'
    ];
    
    protected static function newFactory()
    {
        return \Modules\Litigation\Database\factories\LiDocumentFactory::new();
    }

    public function case()
    {
        return $this->belongsTo(LiCases::class, 'case_id');
    }
}
