<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Convoy;
use Illuminate\Http\Request;

class ConvoyController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $view   = $request->input('view', 'list'); //grid

        $convoys = Convoy::with([
                'user' => fn($q) => $q->select('id', 'name', 'profile_picture'),
                'user.vehicles' => fn($q) => $q->where('is_current', 1)
                    ->with(['make:id,name', 'model:id,model', 'color:id,hex_code,color_name'])
            ])
            ->select('id', 'user_id', 'title', 'description', 'max_members', 'image', 'created_at')
            ->when($search, fn($q) => $q->where('title', 'like', "%{$search}%")
                ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$search}%")))
            ->orderByDesc('id')
            ->paginate(12);

        foreach ($convoys as $convoy) {
            $convoy->current_members = $convoy->members()->count();
            $convoy->join_count = $convoy->current_members;
            $convoy->created_time = $convoy->created_at->format('d M Y, h:i A');
        }

        if ($request->ajax()) {
            return view("admin.convoys.partials.{$view}", compact('convoys'))->render();
        }

        return view('admin.convoys.index', compact('convoys', 'view'));
    }

    public function show(Convoy $convoy)
    {
        $convoy->load([
            'user' => fn($q) => $q->select('id', 'name', 'profile_picture', 'email', 'phone'),
            'user.vehicles' => fn($q) => $q->where('is_current', 1)
                ->with(['make', 'model', 'color']),
            'members.user' => fn($q) => $q->select('id', 'name', 'profile_picture', 'email', 'phone')
                ->with(['vehicles' => fn($v) => $v->where('is_current', 1)
                    ->with(['make', 'model', 'color'])])
        ]);

        $convoy->current_members = $convoy->members()->count();
        $convoy->created_time = $convoy->created_at->format('d M Y, h:i A');

        return view('admin.convoys.show', compact('convoy'));
    }

    public function destroy(Convoy $convoy)
    {
        $convoy->members()->delete();
        $convoy->delete();
        return back()->with('success', 'Convoy deleted successfully.');
    }
}
