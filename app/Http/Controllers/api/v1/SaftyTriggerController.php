<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SaftyTrigger;
use App\Models\User;
use App\Models\Alert;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class SaftyTriggerController extends Controller
{
    //
    public function trigger_safty(Request $request)
    {
        $status = "0";
        $message = "";
        $errors = [];
        $o_data = [];

        $rules = [
            'access_token' => 'required|string',
            'latitude' => 'required|string',
            'longitude' => 'required|string',
            'alert_id' => 'nullable|integer|exists:alerts,id',
            'type' => 'required|string',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation errors occurred.";
            $errors = $validator->errors();
        } else {
            $user_id = validateAccesToken($request->access_token);
            
            if (!$user_id) {
                $status = "0";
                $message = "You need to be logged in to trigger Safty.";
                $errors = ['auth' => ['Invalid access token.']];
            } else {
                try {
                    DB::beginTransaction();

                    // Create SOS trigger
                    $sosTrigger = new SaftyTrigger();
                    $sosTrigger->user_id = $user_id;
                    $sosTrigger->latitude = $request->input('latitude');
                    $sosTrigger->longitude = $request->input('longitude');
                    $sosTrigger->alert_id = $request->input('alert_id', 0)??0;
                    $sosTrigger->type = $request->input('type');
                    $sosTrigger->plate_number = $request->input('plate_number', null);
                    $sosTrigger->status = 0; // 0 = active, 1 = resolved
                    $sosTrigger->convey_id = $request->input('convey_id', 0)??0;
                    $sosTrigger->save();

                    

                    

                    DB::commit();


                    exec("php " . base_path() . "/artisan app:send-saft-notification " . $sosTrigger->id . " > /dev/null 2>&1 & ");

                    $status = "1";
                    $message = "Safety triggered successfully.";
                    $o_data = [
                        'sos_trigger_id' => (string)$sosTrigger->id,
                        'user_id' => (string)$sosTrigger->user_id,
                        'latitude' => $sosTrigger->latitude,
                        'longitude' => $sosTrigger->longitude,
                        'alert_id' => (string)$sosTrigger->alert_id,
                        'type' => $sosTrigger->type,
                        'plate_number' => $sosTrigger->plate_number,
                        'status' => (string)$sosTrigger->status,
                        'triggered_at' => $sosTrigger->created_at->format('Y-m-d H:i:s'),
                    ];

                    
                } catch (\Exception $e) {
                    DB::rollBack();
                    
                    $status = "0";
                    $message = "Failed to trigger Safety: " . $e->getMessage();
                    $errors = [
                        'exception' => [$e->getMessage()],
                        'line' => [$e->getLine()]
                    ];
                }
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
     * Get user's SOS triggers history
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function get_safty_history(Request $request)
    {
        $status = "0";
        $message = "";
        $errors = [];
        $o_data = [];

        $rules = [
            'access_token' => 'required|string',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation errors occurred.";
            $errors = $validator->errors();
        } else {
            $user_id = validateAccesToken($request->access_token);
            
            if (!$user_id) {
                $status = "0";
                $message = "You need to be logged in.";
                $errors = ['auth' => ['Invalid access token.']];
            } else {
                $page = $request->input('page', 1);
                $limit = $request->input('limit', 20);
                $offset = ($page - 1) * $limit;

                $sosTriggers = SaftyTrigger::where('user_id', $user_id)
                    ->with(['alert','convey'])
                    ->orderBy('created_at', 'desc')
                    ->skip($offset)
                    ->take($limit)
                    ->get();

                $totalCount = SaftyTrigger::where('user_id', $user_id)->count();

                $status = "1";
                $message = "Safety history retrieved successfully.";
                foreach($sosTriggers as $k=> $trigger){
                    if(empty($trigger->alert)){
                        $sosTriggers[$k]->alert = (object)[];
                    }
                }
                $o_data = [
                    'list' => convert_all_elements_to_string($sosTriggers->toArray(),true),
                    'total_count' => (string)$totalCount,
                    'page' => (string)$page,
                    'limit' => (string)$limit,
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
}
