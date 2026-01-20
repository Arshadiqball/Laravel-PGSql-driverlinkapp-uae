<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class ApiAuthMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->header('Authorization');

        if (!$token) {
            return response()->json([
                'status' => "0",
                'message' => 'Missing Authorization header.',
                'errors' => (object)[],
                'oData' => (object)[],
            ], 401);
        }

        $token = str_replace('Bearer ', '', $token);

        $user = User::where('user_access_token', $token)->first();

        if (!$user || $user->active != 1) {
            return response()->json([
                'status' => "0",
                'message' => 'Unauthorized access. Please login again.',
                'errors' => (object)[],
                'oData' => (object)[],
            ], 401);
        }

        // auth()->setUser($user);

        return $next($request);
    }
}
