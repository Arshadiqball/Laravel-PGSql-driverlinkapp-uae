<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Convoy;
use App\Models\ConvoyMember;
use App\Models\ConvoyMusic;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class ConvoyController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'max_members' => 'required|integer|min:1',
            'image'       => 'required|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        $user = getUserFromToken($request);

        $convoyData = [
            'user_id'     => $user->id,
            'title'       => $validated['title'],
            'description' => $validated['description'] ?? null,
            'max_members' => $validated['max_members'],
        ];

        if ($request->hasFile('image')) {
            $fileName = time().'_'.uniqid().'.'.$request->file('image')->getClientOriginalExtension();
            $path = $request->file('image')->storeAs(
                config('global.convoy_image_upload_dir'),
                $fileName,
                config('global.upload_bucket')
            );
            $convoyData['image'] = Storage::disk(config('global.upload_bucket'))->url($path);
        }

        $convoy = Convoy::create($convoyData);

        ConvoyMember::create([
            'user_id' => $user->id,
            'convoy_id' => $convoy->id,
        ]);

        return $this->response(1, "Convoy created successfully.", $convoy, []);
    }

    public function list(Request $request)
    {
        $convoy = Convoy::with('user')->Select('id', 'user_id', 'title', 'description', 'max_members', 'image')->orderBy('id','desc')->get();
        return $this->response(1, "Convoy list fetched successfully!", $convoy, []);
    }

    public function details(Request $request, $id)
    {
        $user = getUserFromToken($request);

        $convoy = Convoy::with([
            'user:id,name,email,dial_code,phone,profile_picture',
            'members.user' => function ($query) {
                $query->select('id', 'name', 'email', 'dial_code', 'phone', 'profile_picture')
                    ->with(['vehicles' => function ($q) {
                        $q->where('is_current', 1)
                            ->select('id', 'user_id', 'make_id', 'model_id', 'color_id', 'year', 'plate_number', 'picture', 'is_current')
                            ->with(['make:id,name', 'model:id,model', 'color:id,hex_code,color_name']);
                    }]);
            },'music',
        ])->findOrFail($id);

        $isJoined = $convoy->members->where('user_id', $user->id)->isNotEmpty() ? 1 : 0;
        $convoy->setAttribute('is_joined', $isJoined);

        foreach ($convoy->members as $member) {
            if (isset($member->user) && isset($member->user->vehicles)) {
                $member->user->vehicle = $member->user->vehicles->first();
                unset($member->user->vehicles);
            }
        }

        return $this->response(1, "Convoy details fetched successfully!", $convoy, []);
    }

    public function join(Request $request, $convoy_id)
    {
        $user = getUserFromToken($request);

        $convoy = Convoy::findOrFail($convoy_id);

        $alreadyJoined = ConvoyMember::where('convoy_id', $convoy->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($alreadyJoined) {
            return $this->response(0, "You have already joined this convoy.", [], []);
        }

        $currentMembers = ConvoyMember::where('convoy_id', $convoy->id)->count();
        if ($currentMembers >= $convoy->max_members) {
            return $this->response(0, "Convoy is already full.", [], []);
        }

        ConvoyMember::create([
            'user_id' => $user->id,
            'convoy_id' => $convoy->id,
        ]);

        $convoy = Convoy::with([
            'user:id,name,email,dial_code,phone,profile_picture',
            'members.user:id,name,email,dial_code,phone,profile_picture'
        ])->find($convoy_id);

        return $this->response(1, "You have successfully joined the convoy!", $convoy, []);
    }

    public function leave(Request $request, $convoy_id)
    {
        $user = getUserFromToken($request);

        $convoy = Convoy::findOrFail($convoy_id);

        $member = ConvoyMember::where('convoy_id', $convoy->id)
            ->where('user_id', $user->id)
            ->first();

        if (!$member) {
            return $this->response(0, "You are not part of this convoy.", [], []);
        }

        $member->delete();

        return $this->response(1, "You have successfully left the convoy.", [], []);
    }

    /**
     * Upload music to convoy
     */
    public function upload_music(Request $request)
    {
        $status = "0";
        $message = "";
        $errors = [];
        $o_data = [];

        $rules = [
            'access_token' => 'required|string',
            'convoy_id' => 'required|integer|exists:convoys,id',
            'title' => 'required|string|max:255',
            'music_file' => 'required|file|mimes:mp3,wav,m4a,aac,flac', // 20MB max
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
                // Check if user is member of convoy
                $isMember = ConvoyMember::where('convoy_id', $request->convoy_id)
                    ->where('user_id', $user_id)
                    ->exists();

                if (!$isMember) {
                    $status = "0";
                    $message = "You must be a member of this convoy to upload music.";
                    $errors = ['convoy' => ['Not a convoy member.']];
                } else {
                    try {
                        DB::beginTransaction();

                        // Upload music file
                        $file = $request->file('music_file');
                        $fileName = time().'_'.uniqid().'.'.$file->getClientOriginalExtension();
                        $path = $file->storeAs(
                            'convoy_music',
                            $fileName,
                            config('global.upload_bucket')
                        );
                        $fileUrl = Storage::disk(config('global.upload_bucket'))->url($path);

                        // Create music record
                        $music = ConvoyMusic::create([
                            'convoy_id' => $request->convoy_id,
                            'uploaded_by' => $user_id,
                            'title' => $request->title,
                            'file_path' => $fileUrl,
                            'file_size' => $file->getSize(),
                            'duration' => $request->input('duration', null),
                            'is_playing' => 0
                        ]);

                        $music->load('uploader:id,name,profile_picture');

                        DB::commit();

                        $status = "1";
                        $message = "Music uploaded successfully.";
                        $o_data = [
                            'music' => convert_all_elements_to_string($music->toArray())
                        ];

                    } catch (\Exception $e) {
                        DB::rollBack();
                        
                        $status = "0";
                        $message = "Failed to upload music: " . $e->getMessage();
                        $errors = [
                            'exception' => [$e->getMessage()],
                            'line' => [$e->getLine()]
                        ];
                    }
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
     * Get convoy music list
     */
    public function get_convoy_music(Request $request)
    {
        $status = "0";
        $message = "";
        $errors = [];
        $o_data = [];

        $rules = [
            'access_token' => 'required|string',
            'convoy_id' => 'required|integer|exists:convoys,id',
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
                // Check if user is member of convoy
                $isMember = ConvoyMember::where('convoy_id', $request->convoy_id)
                    ->where('user_id', $user_id)
                    ->exists();

                if (!$isMember) {
                    $status = "0";
                    $message = "You must be a member of this convoy.";
                    $errors = ['convoy' => ['Not a convoy member.']];
                } else {
                    $musicList = ConvoyMusic::where('convoy_id', $request->convoy_id)
                        ->with('uploader:id,name,profile_picture')
                        ->orderBy('created_at', 'desc')
                        ->get();

                    $status = "1";
                    $message = "Music list retrieved successfully.";
                    $o_data = [
                        'music_list' => convert_all_elements_to_string($musicList->toArray()),
                        'total_count' => (string)$musicList->count()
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
     * Set music as playing (only one can play at a time)
     */
    public function set_music_playing(Request $request)
    {
        $status = "0";
        $message = "";
        $errors = [];
        $o_data = [];

        $rules = [
            'access_token' => 'required|string',
            'music_id' => 'required|integer|exists:convoy_music,id',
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
                $music = ConvoyMusic::find($request->music_id);

                if (!$music) {
                    $status = "0";
                    $message = "Music not found.";
                    $errors = ['music' => ['Music not found.']];
                } else {
                    // Check if user is member of convoy
                    $isMember = ConvoyMember::where('convoy_id', $music->convoy_id)
                        ->where('user_id', $user_id)
                        ->exists();

                    if (!$isMember) {
                        $status = "0";
                        $message = "You must be a member of this convoy.";
                        $errors = ['convoy' => ['Not a convoy member.']];
                    } else {
                        try {
                            DB::beginTransaction();

                            // Stop all other music in this convoy
                            ConvoyMusic::where('convoy_id', $music->convoy_id)
                                ->where('id', '!=', $music->id)
                                ->update(['is_playing' => 0]);

                            // Set this music as playing
                            $music->is_playing = 1;
                            $music->save();

                            $music->load('uploader:id,name,profile_picture');

                            DB::commit();

                            $status = "1";
                            $message = "Music set as playing successfully.";
                            $o_data = [
                                'music' => convert_all_elements_to_string($music->toArray())
                            ];

                        } catch (\Exception $e) {
                            DB::rollBack();
                            
                            $status = "0";
                            $message = "Failed to set music as playing: " . $e->getMessage();
                            $errors = [
                                'exception' => [$e->getMessage()],
                                'line' => [$e->getLine()]
                            ];
                        }
                    }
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
     * Stop music playing
     */
    public function stop_music(Request $request)
    {
        $status = "0";
        $message = "";
        $errors = [];
        $o_data = [];

        $rules = [
            'access_token' => 'required|string',
            'convoy_id' => 'required|integer|exists:convoys,id',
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
                // Check if user is member of convoy
                $isMember = ConvoyMember::where('convoy_id', $request->convoy_id)
                    ->where('user_id', $user_id)
                    ->exists();

                if (!$isMember) {
                    $status = "0";
                    $message = "You must be a member of this convoy.";
                    $errors = ['convoy' => ['Not a convoy member.']];
                } else {
                    // Stop all music in this convoy
                    ConvoyMusic::where('convoy_id', $request->convoy_id)
                        ->update(['is_playing' => 0]);

                    $status = "1";
                    $message = "Music stopped successfully.";
                    $o_data = [];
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
     * Delete music
     */
    public function delete_music(Request $request)
    {
        $status = "0";
        $message = "";
        $errors = [];
        $o_data = [];

        $rules = [
            'access_token' => 'required|string',
            'music_id' => 'required|integer|exists:convoy_music,id',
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
                $music = ConvoyMusic::find($request->music_id);

                if (!$music) {
                    $status = "0";
                    $message = "Music not found.";
                    $errors = ['music' => ['Music not found.']];
                } else {
                    // Check if user is the uploader or convoy creator
                    $convoy = Convoy::find($music->convoy_id);
                    
                    if ($music->uploaded_by != $user_id && $convoy->user_id != $user_id) {
                        $status = "0";
                        $message = "You don't have permission to delete this music.";
                        $errors = ['permission' => ['Permission denied.']];
                    } else {
                        $music->delete();

                        $status = "1";
                        $message = "Music deleted successfully.";
                        $o_data = [];
                    }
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
}
