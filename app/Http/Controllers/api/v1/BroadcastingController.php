<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\BroadcastingTrigger;
use App\Models\User;
use App\Models\Alert;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class BroadcastingController extends Controller
{
    /**
     * Trigger Broadcasting alert
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function trigger_broadcasting(Request $request)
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
                $message = "You need to be logged in to trigger broadcasting.";
                $errors = ['auth' => ['Invalid access token.']];
            } else {
                try {
                    DB::beginTransaction();

                    // Create Broadcasting trigger
                    $broadcastingTrigger = new BroadcastingTrigger();
                    $broadcastingTrigger->user_id = $user_id;
                    $broadcastingTrigger->latitude = $request->input('latitude');
                    $broadcastingTrigger->longitude = $request->input('longitude');
                    $broadcastingTrigger->alert_id = $request->input('alert_id', 0);
                    $broadcastingTrigger->status = 0; // 0 = active, 1 = resolved
                    $broadcastingTrigger->save();

                    DB::commit();

                    exec("php " . base_path() . "/artisan app:send-broadcasting-notification " . $broadcastingTrigger->id . " > /dev/null 2>&1 & ");

                    $status = "1";
                    $message = "Broadcasting triggered successfully.";
                    $o_data = [
                        'broadcasting_trigger_id' => (string)$broadcastingTrigger->id,
                        'user_id' => (string)$broadcastingTrigger->user_id,
                        'latitude' => $broadcastingTrigger->latitude,
                        'longitude' => $broadcastingTrigger->longitude,
                        'alert_id' => (string)$broadcastingTrigger->alert_id,
                        'status' => (string)$broadcastingTrigger->status,
                        'triggered_at' => $broadcastingTrigger->created_at->format('Y-m-d H:i:s'),
                    ];

                } catch (\Exception $e) {
                    DB::rollBack();
                    
                    $status = "0";
                    $message = "Failed to trigger broadcasting: " . $e->getMessage();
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
     * Get user's Broadcasting triggers history
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function get_broadcasting_history(Request $request)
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

                $broadcastingTriggers = BroadcastingTrigger::where('user_id', $user_id)
                    ->with('alert')
                    ->orderBy('created_at', 'desc')
                    ->skip($offset)
                    ->take($limit)
                    ->get();

                $totalCount = BroadcastingTrigger::where('user_id', $user_id)->count();

                $status = "1";
                $message = "Broadcasting history retrieved successfully.";
                $o_data = [
                    'list' => convert_all_elements_to_string($broadcastingTriggers->toArray()),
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
     * Update Broadcasting trigger status
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update_broadcasting_status(Request $request)
    {
        $status = "0";
        $message = "";
        $errors = [];
        $o_data = [];

        $rules = [
            'access_token' => 'required|string',
            'broadcasting_trigger_id' => 'required|integer|exists:broadcasting_triggers,id',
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
                $broadcastingTrigger = BroadcastingTrigger::where('id', $request->broadcasting_trigger_id)
                    ->where('user_id', $user_id)
                    ->first();

                if (!$broadcastingTrigger) {
                    $status = "0";
                    $message = "Broadcasting trigger not found or you don't have permission to update it.";
                    $errors = ['broadcasting_trigger' => ['Broadcasting trigger not found.']];
                } else {
                    $broadcastingTrigger->status = $request->input('status');
                    $broadcastingTrigger->save();

                    $status = "1";
                    $message = "Broadcasting trigger status updated successfully.";
                    $o_data = [
                        'broadcasting_trigger_id' => (string)$broadcastingTrigger->id,
                        'status' => (string)$broadcastingTrigger->status,
                        'updated_at' => $broadcastingTrigger->updated_at->format('Y-m-d H:i:s'),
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
     * Get active Broadcasting triggers (for users in the area or admin)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function get_active_broadcasting_triggers(Request $request)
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

                // Get active Broadcasting triggers (status = 0)
                $broadcastingTriggers = BroadcastingTrigger::where('status', 0)
                    ->with(['user', 'alert'])
                    ->orderBy('created_at', 'desc')
                    ->skip($offset)
                    ->take($limit)
                    ->get();

                $totalCount = BroadcastingTrigger::where('status', 0)->count();

                $status = "1";
                $message = "Active broadcasting triggers retrieved successfully.";
                $o_data = [
                    'broadcasting_triggers' => convert_all_elements_to_string($broadcastingTriggers->toArray()),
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
