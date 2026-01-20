<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Helpers\EncryptionHelper;

class TempEmail extends Model
{
    protected $fillable = [
        'user_id',
        'email',
        'otp'
    ];

    public function getEmailAttribute($value)
    {
        return $value ? EncryptionHelper::decrypt($value) : null;
    }

    public function setEmailAttribute($value)
    {
        $this->attributes['email'] = $value
            ? EncryptionHelper::encrypt($value)
            : null;
    }
}
