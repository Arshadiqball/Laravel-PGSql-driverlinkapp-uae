<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SOSTrigger;
use App\Models\User;
use App\Models\Alert;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class SOSController extends Controller
{
    /**
     * Trigger SOS alert
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function trigger_sos(Request $request)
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
                $message = "You need to be logged in to trigger SOS.";
                $errors = ['auth' => ['Invalid access token.']];
            } else {
                try {
                    DB::beginTransaction();

                    // Create SOS trigger
                    $sosTrigger = new SOSTrigger();
                    $sosTrigger->user_id = $user_id;
                    $sosTrigger->latitude = $request->input('latitude');
                    $sosTrigger->longitude = $request->input('longitude');
                    $sosTrigger->alert_id = $request->input('alert_id', 0);
                    $sosTrigger->status = 0; // 0 = active, 1 = resolved
                    $sosTrigger->convey_id = $request->input('convey_id', 0)??0;
                    $sosTrigger->save();

                    

                    

                    DB::commit();


                    exec("php " . base_path() . "/artisan app:send-sos-notification " . $sosTrigger->id . " > /dev/null 2>&1 & ");

                    $status = "1";
                    $message = "SOS triggered successfully.";
                    $o_data = [
                        'sos_trigger_id' => (string)$sosTrigger->id,
                        'user_id' => (string)$sosTrigger->user_id,
                        'latitude' => $sosTrigger->latitude,
                        'longitude' => $sosTrigger->longitude,
                        'alert_id' => (string)$sosTrigger->alert_id,
                        'status' => (string)$sosTrigger->status,
                        'triggered_at' => $sosTrigger->created_at->format('Y-m-d H:i:s'),
                    ];

                   
                } catch (\Exception $e) {
                    DB::rollBack();
                    
                    $status = "0";
                    $message = "Failed to trigger SOS: " . $e->getMessage();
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
    public function get_sos_history(Request $request)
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

                $sosTriggers = SOSTrigger::where('user_id', $user_id)
                    ->with(['alert','convey'])
                    ->orderBy('created_at', 'desc')
                    ->skip($offset)
                    ->take($limit)
                    ->get();

                $totalCount = SOSTrigger::where('user_id', $user_id)->count();

                $status = "1";
                $message = "SOS history retrieved successfully.";
                $o_data = [
                    'list' => convert_all_elements_to_string($sosTriggers->toArray()),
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

    /**
     * Update SOS trigger status
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update_sos_status(Request $request)
    {
        $status = "0";
        $message = "";
        $errors = [];
        $o_data = [];

        $rules = [
            'access_token' => 'required|string',
            'sos_trigger_id' => 'required|integer|exists:sos_triggers,id',
            'status' => 'required|integer|in:0,1', // 0 = active, 1 = resolved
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
                $sosTrigger = SOSTrigger::where('id', $request->sos_trigger_id)
                    ->where('user_id', $user_id)
                    ->first();

                if (!$sosTrigger) {
                    $status = "0";
                    $message = "SOS trigger not found or you don't have permission to update it.";
                    $errors = ['sos_trigger' => ['SOS trigger not found.']];
                } else {
                    $sosTrigger->status = $request->input('status');
                    $sosTrigger->save();

                    $status = "1";
                    $message = "SOS trigger status updated successfully.";
                    $o_data = [
                        'sos_trigger_id' => (string)$sosTrigger->id,
                        'status' => (string)$sosTrigger->status,
                        'updated_at' => $sosTrigger->updated_at->format('Y-m-d H:i:s'),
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
     * Get active SOS triggers (for emergency contacts or admin)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function get_active_sos_triggers(Request $request)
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

                // Get active SOS triggers (status = 0)
                $sosTriggers = SOSTrigger::where('status', 0)
                    ->with(['user', 'alert'])
                    ->orderBy('created_at', 'desc')
                    ->skip($offset)
                    ->take($limit)
                    ->get();

                $totalCount = SOSTrigger::where('status', 0)->count();

                $status = "1";
                $message = "Active SOS triggers retrieved successfully.";
                $o_data = [
                    'sos_triggers' => convert_all_elements_to_string($sosTriggers->toArray()),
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
