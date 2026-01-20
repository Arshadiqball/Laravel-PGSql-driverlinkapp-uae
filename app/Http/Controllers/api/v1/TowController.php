<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Tow;

class TowController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'vehicle_id'  => 'required|integer|exists:user_vehicles,id',
            'description' => 'nullable|string',
            'location'    => 'required|string|max:255',
            'lat'         => 'nullable|numeric',
            'lng'         => 'nullable|numeric',
        ]);

        $user = getUserFromToken($request);

        $tow = Tow::create([
            'user_id'     => $user->id,
            'vehicle_id'  => $validated['vehicle_id'],
            'description' => $validated['description'] ?? null,
            'location'    => $validated['location'],
            'lat'         => $validated['lat'],
            'lng'         => $validated['lng'],
        ]);

        // Send notifications to nearby users in background
        if ($tow->lat && $tow->lng) {
            exec("php " . base_path() . "/artisan app:send-tow-notification " . $tow->id . " > /dev/null 2>&1 & ");
        }

        return $this->response(1, "Tow request created successfully.", $tow, []);
    }
}
