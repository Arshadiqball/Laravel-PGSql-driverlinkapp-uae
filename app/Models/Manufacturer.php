<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Manufacturer extends Model
{
    protected $fillable = [
        'name',
        'country',
        'logo',
    ];

    public function models()
    {
        return $this->hasMany(VehicleModel::class, 'manufacturer_id');
    }
}
