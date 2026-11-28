<?php
namespace Modules\Litigation\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class LiRequests extends Model
{
    use HasFactory;

    protected $fillable = ['type','name','email','phone','subject','message','response','added_by','handeled_by','related_TKT'];
  
    protected static function newFactory()
    {
        return \Modules\Patents\Database\factories\LiRequestsFactory::new();
    }
}
