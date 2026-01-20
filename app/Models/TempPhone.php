<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Helpers\EncryptionHelper;

class TempPhone extends Model
{
    protected $fillable = [
        'user_id',
        'dial_code',
        'phone',
        'otp'
    ];

    public function getPhoneAttribute($value)
    {
        return $value ? EncryptionHelper::decrypt($value) : null;
    }

    public function setPhoneAttribute($value)
    {
        $this->attributes['phone'] = $value
            ? EncryptionHelper::encrypt($value)
            : null;
    }
}
