<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SaleAttribute extends Model
{
    use SoftDeletes;
    //
    protected $fillable = [
        'sale_id',
        'key',
        'value',
    ];

    public function sale()
    {
        return $this->belongsTo(Sales::class, 'sale_id');
    }
}
