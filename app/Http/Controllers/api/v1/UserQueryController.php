<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\UserQuery;
use Illuminate\Support\Facades\Validator;

class UserQueryController extends Controller
{
    public function store(Request $request)
    {
        $user = getUserFromToken($request);

        $validator = Validator::make($request->all(), [
            'subject' => 'required|string|max:255',
            'message' => 'required|string',
        ]);

        if ($validator->fails()) {
            $firstError = $validator->errors()->first();
            return $this->response(0, $firstError, [], $validator->errors());
        }

        $query = UserQuery::create([
            'subject' => $request->subject,
            'message' => $request->message,
        ]);

        return $this->response(1, "Your query has been submitted successfully!", $query, []);
    }
}
