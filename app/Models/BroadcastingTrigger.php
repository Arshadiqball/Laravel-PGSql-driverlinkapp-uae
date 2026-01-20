<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BroadcastingTrigger extends Model
{
    protected $fillable = [
        'user_id',
        'latitude',
        'longitude',
        'alert_id',
        'status'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function alert()
    {
        return $this->belongsTo(Alert::class);
    }
}
