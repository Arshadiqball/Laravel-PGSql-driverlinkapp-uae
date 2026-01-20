<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Story;
use App\Models\StoryLike;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class StoryController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'caption'     => 'required|string|max:255',
            'description' => 'nullable|string',
            'image'       => 'required|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        $user = getUserFromToken($request);

        $storyData = [
            'user_id'     => $user->id,
            'title'       => $validated['title'],
            'caption'     => $validated['caption'],
            'description' => $validated['description'] ?? null,
        ];

        if ($request->hasFile('image')) {
            $fileName = time().'_'.uniqid().'.'.$request->file('image')->getClientOriginalExtension();
            $path = $request->file('image')->storeAs(
                config('global.story_image_upload_dir'),
                $fileName,
                config('global.upload_bucket')
            );
            $storyData['image'] = Storage::disk(config('global.upload_bucket'))->url($path);
        }

        $story = Story::create($storyData);

        return $this->response(1, "Story created successfully.", $story, []);
    }

    public function list(Request $request)
    {
        $user = getUserFromToken($request);

        $stories = Story::with('user')->Select('id', 'user_id', 'title', 'caption', 'image', 'created_at')->orderBy('id','desc')->get();

        foreach($stories as $story){
            $isLiked = $story->likedByUser($user->id);

            $createdAt = Carbon::parse($story->created_at);
            $story['created_time'] = $createdAt->diffInHours(now()) >= 24
                ? $createdAt->format('d M Y, h:i A')
                : $createdAt->diffForHumans();

            $story['is_liked'] = $isLiked ? '1' : '0';
        }

        return $this->response(1, "stories fetched successfully!", $stories, []);
    }

    public function likeStory(Request $request)
    {
        $user = getUserFromToken($request);

        $request->validate([
            'story_id' => 'required|exists:stories,id',
        ]);

        $storyId = $request->story_id;

        $story = Story::find($request->storyId);

        $alreadyLiked = StoryLike::where('story_id', $storyId)
            ->where('user_id', $user->id)
            ->exists();

        if ($alreadyLiked) {
            return $this->response(0, "You have already liked this story.", [], []);
        }

        StoryLike::create([
            'story_id' => $storyId,
            'user_id' => $user->id,
        ]);

        $totalLikes = StoryLike::where('story_id', $storyId)->count();

        $o_data = [
            'story_id' => (string) $storyId,
            'total_likes' => (string) $totalLikes,
            'is_liked' => '1',
        ];

        return $this->response(1, "Story liked successfully!", $o_data, []);
    }

    public function unlikeStory(Request $request)
    {
        $user = getUserFromToken($request);

        $request->validate([
            'story_id' => 'required|exists:stories,id',
        ]);

        $storyId = $request->story_id;

        $like = StoryLike::where('story_id', $storyId)
            ->where('user_id', $user->id)
            ->first();

        if (!$like) {
            return $this->response(0, "You have not liked this story.", [], []);
        }

        $like->delete();

        $totalLikes = StoryLike::where('story_id', $storyId)->count();

        $o_data = [
            'story_id' => (string) $storyId,
            'total_likes' => (string) $totalLikes,
            'is_liked' => '0',
        ];

        return $this->response(1, "Story unliked successfully!", $o_data, []);
    }

    public function details(Request $request, $id)
    {
        $user = getUserFromToken($request);

        $story = Story::with(['user', 'likes.user'])
            ->find($id);

        if (!$story) {
            return $this->response(0, "Story not found.", [], []);
        }

        $isLiked = $story->likedByUser($user->id);

        $likedUsers = $story->likes->map(function ($like) {
            return [
                'id' => (string) $like->user->id,
                'name' => (string) $like->user->name,
                'email' => (string) $like->user->email,
            ];
        });

        $createdAt = Carbon::parse($story->created_at);
        $formattedTime = $createdAt->diffInHours(now()) >= 24
            ? $createdAt->format('d M Y, h:i A')
            : $createdAt->diffForHumans();

        $o_data = [
            'id' => (string) $story->id,
            'title' => (string) $story->title,
            'caption' => (string) $story->caption,
            'description' => (string) $story->description,
            'image' => (string) $story->image,
            'status' => (string) $story->status,
            'created_time' => $formattedTime,
            'author' => [
                'id' => (string) $story->user->id,
                'name' => (string) $story->user->name,
                'email' => (string) $story->user->email,
            ],
            'total_likes' => (string) $story->likes->count(),
            'is_liked' => $isLiked ? '1' : '0',
            'liked_users' => $likedUsers,
        ];

        return $this->response(1, "Story details fetched successfully!", $o_data, []);
    }
}
