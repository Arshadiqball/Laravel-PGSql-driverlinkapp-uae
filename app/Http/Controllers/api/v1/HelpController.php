<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Help;
use Illuminate\Support\Facades\Storage;

class HelpController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'location'    => 'nullable|string|max:255',
            'latitude'    => 'nullable|string',
            'longitude'   => 'nullable|string',
            'image'       => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        $user = getUserFromToken($request);

        $helpData = [
            'user_id'     => $user->id,
            'title'       => $validated['title'],
            'description' => $validated['description'] ?? null,
            'location'    => $validated['location'] ?? null,
            'latitude'    => $validated['latitude'] ?? null,
            'longitude'   => $validated['longitude'] ?? null,
        ];

        if ($request->hasFile('image')) {
            $fileName = time().'_'.uniqid().'.'.$request->file('image')->getClientOriginalExtension();
            $path = $request->file('image')->storeAs(
                config('global.help_image_upload_dir'),
                $fileName,
                config('global.upload_bucket')
            );
            $helpData['image'] = Storage::disk(config('global.upload_bucket'))->url($path);
        }

        $help = Help::create($helpData);

        // Send notifications to nearby users in background
        if ($help->latitude && $help->longitude) {
            exec("php " . base_path() . "/artisan app:send-help-notification " . $help->id . " > /dev/null 2>&1 & ");
        }

        return $this->response(1, "Help request created successfully.", $help, []);
    }
}
