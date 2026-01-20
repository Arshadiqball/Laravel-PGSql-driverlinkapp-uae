<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaftyTrigger extends Model
{
    //
    protected $fillable = [
        'user_id',
        'latitude',
        'longitude',
        'alert_id',
        'status',
        'type',
        'convey_id',
        'plate_number'
    ];

    /**
     * Get the user that owns the SOS trigger
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the alert associated with the SOS trigger
     */
    public function alert()
    {
        return $this->belongsTo(Alert::class)->withDefault(['id'=>'','key'=>'','value'=>'','status'=>'','type'=>'']);
    }
    public function convey()
    {
        return $this->belongsTo(Convoy::class, 'convey_id')->withDefault(['id'=>'','name'=>'','status'=>'']);
    }
}
