<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Services\FirebaseService;
use App\Services\FirebasePushNotificationService;
use Illuminate\Support\Facades\Validator;

class NotificationController extends Controller
{
    //
    public function __construct(FirebaseService $firebaseService,FirebasePushNotificationService $notificationService)
     {
 
         $this->database = $firebaseService->getDatabase();
         $this->notificationService = $notificationService;
       
     }
    public function setPushNotification(Request $request){
        $status = "1";
        $message = "Notification sent successfully";
        $o_data = [];
        $errors = [];

        // Validate the request
        $validator = Validator::make($request->all(), [
            'access_token' => 'required|string',
            'title' => 'required|string|max:255',
            'body' => 'required|string|max:255',
            'user_id' => 'required|exists:users,id',
            'data' => 'required|json',
        ]);

        if ($validator->fails()) {
            if ($validator->fails()) {
                $status = (string) 0;
                $message = $validator->errors()->first();
                $errors = $validator->messages();
                return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => (object)$o_data], 200); 
            }
        }

        $user_id = validateAccesToken($request->access_token);

        $user = User::find($request->user_id);

        // Filter bad words - pass false to get string instead of array
        $description = $request->body;
        $t = $request->title;
        $title = $t;
        $jsonData = json_decode($request->data, true);
        if($request->convey_id > 0){
            $members = ConvoyMember::with(['user'])->where('convoy_id',$request->convey_id)->where('user_id','!=',$user_id)->get();
            foreach($members as $member){
                if (!empty($member->user->user_device_token)) {
                    $result = $this->notificationService->sendNotification(
                        $member->user->user_device_token,
                        [
                                "title" => $title,
                                "body" => $description
                            ],
                        $jsonData
                    );
                    
                    // Log result properly
                    if (is_string($result)) {
                        \Log::info("FCM Response: " . $result);
                    } else {
                        \Log::info("FCM Response: " . json_encode($result));
                    }
                } else {
                    $message = "User device token not found";
                }
            }
        }else{
            if (!empty($user->user_device_token)) {
                $result = $this->notificationService->sendNotification(
                    $user->user_device_token,
                    [
                            "title" => $title,
                            "body" => $description
                        ],
                    $jsonData
                );
                
                // Log result properly
                if (is_string($result)) {
                    \Log::info("FCM Response: " . $result);
                } else {
                    \Log::info("FCM Response: " . json_encode($result));
                }
            } else {
                $message = "User device token not found";
            }
        }
        return response()->json(['status' => "", 'error' => $errors, 'message' => $message, 'oData' => (object)[]], 200);  
    }

    public function setCustomNotification(Request $request){
        $status = "1";
        $message = "Notification sent successfully";
        $o_data = [];
        $errors = [];

        // Validate the request
        $validator = Validator::make($request->all(), [
            'access_token' => 'required|string',
            'title' => 'required|string|max:255',
            'body' => 'required|string|max:255',
            'user_id' => 'required|exists:users,id',
            'data' => 'required|json',
            'ntype' => 'required|string|max:50',
        ]);

        if ($validator->fails()) {
            if ($validator->fails()) {
                $status = (string) 0;
                $message = $validator->errors()->first();
                $errors = $validator->messages();
                return response()->json(['status' => $status, 'error' => $errors, 'message' => $message, 'oData' => (object)$o_data], 200); 
            }
        }

        $user_id = validateAccesToken($request->access_token);

        $user = User::find($request->user_id);

        // Filter bad words - pass false to get string instead of array
        $description = $request->body;
        $t = $request->title;
        $title = $t;
        $jsonData = json_decode($request->data, true);
        $ntype = $request->ntype;
        $notification_id = time(); 
        // Firebase Realtime Notification
        $firebaseService = app(FirebaseService::class);
        $database = $firebaseService->getDatabase();
        
        if (!empty($user->firebase_user_key)) {
            $notification_data = [];
            $notification_data["Nottifications/" . $user->firebase_user_key . "/" . $notification_id] = $jsonData;
            
            try {
                $database->getReference()->update($notification_data);
            } catch (\Exception $e) {
                $this->error('Firebase notification failed for user ' . $user->id . ': ' . $e->getMessage());
            }
        }
            if (!empty($user->user_device_token)) {
                $result = $this->notificationService->sendNotification(
                    $user->user_device_token,
                    [
                            "title" => $title,
                            "body" => $description
                        ],
                    $jsonData
                );
                
                // Log result properly
                if (is_string($result)) {
                    \Log::info("FCM Response: " . $result);
                } else {
                    \Log::info("FCM Response: " . json_encode($result));
                }
            } else {
                $message = "User device token not found";
            }
        
        return response()->json(['status' => "", 'error' => $errors, 'message' => $message, 'oData' => (object)[]], 200);  
    }
}
