<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Convoy extends Model
{
    use SoftDeletes;
    //
    protected $fillable = [
        'user_id',
        'title',
        'description',
        'max_members',
        'image',
        'status',
    ];

    public function user(){
        return $this->belongsTo(User::class,  'user_id', 'id');
    }

    public function members()
    {
        return $this->hasMany(ConvoyMember::class, 'convoy_id', 'id')->with('user');
    }
    public function music()
    {
        return $this->hasMany(ConvoyMusic::class, 'convoy_id', 'id');
    }
}
