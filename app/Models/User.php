<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Traits\HasRoles;
use Spatie\Permission\Models\Permission;
use App\Helpers\EncryptionHelper;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable,softDeletes,HasRoles,HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'dial_code',
        'phone',
        'profile_picture',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public static function boot()
    {
        parent::boot();

        static::deleting(function ($user) {
            if (!method_exists($user, 'isForceDeleting') || !$user->isForceDeleting()) {
                $user->vehicles()->delete();
                $user->sales()->delete();
                $user->towRequests()->delete();
                $user->helps()->delete();
                $user->stories()->delete();
                $user->storyLikes()->delete();
            }
        });
    }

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

    public function getFormatCreatedAtAttribute()
    {
        return web_date_in_timezone($this->created_at,'d M, Y, h:i A');
        //return \Carbon\Carbon::parse($this->created_at)->format('d M, Y, h:i A');
    }

    public function vehicles()
    {
        return $this->hasMany(UserVehicle::class, 'user_id');
    }

    public function convoys()
    {
        return $this->hasMany(Convoy::class, 'user_id');
    }

    public function stories()
    {
        return $this->hasMany(Story::class, 'user_id');
    }

    public function sales()
    {
        return $this->hasMany(Sales::class, 'user_id');
    }

    public function towRequests()
    {
        return $this->hasMany(Tow::class, 'user_id');
    }

    public function helps()
    {
        return $this->hasMany(Help::class, 'user_id');
    }

    public function storyLikes()
    {
        return $this->hasMany(StoryLike::class, 'user_id');
    }

    public function likedStories()
    {
        return $this->belongsToMany(
            Story::class,
            'story_likes',
            'user_id',
            'story_id'
        )->withTimestamps()->withTrashed();
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }
}
