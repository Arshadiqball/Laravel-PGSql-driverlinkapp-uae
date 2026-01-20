<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SOSTrigger extends Model
{
    use HasFactory;

    protected $table = 'sos_triggers';

    protected $fillable = [
        'user_id',
        'latitude',
        'longitude',
        'alert_id',
        'status',
        'convey_id'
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
        return $this->belongsTo(Alert::class);
    }
    public function convey()
    {
        return $this->belongsTo(Convoy::class, 'convey_id')->withDefault(['id'=>'','name'=>'','status'=>'']);
    }
}
