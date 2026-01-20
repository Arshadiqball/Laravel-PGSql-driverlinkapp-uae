<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Role;
use App\Models\UserNotificationSetting;
use Validator,DB;
use Hash;
use App\Helpers\EncryptionHelper;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    public function login_with_email(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [

            'email' => 'required',
            'password' => 'required',
            'fcm_token' => 'required',
            'device_type' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $firstError = $validator->errors()->first();
            $message = $firstError ?: "Kindly fill all the mandatory fields";
            $errors = $validator->messages();

        } else {
            $email = strtolower($request->email);
            $email = EncryptionHelper::encrypt($email);
            // dd($email);
            $check_user = User::where(['email' => $email])->get();
            if ($check_user->count() > 0) {
                $user = $check_user->first();
                if (Hash::check($request->password, $user->password)) {
                    if ($user->active != 1) {
                        $message = "Your account is deactivated please contact support desk";
                    } else {
                        $user = User::find($user->id);
                        $user->user_access_token = $access_token = $user->createToken('Personal Access Token')->accessToken->token;
                        $user->updated_at = gmdate('Y-m-d H:i:s');
                        $user->user_device_type = $request->device_type;
                        $user->user_device_token = $request->fcm_token;
                        $user->save();
                        $status = "1";
                        $message = "Loged in successfully";
                        $o_data = convert_all_elements_to_string($user->toArray());
                        exec("php " . base_path() . "/artisan update:firebase_node " . $user->id . " > /dev/null 2>&1 & ");
                    }
                } else {
                    $message = "invalid password provided";
                }
            } else {
                $message = "invalid email provided";
            }

        }
        return response()->json(['status' => $status, 'message' => $message, 'oData' => (object) $o_data, 'errors' => (object) $errors]);
    }

    public function login_with_phone(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'dial_code' => 'required|string',
            'phone' => 'required|string',
            'device_type' => 'required|string',
            'fcm_token' => 'required|string',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $firstError = $validator->errors()->first();
            $message = $firstError ?: "Kindly fill all the mandatory fields";
            $errors = $validator->messages();
        } else {
            $encryptedPhone = EncryptionHelper::encrypt($request->phone);
            $user = User::where(['phone' => $encryptedPhone, 'dial_code' => $request->dial_code])->first();

            if ($user) {
                if ($user->active != 1) {
                    $message = "Your account is deactivated. Please contact support.";
                } else {
                    $otp = config('global.otp');
                    $user->user_phone_otp = $otp;
                    $user->phone_otp_expires_at = now()->addMinutes(10);
                    $user->user_device_type = $request->device_type;
                    $user->user_device_token = $request->fcm_token;
                    $user->save();

                    $status = "1";
                    $message = "OTP sent successfully";
                }
            } else {
                $message = "Invalid phone number provided";
            }
        }

        return response()->json([
            'status' => $status,
            'message' => $message,
            'oData' => (object)$o_data,
            'errors' => (object)$errors,
        ]);
    }

    public function register(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'full_name' => 'required',
            'email' => [
                'required',
                'email',
                function ($attribute, $value, $fail) {
                    $encryptedEmail = EncryptionHelper::encrypt(strtolower($value));

                    $existsInUsers = DB::table('users')->where('email', $encryptedEmail)->exists();
                    $existsInTemp = DB::table('temp_users')->where('email', $encryptedEmail)->exists();

                    if ($existsInUsers) {
                        $fail('The email has already been taken.');
                    }
                },
            ],
            'dial_code' => 'required|string',
            'phone' => [
                'required',
                function ($attribute, $value, $fail) use ($request) {
                    $encryptedPhone = EncryptionHelper::encrypt($value);
                    $dialCode = $request->input('dial_code');
                    $existsInUsers = DB::table('users')->where(['phone' => $encryptedPhone, 'dial_code' => $dialCode])->exists();
                    $existsInTemp = DB::table('temp_users')->where(['phone' => $encryptedPhone, 'dial_code' => $dialCode])->exists();

                    if ($existsInUsers) {
                        $fail('The phone number has already been taken.');
                    }
                },
            ],
            'password' => 'required|min:6',
            'confirm_password' => 'required|same:password',
            'fcm_token' => 'required',
            'device_type' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $firstError = $validator->errors()->first();
            $message = $firstError ?: "Kindly fill all the mandatory fields";
            $errors = $validator->messages();
        } else {
            DB::beginTransaction();
            try {
                $role = Role::firstOrCreate(
                    ['name' => 'Driver'],
                    ['guard_name' => 'api']
                );

                $otp = config('global.otp');

                DB::table('temp_users')
                    ->where('email', EncryptionHelper::encrypt(strtolower($request->email)))
                    ->orWhere('phone', EncryptionHelper::encrypt($request->phone))
                    ->delete();

                DB::table('temp_users')->insert([
                    'name' => $request->full_name,
                    'email' => EncryptionHelper::encrypt(strtolower($request->email)),
                    'dial_code' => $request->dial_code,
                    'phone' => EncryptionHelper::encrypt($request->phone),
                    'password' => Hash::make($request->password),
                    'user_device_token' => $request->fcm_token,
                    'user_device_type' => $request->device_type,
                    'active' => 1,
                    'user_phone_otp' => $otp,
                    'phone_otp_expires_at' => now()->addMinutes(10),
                    'role_id' => $role->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::commit();

                $status = "1";
                $message = "OTP sent successfully";
            } catch (\Exception $e) {
                DB::rollBack();
                $status = "0";
                $message = "Registration failed: " . $e->getMessage();
            }
        }

        return response()->json([
            'status' => $status,
            'message' => $message,
            'oData' => (object)$o_data,
            'errors' => (object)$errors,
        ]);
    }

    public function verify_phone_otp(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'dial_code' => 'required|string',
            'phone' => 'required|string',
            'otp_code' => 'required|numeric',
            'device_type' => 'required|string',
            'fcm_token' => 'required|string',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $firstError = $validator->errors()->first();
            $message = $firstError ?: "Kindly fill all the mandatory fields";
            $errors = $validator->messages();
        } else {
            $encryptedPhone = EncryptionHelper::encrypt($request->phone);

            $tempUser = DB::table('temp_users')->where(['phone' => $encryptedPhone, 'dial_code' => $request->dial_code])->first();
            $user = User::where(['phone' => $encryptedPhone, 'dial_code' => $request->dial_code])->first();

            if ($tempUser) {
                if ($tempUser->user_phone_otp == $request->otp_code && $tempUser->phone_otp_expires_at >= now()) {
                    DB::beginTransaction();
                    try {
                        $newUser = new User();
                        $newUser->name = $tempUser->name;
                        $newUser->email = EncryptionHelper::decrypt($tempUser->email);
                        $newUser->phone = EncryptionHelper::decrypt($tempUser->phone);
                        $newUser->dial_code = $tempUser->dial_code;
                        $newUser->password = $tempUser->password;
                        $newUser->user_device_type = $request->device_type;
                        $newUser->user_device_token = $request->fcm_token;
                        $newUser->active = 1;
                        $newUser->role_id = $tempUser->role_id;
                        $newUser->save();

                        DB::table('temp_users')->where('id', $tempUser->id)->delete();

                        $token = $newUser->createToken('Personal Access Token')->accessToken->token;
                        $newUser->user_access_token = $token;
                        $newUser->save();

                        DB::commit();

                        $status = "1";
                        $message = "Registration completed successfully";
                        $o_data = convert_all_elements_to_string($newUser->toArray());
                        exec("php " . base_path() . "/artisan update:firebase_node " . $newUser->id . " > /dev/null 2>&1 & ");
                    } catch (\Exception $e) {
                        DB::rollBack();
                        $status = "0";
                        $message = "Verification failed: " . $e->getMessage();
                    }
                } else {
                    $message = "Invalid or expired OTP";
                }

            } elseif ($user) {
                if ($user->user_phone_otp == $request->otp_code && $user->phone_otp_expires_at >= now()) {
                    $user->user_phone_otp = null;
                    $user->phone_otp_expires_at = null;
                    $user->user_device_type = $request->device_type;
                    $user->user_device_token = $request->fcm_token;

                    $token = $user->createToken('Personal Access Token')->accessToken->token;
                    $user->user_access_token = $token;
                    $user->save();

                    $status = "1";
                    $message = "Login successful";
                    $o_data = convert_all_elements_to_string($user->toArray());
                    exec("php " . base_path() . "/artisan update:firebase_node " . $user->id . " > /dev/null 2>&1 & ");
                } else {
                    $message = "Invalid or expired OTP";
                }

            } else {
                $message = "Invalid phone number provided";
            }
        }

        return response()->json([
            'status' => $status,
            'message' => $message,
            'oData' => (object)$o_data,
            'errors' => (object)$errors,
        ]);
    }


    public function logout(Request $request){
        $status = "0";
        $message = "";
        $errors = [];
        $o_data = [];

        $rules = [
            'access_token' => 'required'
        ];
        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $status = 0;
            $firstError = $validator->errors()->first();
            $message = $firstError ?: "Kindly fill all the mandatory fields";
            $errors = $validator->errors()->messages();

        } else {
            $user_id = validateAccesToken($request->access_token);
            if (!$user_id) {
                $status = "0";
                $message = "Invalid access token";
            } else {
                $user = User::find($user_id);
                if ($user) {
                    $user->user_access_token = '';
                    $user->user_device_token = '';
                    $user->save();

                    $status = "1";
                    $message = "Logout successful";
                } else {
                    $status = "0";
                    $message = "User not found";
                }
            }
        }
        return response()->json([
            'status' => $status,
            'message' => $message,
            'errors' => (object) $errors,
            'oData' => (object) $o_data,
        ], 200);
    }

    public function reset_password(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'old_password' => 'required|string',
            'new_password' => 'required|min:6',
            'confirm_password' => 'required|same:new_password',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $firstError = $validator->errors()->first();
            $message = $firstError ?: "Kindly fill all the mandatory fields";
            $errors = $validator->messages();
        } else {
            $user = getUserFromToken($request);

            if (!$user) {
                $message = "User not authenticated";
            } elseif (!Hash::check($request->old_password, $user->password)) {
                $message = "Old password is incorrect";
            } else {
                $user->password = Hash::make($request->new_password);
                $user->updated_at = now();
                $user->save();

                $status = "1";
                $message = "Password changed successfully";
            }
        }

        return response()->json([
            'status' => $status,
            'message' => $message,
            'oData' => (object)$o_data,
            'errors' => (object)$errors,
        ]);
    }

    public function forgot_password(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $rules['email'] = 'required';
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $status = "0";
            $message = $validator->errors()->first();
            $errors = $validator->messages();
        } else {

            $lemail = EncryptionHelper::encrypt(strtolower($request->email));
            $user = User::where("email", $lemail)->first();
            if ($user) {
                $token = $this->get_user_token('password_reset_code');
                $password_reset_time = gmdate('Y-m-d H:i:s');
                $otp = config('global.otp');
                User::where("id", $user->id)->update(['password_reset_code' => $token, 'password_reset_time' => $password_reset_time, 'password_reset_otp' => $otp]);
                $name = $user->name ?? $user->first_name . ' ' . $user->last_name;
                $res = true;

                // Send Email

                if ($res) {
                    $message = 'We have emailed an otp to reset your password please check your inbox';
                    $status = "1";
                    $o_data['password_reset_code'] = $token;

                } else {
                    $status = "0";
                    $o_data = (object) [];
                    $message = 'Something went wrong';
                }

            } else {
                $o_data = (object) [];
                $message = 'User not exist';
            }
        }
        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => $o_data], 200);
    }

    public function get_user_token($type = '')
    {
        $tok = bin2hex(random_bytes(32));
        if (User::where($type, '=', $tok)->first()) {
            $this->get_user_token($type);
        }
        return $tok;
    }

    public function reset_password_otp_verify(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        

        $rules = [
            'password_reset_code' => 'required',
            'otp' => 'required',
        ];
        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $status = "0";
            $message = $validator->errors()->first();
            $errors = $validator->messages();
        } else {
            $user = User::where('password_reset_code', $request->password_reset_code)->first();
            if ($user) {
                if ($request->otp == $user->password_reset_otp) {
                    $o_data['password_reset_code'] = $request->password_reset_code;
                    $status = "1";
                    $message = 'OTP verified successfully';
                } else {
                    $message = "Invalid otp";
                }
            } else {
                $message = "Invalid otp";
            }
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => $errors, 'oData' => (object)$o_data]);
    }

    public function reset_forgot_password(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        

        $rules = [
            'password_reset_code' => 'required',
            'otp' => 'required',
            'password' => 'required',
            'password_confirmation' => 'required|same:password',
        ];
        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $status = "0";
            $message = $validator->errors()->first();
            $errors = $validator->messages();
        } else {
            $user = User::where('password_reset_code', $request->password_reset_code)->first();
            if ($user) {
                if ($request->otp == $user->password_reset_otp) {
                    $user->password = bcrypt($request->password);
                    $user->password_reset_code = '';
                    $user->password_reset_otp = 0;
                    $user->save();
                    $status = "1";
                    $message = 'Password updated successfully';
                } else {
                    $message = 'Invalid otp';
                }
            } else {
                $message = 'Invalid otp';
            }
        }
        return response()->json(['status' => $status, 'message' => $message, 'errors' => $errors, 'oData' => $o_data]);
    }

    public function resend_forgot_password_otp(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $rules = [
            'password_reset_code' => 'required',
        ];
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            $status = "0";
            $message = $validator->errors()->first();
            $errors = $validator->messages();
        } else {

            $user = User::where('password_reset_code', $request->password_reset_code)->first();
            if ($user) {

                $otp = config('global.otp');
                User::where("id", $user->id)->update(['password_reset_otp' => $otp]);

                $name = $user->name ?? $user->first_name . ' ' . $user->last_name;
                $res = true;

                // Send Email

                if ($res) {
                    $message = "We have emailed an otp to reset your password please check your inbox";
                    $status = "1";
                    $o_data['password_reset_code'] = $request->password_reset_code;

                } else {
                    $status = "0";
                    $o_data = (object) [];
                    $message = 'Something went wrong';
                }

            } else {
                $o_data = (object) [];
                $message = "User not exist";
            }
        }
        return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => $o_data], 200);
    }

    public function social_login(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $rules = [
            'email' => 'required|email',
            'name' => 'required',
            'device_type' => 'required',
            'fcm_token' => 'required',
        ];
        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $message = $validator->errors()->first();
            $errors = $validator->messages();
            return response()->json([
                'status' => "0",
                'message' => $message,
                'error' => (object) $errors,
            ], 200);
        }

        $email = EncryptionHelper::encrypt(strtolower($request->email));

        $role = Role::firstOrCreate(
            ['name' => 'Driver'],
            ['guard_name' => 'api']
        );

        if ($user = User::where('email', $email)->first()) {

            $user->user_device_token = $request->fcm_token;
            $user->email_verified = 1;
            $user->role_id = $role->id;
            $user->active = 1;
            $user->is_social = 1;
            $user->user_access_token = $user->createToken('Personal Access Token')->accessToken->token;
            $user->save();

        } else {

            $user = new User();
            $user->name = $request->name;
            $user->email = $request->email;
            $user->password = Hash::make(uniqid());
            $user->user_device_type = $request->device_type;
            $user->user_device_token = $request->fcm_token;
            $user->active = 1;
            $user->is_social = 1;
            $user->role_id = $role->id;
            $user->save();
            $token = $user->createToken('Personal Access Token')->accessToken->token;
            $user->user_access_token = $token;
            $user->save();
        }

        $user = User::find($user->id);

        $status = "1";
        $message = "Logged In successfully";
        $o_data = convert_all_elements_to_string($user->toArray());

        return response()->json([
            'status' => $status,
            'message' => $message,
            'oData' => (object)$o_data,
            'errors' => (object)$errors,
        ]);
    }
    public function update_user_device_token(REQUEST $request){
        $status = "0";
        $message = "";
        $errors  = [];
        $o_data = [];
        $rules = [
            'access_token'=>'required',
            'user_device_token'=>'required',
            'device_type'=>'required'
        ];
        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $status = 0;
            $message = "Please fill all required fields";
            $errors = $validator->errors()->messages();

        }else{
            $user_id = validateAccesToken($request->access_token);
            if (!$user_id) {
                $status = "0";
                $message = "Invalid access token";
            } else {
                $user = User::find($user_id);
                if ($user) {
                    $user->user_device_token = $request->user_device_token;
                    $user->user_device_type  = $request->device_type;
                    $user->save();

                    $status = "1";
                    $message = "Device token updated successfully";
                } else {
                    $status = "0";
                    $message = "User not found";
                }
            }
        }
        return response()->json([
                'status' => $status,
                'message' => $message,
                'errors' => (object) $errors,
                'oData' => (object) $o_data,
            ], 200);

    }
}