<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ConvoyMusic extends Model
{
    use SoftDeletes;

    protected $table = 'convoy_music';

    protected $fillable = [
        'convoy_id',
        'uploaded_by',
        'title',
        'file_path',
        'file_size',
        'duration',
        'is_playing'
    ];

    public function convoy()
    {
        return $this->belongsTo(Convoy::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
