<?php
namespace Modules\Invoices\Entities;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class ptMethodDeadlineFks extends Model
{
    use HasFactory;
      protected $table = 'pt_method_deadline_fks'; // Added table prefix
    protected $fillable = ['method_id', 'country_id', 'table_type', 'description','table_id','date_type','date'
    ,'deadline_add','added_by'
];
}