<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserVehicle extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'make_id',
        'model_id',
        'color_id',
        'year',
        'vin',
        'plate_number',
        'picture',
        'is_current',
        'speed',
        'status',
        'picture'
    ];

    public static function boot()
    {
        parent::boot();

        static::deleting(function ($vehicle) {
            if (!method_exists($vehicle, 'isForceDeleting') || !$vehicle->isForceDeleting()) {
                $vehicle->sales()->delete();
                $vehicle->towRequests()->delete();
            }
        });
    }

    public function make()
    {
        return $this->belongsTo(Manufacturer::class, 'make_id', 'id');
    }

    public function model()
    {
        return $this->belongsTo(VehicleModel::class, 'model_id', 'id');
    }

    public function color()
    {
        return $this->belongsTo(ColorHexCode::class, 'color_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sales()
    {
        return $this->hasMany(Sales::class, 'vehicle_id');
    }

    public function towRequests()
    {
        return $this->hasMany(Tow::class, 'vehicle_id');
    }
}
