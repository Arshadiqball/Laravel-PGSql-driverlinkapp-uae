<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Sales extends Model
{
    use SoftDeletes;
    //
    protected $fillable = [
        'user_id',
        'vehicle_id',
        'title',
        'description',
        'price',
        'total_km',
        'status',
    ];

    public function user(){
        return $this->belongsTo(User::class);
    }

    public function vehicle(){
        return $this->belongsTo(UserVehicle::class);
    }

    public function attributes()
    {
        return $this->hasMany(SaleAttribute::class, 'sale_id');
    }
}
