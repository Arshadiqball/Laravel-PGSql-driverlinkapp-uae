<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Settings;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    /**
     * Display settings page
     */
    public function index()
    {
        $settings = Settings::getInstance();
        return view('admin.settings.index', compact('settings'));
    }

    /**
     * Get settings (API endpoint)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function get_settings(Request $request)
    {
        $status = "0";
        $message = "";
        $errors = [];
        $o_data = [];

        $rules = [
            'access_token' => 'nullable|string',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation errors occurred.";
            $errors = $validator->errors();
        } else {
            $settings = Settings::getInstance();

            $status = "1";
            $message = "Settings retrieved successfully.";
            $o_data = convert_all_elements_to_string($settings->toArray(), true);
        }

        return response()->json([
            'status' => $status,
            'message' => $message,
            'errors' => (object)$errors,
            'oData' => (object)$o_data
        ]);
    }

    /**
     * Update settings (Web form submission)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update_settings(Request $request)
    {
        $status = "0";
        $message = "";
        $errors = [];
        $o_data = [];

        $rules = [
            'site_name' => 'nullable|string|max:255',
            'support_email' => 'nullable|email|max:255',
            'support_phone' => 'nullable|string|max:20',
            'support_dial_code' => 'nullable|string|max:10',
            'site_description' => 'nullable|string',
            
            // Social Media
            'facebook_url' => 'nullable|url|max:255',
            'twitter_url' => 'nullable|url|max:255',
            'instagram_url' => 'nullable|url|max:255',
            'linkedin_url' => 'nullable|url|max:255',
            'youtube_url' => 'nullable|url|max:255',
            'tiktok_url' => 'nullable|url|max:255',
            
            // Notification Settings
            'notification_radius' => 'nullable|numeric|min:1|max:100',
            
            // Contact
            'contact_address' => 'nullable|string',
            'contact_city' => 'nullable|string|max:100',
            'contact_state' => 'nullable|string|max:100',
            'contact_country' => 'nullable|string|max:100',
            'contact_zipcode' => 'nullable|string|max:20',
            
            // App Settings
            'android_app_url' => 'nullable|url|max:255',
            'ios_app_url' => 'nullable|url|max:255',
            'app_version' => 'nullable|string|max:20',
            'force_update' => 'nullable|integer|in:0,1',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation errors occurred.";
            $errors = $validator->errors();
        } else {
            
                
            
            try {
                $settings = Settings::getInstance();

                // Update text fields
                $fillableFields = [
                    'site_name', 'support_email', 'support_phone', 'support_dial_code',
                    'site_description', 'facebook_url', 'twitter_url', 'instagram_url',
                    'linkedin_url', 'youtube_url', 'tiktok_url', 'notification_radius',
                    'contact_address', 'contact_city', 'contact_state', 'contact_country',
                    'contact_zipcode', 'android_app_url', 'ios_app_url', 'app_version',
                    'force_update'
                ];

                foreach ($fillableFields as $field) {
                    if ($request->has($field)) {
                        $settings->$field = $request->input($field);
                    }
                }

                $settings->save();

                $status = "1";
                $message = "Settings updated successfully.";
                $o_data = convert_all_elements_to_string($settings->toArray(), true);

            } catch (\Exception $e) {
                $status = "0";
                $message = "Failed to update settings: " . $e->getMessage();
                $errors = [
                    'exception' => [$e->getMessage()],
                    'line' => [$e->getLine()]
                ];
            }
        }

        return response()->json([
            'status' => $status,
            'message' => $message,
            'errors' => (object)$errors,
            'oData' => (object)$o_data
        ]);
    }

    /**
     * Get public settings (no authentication required)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function get_public_settings(Request $request)
    {
        $status = "0";
        $message = "";
        $errors = [];
        $o_data = [];

        $settings = Settings::getInstance();

        // Return only public-facing settings
        $publicSettings = [
            'site_name' => $settings->site_name,
            'site_description' => $settings->site_description,
            'support_email' => $settings->support_email,
            'support_phone' => $settings->support_phone,
            'support_dial_code' => $settings->support_dial_code,
            'facebook_url' => $settings->facebook_url,
            'twitter_url' => $settings->twitter_url,
            'instagram_url' => $settings->instagram_url,
            'linkedin_url' => $settings->linkedin_url,
            'youtube_url' => $settings->youtube_url,
            'tiktok_url' => $settings->tiktok_url,
            'contact_address' => $settings->contact_address,
            'contact_city' => $settings->contact_city,
            'contact_state' => $settings->contact_state,
            'contact_country' => $settings->contact_country,
            'contact_zipcode' => $settings->contact_zipcode,
            'android_app_url' => $settings->android_app_url,
            'ios_app_url' => $settings->ios_app_url,
            'app_version' => $settings->app_version,
            'force_update' => $settings->force_update,
        ];

        $status = "1";
        $message = "Public settings retrieved successfully.";
        $o_data = convert_all_elements_to_string($publicSettings, true);

        return response()->json([
            'status' => $status,
            'message' => $message,
            'errors' => (object)$errors,
            'oData' => (object)$o_data
        ]);
    }
}
