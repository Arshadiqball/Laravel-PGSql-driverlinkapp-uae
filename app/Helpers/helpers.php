<?php

use App\Models\User;

if (! function_exists('web_date_in_timezone') ) 
{
    function web_date_in_timezone($date, $format="d M Y h:i A",$server_time_zone="Etc/GMT")
    {
//      $timezone = session('user_timezone');
        $timezone = 'Asia/Dubai';
        // $timezone = 'Asia/Riyadh';
        if(!$timezone){
            $timezone = $server_time_zone;
        }
        $timezone_server    = new DateTimeZone($server_time_zone);
        $timezone_user      = new DateTimeZone($timezone);
        $dt = new DateTime($date, $timezone_server);
        $dt->setTimezone($timezone_user);
        return $dt->format($format);
    }
}

if (! function_exists('convert_all_elements_to_string') ) 
{
    function convert_all_elements_to_string($data=null){
        if($data != null){
            array_walk_recursive($data, function (&$value, $key) {
                if (! is_object($value) ) {
                    $value = (string) $value;
                } else {
                    $json = json_encode($value);
                    $array = json_decode($json, true);
                    if(is_array($array)){
                        array_walk_recursive($array, function (&$obj_val, $obj_key) {
                            $obj_val = (string) $obj_val;
                        });
                    }
                    if (! empty($array) ) {
                        $json = json_encode($array);
                        $value = json_decode($json);
                    } else {
                        $value = new stdClass();
                    }
                }
            });
        }
        return $data;
    }
}

if (! function_exists('validateAccesToken') ) 
{
    function validateAccesToken($access_token)
    {

        $user = User::where(['user_access_token' => $access_token])->get();

        if ($user->count() == 0) {
            http_response_code(401);
            echo json_encode([
                'status' => "0",
                'message' => 'Invalid login',
                'oData' => (object) array(),
                'errors' => (object) [],
            ]);
            exit;

        } else {
            $user = $user->first();
            if ($user->active == 1) {
                return $user->id;
            } else {
                http_response_code(401);
                echo json_encode([
                    'status' => "0",
                    'message' => 'Invalid login',
                    'oData' => (object) array(),
                    'errors' => (object) [],
                ]);
                exit;
                return response()->json([
                    'status' => "0",
                    'message' => 'Invalid login',
                    'oData' => (object) array(),
                    'errors' => (object) [],
                ], 401);
                exit;
            }
        }
    }
}

if (!function_exists('getUserFromToken')) {
    function getUserFromToken($request) {
        $token = $request->header('Authorization');
        $token = str_replace('Bearer ', '', $token);
        return User::where('user_access_token', $token)->first();
    }
}