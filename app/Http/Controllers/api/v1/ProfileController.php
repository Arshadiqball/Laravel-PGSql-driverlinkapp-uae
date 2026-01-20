<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\TempEmail;
use App\Models\TempPhone;
use App\Models\Story;
use App\Models\Convoy;
use App\Models\Tow;
use App\Models\Help;
use Carbon\Carbon;
use App\Helpers\EncryptionHelper;
use Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function update(Request $request)
    {
        $user = getUserFromToken($request);

        if (!$user) {
            return $this->response(0, "User not found.", [], []);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'nullable|string|max:255',
            'email' => 'nullable|email',
            'phone' => 'nullable|string|max:20',
            'dial_code' => 'nullable|string|max:10',
            'image' => 'nullable|image|max:2048',
        ]);

        if ($validator->fails()) {
            return $this->response(0, $validator->errors()->first(), [], $validator->errors());
        }

        DB::beginTransaction();
        try {
            if ($request->filled('name')) {
                $user->name = $request->name;
            }

            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();

                $path = $file->storeAs(
                    config('global.profile_image_upload_dir'),
                    $fileName,
                    config('global.upload_bucket')
                );

                $user->profile_picture = Storage::disk(config('global.upload_bucket'))->url($path);
            }

            $emailChanged = false;
            $phoneChanged = false;

            if ($request->filled('email') && $request->email !== $user->email) {
                $otp = config('global.otp');
                TempEmail::updateOrCreate(
                    ['user_id' => $user->id],
                    ['email' => $request->email, 'otp' => $otp]
                );
                $emailChanged = true;

                // Send OTP On Email
            }

            if ($request->filled('phone') && $request->phone !== $user->phone) {
                $otp = config('global.otp');
                TempPhone::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'dial_code' => $request->dial_code ?? $user->dial_code,
                        'phone' => $request->phone,
                        'otp' => $otp
                    ]
                );
                $phoneChanged = true;

                // Send OTP On Phone
            }

            if ($request->filled('dial_code') && $request->dial_code !== $user->dial_code) {
                $otp = config('global.otp');
                TempPhone::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'dial_code' => $request->dial_code,
                        'phone' => $request->phone ?? $user->phone,
                        'otp' => $otp
                    ]
                );
                $phoneChanged = true;

                // Send OTP On Phone
            }

            $user->save();
            DB::commit();

            $user->refresh();

            if ($emailChanged && $phoneChanged) {
                $message = "Profile updated successfully. Please verify both your new email and phone via OTP.";
            } elseif ($emailChanged) {
                $message = "Profile updated successfully. Please verify your new email via OTP.";
            } elseif ($phoneChanged) {
                $message = "Profile updated successfully. Please verify your new phone via OTP.";
            } else {
                $message = "Profile updated successfully.";
            }

            return $this->response(1, $message, $user, []);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->response(0, "Failed to update profile.", [], ['error' => $e->getMessage()]);
        }
    }

    public function verifyEmailOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'otp' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return $this->response(0, $validator->errors()->first(), [], $validator->errors());
        }

        $user = getUserFromToken($request);
        $temp = TempEmail::where('user_id', $user->id)
            ->where('otp', $request->otp)
            ->first();

        if (!$temp) {
            return $this->response(0, "Invalid or expired OTP.", [], []);
        }

        $user = User::find($user->id);
        $user->email = $temp->email;
        $user->save();

        $temp->delete();

        return $this->response(1, "Email verified and updated successfully.", $user, []);
    }

    public function verifyPhoneOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'otp' => 'required|numeric',
        ]);

        if ($validator->fails()) {
            return $this->response(0, $validator->errors()->first(), [], $validator->errors());
        }

        $user = getUserFromToken($request);
        $temp = TempPhone::where('user_id', $user->id)
            ->where('otp', $request->otp)
            ->first();

        if (!$temp) {
            return $this->response(0, "Invalid or expired OTP.", [], []);
        }

        $user = User::find($user->id);
        $user->dial_code = $temp->dial_code;
        $user->phone = $temp->phone;
        $user->save();

        $temp->delete();

        return $this->response(1, "Phone verified and updated successfully.", $user, []);
    }

    public function details(Request $request)
    {
        $user = getUserFromToken($request);
        return $this->response(1, "User details fetched successfully.", $user, []);
    }

    public function toggleNotificationSound(Request $request)
    {
        $user = getUserFromToken($request);

        if (!$user) {
            return $this->response(0, "User not found.", [], []);
        }

        $user->notification_sound = !$user->notification_sound;
        $user->save();

        $message = $user->notification_sound
            ? "Notification sound activated successfully."
            : "Notification sound muted successfully.";

        return $this->response(1, $message, ['notification_sound' => (int)$user->notification_sound], []);
    }

    public function stories(Request $request)
    {
        $user = getUserFromToken($request);

        $stories = Story::with('user')->Select('id', 'user_id', 'title', 'caption', 'image', 'created_at')
        ->where('status', 1)->where('user_id', $user->id)->orderBy('id','desc')->get();

        foreach($stories as $story){
            $isLiked = $story->likedByUser($user->id);

            $createdAt = Carbon::parse($story->created_at);
            $story['created_time'] = $createdAt->diffInHours(now()) >= 24
                ? $createdAt->format('d M Y, h:i A')
                : $createdAt->diffForHumans();

            $story['is_liked'] = $isLiked ? '1' : '0';
        }

        return $this->response(1, "stories fetched successfully!", $stories, []);
    }

    public function convoys(Request $request)
    {
        $user = getUserFromToken($request);
        $convoy = Convoy::with('user')->Select('id', 'user_id', 'title', 'description', 'max_members', 'image')
        ->where('status', 1)->where('user_id', $user->id)->orderBy('id','desc')->get();
        return $this->response(1, "Convoy list fetched successfully!", $convoy, []);
    }

    public function tows(Request $request)
    {
        $user = getUserFromToken($request);
        $tows = Tow::with(['user', 'vehicle'])->Select('id', 'user_id', 'vehicle_id', 'description', 'location')
        ->where('status', 1)->where('user_id', $user->id)->orderBy('id','desc')->get();
        return $this->response(1, "Tow list fetched successfully!", $tows, []);
    }

    public function helps(Request $request)
    {
        $user = getUserFromToken($request);
        $helps = Help::with('user')->Select('id', 'user_id', 'title', 'description', 'image')
        ->where('status', 1)->where('user_id', $user->id)->orderBy('id','desc')->get();
        return $this->response(1, "Help list fetched successfully!", $helps, []);
    }

}