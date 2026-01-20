<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Settings extends Model
{
    protected $table = 'settings';

    protected $fillable = [
        'site_name',
        'support_email',
        'support_phone',
        'support_dial_code',
        'site_description',
        'facebook_url',
        'twitter_url',
        'instagram_url',
        'linkedin_url',
        'youtube_url',
        'tiktok_url',
        'notification_radius',
        'contact_address',
        'contact_city',
        'contact_state',
        'contact_country',
        'contact_zipcode',
        'android_app_url',
        'ios_app_url',
        'app_version',
        'force_update',
    ];

    /**
     * Get settings instance (Singleton pattern)
     * Always returns the first (and only) settings record
     */
    public static function getInstance()
    {
        return Cache::remember('app_settings', 3600, function () {
            $settings = self::first();
            if (!$settings) {
                $settings = self::create([
                    'site_name' => 'DriveLink',
                    'notification_radius' => '5',
                ]);
            }
            return $settings;
        });
    }

    /**
     * Clear settings cache
     */
    public static function clearCache()
    {
        Cache::forget('app_settings');
    }

    /**
     * Boot method to clear cache on save
     */
    protected static function boot()
    {
        parent::boot();

        static::saved(function () {
            self::clearCache();
        });

        static::deleted(function () {
            self::clearCache();
        });
    }
}
