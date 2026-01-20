<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ColorHexCode extends Model
{
    protected $fillable = [
        'color_name',
        'hex_code',
    ];
}
