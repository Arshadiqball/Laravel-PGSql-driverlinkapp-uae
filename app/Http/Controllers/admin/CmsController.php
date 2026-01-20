<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CMSPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CmsController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $pages = CMSPage::query()
            ->when($search, fn($q) => $q->where('title', 'like', "%{$search}%"))
            ->orderByDesc('id')
            ->paginate(15);

        foreach ($pages as $page) {
            $page->created_time = $page->created_at->format('d M Y, h:i A');
        }

        if ($request->ajax()) {
            return view('admin.cms.partials.list', compact('pages'))->render();
        }

        return view('admin.cms.index', compact('pages'));
    }

    public function create()
    {
        return view('admin.cms.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'   => 'required|string|max:255',
            'content' => 'required',
            'image'   => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'status'  => 'required|in:0,1',
        ]);

        if ($request->hasFile('image')) {
            $fileName = time() . '_' . uniqid() . '.' . $request->file('image')->getClientOriginalExtension();
            $path = $request->file('image')->storeAs('cms', $fileName, 'public');
            $validated['image'] = asset('storage/' . $path);
        }

        CMSPage::create($validated);

        return redirect()->route('admin.cms.index')->with('success', 'Page created.');
    }

    public function edit(CMSPage $cms)
    {
        return view('admin.cms.edit', compact('cms'));
    }

    public function update(Request $request, CMSPage $cms)
    {
        $validated = $request->validate([
            'title'   => 'required|string|max:255',
            'content' => 'required',
            'image'   => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'status'  => 'required|in:0,1',
        ]);

        if ($request->hasFile('image')) {
            if ($cms->image) {
                $oldPath = str_replace(asset('storage/'), '', $cms->image);
                Storage::disk('public')->delete($oldPath);
            }
            $fileName = time() . '_' . uniqid() . '.' . $request->file('image')->getClientOriginalExtension();
            $path = $request->file('image')->storeAs('cms', $fileName, 'public');
            $validated['image'] = asset('storage/' . $path);
        }

        $cms->update($validated);

        return redirect()->route('admin.cms.index')->with('success', 'Page updated.');
    }

    public function destroy(CMSPage $cms)
    {
        if ($cms->image) {
            $path = str_replace(asset('storage/'), '', $cms->image);
            Storage::disk('public')->delete($path);
        }
        $cms->delete();
        return back()->with('success', 'Page deleted.');
    }
}
