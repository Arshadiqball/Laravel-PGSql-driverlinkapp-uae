<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Alert extends Model
{
    use SoftDeletes;
    //
    protected $fillable = [
        'key',
        'value',
        'icon',
        'status',
        'type',
        'parent_id',
    ];

    public function children()
    {
        return $this->hasMany(Alert::class, 'parent_id', 'id');
    }

    public function parent()
    {
        return $this->belongsTo(Alert::class, 'parent_id', 'id');
    }
}
