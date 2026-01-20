<?php

namespace App\Http\Controllers\Admin;

use Carbon\Carbon;
use App\Models\Story;
use App\Models\StoryLike;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Flasher\Toastr\Laravel\Facade\Toastr;

class StoryController extends Controller
{

    public function index(Request $request)
    {
        $search = $request->input('search');
        $view = $request->input('view', 'list'); // grid or list

        $stories = Story::with(['user'])
            ->select('*')
            ->when($search, fn($q) => $q->where('title', 'like', "%{$search}%")
                ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$search}%")))
            ->orderBy('id', 'desc')
            ->paginate(12);

        foreach ($stories as $story) {
            $createdAt = Carbon::parse($story->created_at);
            $story->created_time = $createdAt->diffInHours(now()) >= 24
                ? $createdAt->format('d M Y, h:i A')
                : $createdAt->diffForHumans();
            $story->total_likes = (string) $story->likes()->count();
        }

        if ($request->ajax()) {
            return view("admin.stories.partials.{$view}", compact('stories'))->render();
        }

        return view('admin.stories.index', compact('stories', 'view'));
    }

    public function show(Story $story)
    {
        $story->load(['user', 'likes.user']);

        $createdAt = Carbon::parse($story->created_at);
        $formattedTime = $createdAt->diffInHours(now()) >= 24
            ? $createdAt->format('d M Y, h:i A')
            : $createdAt->diffForHumans();

        $likedUsers = $story->likes->map(fn($l) => [
            'id' => (string) $l->user->id,
            'name' => $l->user->name,
        ]);

        return view('admin.stories.show', compact('story', 'formattedTime', 'likedUsers'));
    }

    public function edit(Story $story)
    {
        return view('admin.stories.edit', compact('story'));
    }

    public function update(Request $request, Story $story)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
        ]);

        $data = [
            'title' => $validated['title'],
            'description' => $validated['description'],
        ];

        if ($request->hasFile('image')) {
            if ($story->image) {
                $oldPath = parse_url($story->image, PHP_URL_PATH);
                Storage::disk(config('global.upload_bucket'))->delete(ltrim($oldPath, '/'));
            }
            $fileName = time() . '_' . uniqid() . '.' . $request->file('image')->extension();
            $path = $request->file('image')->storeAs(config('global.story_image_upload_dir'), $fileName, config('global.upload_bucket'));
            $data['image'] = Storage::disk(config('global.upload_bucket'))->url($path);
        }

        $story->update($data);

        Toastr::success('Story updated successfully.');
        return redirect()->route('admin.stories.show', $story)
            ->with('success', 'Story updated successfully.');
    }

    public function destroy(Story $story)
    {
        if ($story->image) {
            $path = parse_url($story->image, PHP_URL_PATH);
            Storage::disk(config('global.upload_bucket'))->delete(ltrim($path, '/'));
        }
        $story->delete();

        toastr()->success('Story deleted successfully.');
        return back();
    }

    public function toggleStatus(Story $story)
    {
        $story->status = $story->status === 'active' ? 'inactive' : 'active';
        $story->save();

        return response()->json([
            'status' => 1,
            'new_status' => $story->status,
            'message' => 'Status updated.'
        ]);
    }

    public function like(Story $story)
    {
        $user = auth()->user();
        $exists = StoryLike::where('story_id', $story->id)->where('user_id', $user->id)->exists();

        if ($exists) {
            return response()->json(['status' => 0, 'message' => 'Already liked.']);
        }

        StoryLike::create(['story_id' => $story->id, 'user_id' => $user->id]);
        $count = $story->likes()->count();

        return response()->json([
            'status' => 1,
            'total_likes' => (string) $count,
            'is_liked' => '1'
        ]);
    }

    public function unlike(Story $story)
    {
        $like = StoryLike::where('story_id', $story->id)
            ->where('user_id', auth()->id())
            ->first();

        if (!$like) {
            return response()->json(['status' => 0, 'message' => 'Not liked.']);
        }

        $like->delete();
        $count = $story->likes()->count();

        return response()->json([
            'status' => 1,
            'total_likes' => (string) $count,
            'is_liked' => '0'
        ]);
    }
}
