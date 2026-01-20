<?php

namespace App\Http\Controllers\admin;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Alert;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MasterController extends Controller
{
    public function safety_hazard_index(Request $request)
    {
        $page_heading = 'Safety and Hazard';
        return view('admin.pages.masters.safety.list', compact('page_heading'));
    }

    public function safety_hazard_list(Request $request)
    {
        $query = Alert::query()
            ->with(['parent'])
            ->where('type', 'safety');

        if ($request->has('search') && $request->search['value']) {
            $search = $request->search['value'];
            $query->where(function($q) use($search) {
                $q->where('key', 'ILIKE', "%{$search}%")
                ->orWhereHas('parent', function($sub) use($search) {
                    $sub->where('key', 'ILIKE', "%{$search}%");
                });
            });
        }

        $query->orderBy('id', 'desc');

        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->addColumn('icon', function($row) {
                $dummyImage = asset('assets/images/DriveLink-logo.png');
                $image = $row->icon ? asset($row->icon) : $dummyImage;
                return "<img src='{$image}' onerror='this.onerror=null;this.src=\"{$dummyImage}\";' alt='Icon' class='rounded' style='width: 60px; height: 60px; object-fit: cover;'>";
            })
            ->editColumn('key', function($row) {
                return e($row->key);
            })
            ->addColumn('parent', function($row) {
                return $row->parent ? e($row->parent->key) : '-';
            })
            ->addColumn('status', function($row) {
                $checked = $row->status ? 'checked' : '';
                $statusLabel = $row->status ? 'Active' : 'Inactive';
                // return "
                //     <div class='form-check form-switch text-center'>
                //         <input class='form-check-input change-status' type='checkbox' role='switch' 
                //             data-id='{$row->id}' {$checked}>
                //         <label class='form-check-label'>{$statusLabel}</label>
                //     </div>
                // ";
                return $statusLabel;
            })

            ->addColumn('action', function($row) {
                return "
                    <ul class='list-inline hstack gap-2 mb-0'>
                        <li class='list-inline-item' title='View'>
                            <a href='".route('admin.masters.safety-hazard-show', $row->id)."' class='text-primary d-inline-block'>
                                <i class='ri-eye-fill fs-16'></i>
                            </a>
                        </li>
                        <li class='list-inline-item edit' title='Edit'>
                            <a href='".route('admin.masters.safety-hazard-edit', $row->id)."' class='text-primary d-inline-block edit-item-btn'>
                                <i class='ri-pencil-fill fs-16'></i>
                            </a>
                        </li>
                        <li class='list-inline-item' title='Remove'>
                            <a href='#' class='text-danger d-inline-block remove-item-btn' data-id='{$row->id}' data-bs-toggle='modal' data-bs-target='#deleteAlert'>
                                <i class='ri-delete-bin-5-fill fs-16'></i>
                            </a>
                        </li>
                    </ul>
                ";
            })

            ->rawColumns(['icon', 'status', 'action'])
            ->toJson();
    }

    public function safety_hazard_create()
    {
        $page_heading = "Create Safety & Hazard";
        $alert = new Alert();
        $is_edit = false;
        $is_view = false;

        return view('admin.pages.masters.safety.form', compact('page_heading', 'alert', 'is_edit', 'is_view'));
    }

    public function safety_hazard_store(Request $request)
    {
        $validated = $request->validate([
            'key' => 'required|string|max:255',
            'value' => 'nullable|string',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'status' => 'required|boolean',
            'parent_id' => ['nullable','integer','exists:alerts,id'],
        ]);

        if ($request->hasFile('icon')) {
            $file = $request->file('icon');
            $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();

            $path = Storage::disk(config('global.upload_bucket'))->putFileAs(
                config('global.master_icons_upload_dir'),
                $file,
                $fileName,
                'public'
            );

            $validated['icon'] = Storage::disk(config('global.upload_bucket'))->url($path);
        }

        $validated['type'] = 'safety';
        Alert::create($validated);

        return redirect()->route('admin.masters.safety-hazard-index')->with('success', 'Safety & Hazard created successfully.');
    }

    public function safety_hazard_show($id)
    {
        $alert = Alert::findOrFail($id);
        $page_heading = "View Safety & Hazard";
        $is_edit = false;
        $is_view = true;

        return view('admin.pages.masters.safety.form', compact('page_heading', 'alert', 'is_edit', 'is_view'));
    }

    public function safety_hazard_edit($id)
    {
        $alert = Alert::findOrFail($id);
        $page_heading = "Edit Safety & Hazard";
        $is_edit = true;
        $is_view = false;

        return view('admin.pages.masters.safety.form', compact('page_heading', 'alert', 'is_edit', 'is_view'));
    }

    public function safety_hazard_update(Request $request, $id)
    {
        $alert = Alert::findOrFail($id);

        $validated = $request->validate([
            'key' => 'required|string|max:255',
            'value' => 'nullable|string',
            'icon' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'status' => 'required|boolean',
            'parent_id' => ['nullable','integer','exists:alerts,id', Rule::notIn([$id])],
        ]);

        if ($request->hasFile('icon')) {
            $file = $request->file('icon');
            $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();

            $path = Storage::disk(config('global.upload_bucket'))->putFileAs(
                config('global.master_icons_upload_dir'),
                $file,
                $fileName,
                'public'
            );

            $validated['icon'] = Storage::disk(config('global.upload_bucket'))->url($path);
        }

        $alert->update($validated);

        return redirect()->route('admin.masters.safety-hazard-index')->with('success', 'Safety & Hazard updated successfully.');
    }

    public function safety_hazard_destroy($id)
    {
        $alert = Alert::find($id);

        if (!$alert) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }

        $alert->delete();

        return response()->json(['success' => true, 'message' => 'Safety & Hazard deleted successfully.']);
    }

    public function broadcasting_index(Request $request)
    {
        $page_heading = 'Broadcasting';
        return view('admin.pages.masters.broadcasting.list', compact('page_heading'));
    }

    public function broadcasting_list(Request $request)
    {
        $query = Alert::with(['parent'])->where('type', 'broadcast');

        if ($request->has('search') && $request->search['value']) {
            $search = $request->search['value'];
            $query->where(function($q) use($search) {
                $q->where('key', 'ILIKE', "%{$search}%")
                ->orWhereHas('parent', fn($sub) => $sub->where('key', 'ILIKE', "%{$search}%"));
            });
        }

        $query->orderBy('id', 'desc');

        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->editColumn('key', fn($row) => e($row->key))
            ->addColumn('parent', fn($row) => $row->parent ? e($row->parent->key) : '-')
            ->addColumn('status', fn($row) => $row->status ? 'Active' : 'Inactive')
            ->addColumn('action', function($row) {
                return "
                    <ul class='list-inline hstack gap-2 mb-0'>
                        <li class='list-inline-item' title='View'>
                            <a href='".route('admin.masters.broadcasting-show', $row->id)."' class='text-primary d-inline-block'>
                                <i class='ri-eye-fill fs-16'></i>
                            </a>
                        </li>
                        <li class='list-inline-item edit' title='Edit'>
                            <a href='".route('admin.masters.broadcasting-edit', $row->id)."' class='text-primary d-inline-block edit-item-btn'>
                                <i class='ri-pencil-fill fs-16'></i>
                            </a>
                        </li>
                        <li class='list-inline-item' title='Remove'>
                            <a href='#' class='text-danger d-inline-block remove-item-btn' data-id='{$row->id}' data-bs-toggle='modal' data-bs-target='#deleteAlert'>
                                <i class='ri-delete-bin-5-fill fs-16'></i>
                            </a>
                        </li>
                    </ul>
                ";
            })
            ->rawColumns(['action'])
            ->toJson();
    }

    public function broadcasting_create()
    {
        $page_heading = "Create Broadcasting";
        $alert = new Alert();
        $is_edit = false;
        $is_view = false;

        return view('admin.pages.masters.broadcasting.form', compact('page_heading', 'alert', 'is_edit', 'is_view'));
    }

    public function broadcasting_store(Request $request)
    {
        $validated = $request->validate([
            'key' => 'required|string|max:255',
            'value' => 'nullable|string',
            'status' => 'required|boolean',
            'parent_id' => ['nullable', 'integer', 'exists:alerts,id'],
        ]);

        $validated['type'] = 'broadcast';
        Alert::create($validated);

        return redirect()->route('admin.masters.broadcasting-index')->with('success', 'Broadcasting created successfully.');
    }

    public function broadcasting_show($id)
    {
        $alert = Alert::findOrFail($id);
        $page_heading = "View Broadcasting";
        $is_edit = false;
        $is_view = true;

        return view('admin.pages.masters.broadcasting.form', compact('page_heading', 'alert', 'is_edit', 'is_view'));
    }

    public function broadcasting_edit($id)
    {
        $alert = Alert::findOrFail($id);
        $page_heading = "Edit Broadcasting";
        $is_edit = true;
        $is_view = false;

        return view('admin.pages.masters.broadcasting.form', compact('page_heading', 'alert', 'is_edit', 'is_view'));
    }

    public function broadcasting_update(Request $request, $id)
    {
        $alert = Alert::findOrFail($id);

        $validated = $request->validate([
            'key' => 'required|string|max:255',
            'value' => 'nullable|string',
            'status' => 'required|boolean',
            'parent_id' => ['nullable', 'integer', 'exists:alerts,id', Rule::notIn([$id])],
        ]);

        $alert->update($validated);

        return redirect()->route('admin.masters.broadcasting-index')->with('success', 'Broadcasting updated successfully.');
    }

    public function broadcasting_destroy($id)
    {
        $alert = Alert::find($id);
        if (!$alert) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }

        $alert->delete();
        return response()->json(['success' => true, 'message' => 'Broadcasting deleted successfully.']);
    }

    public function sos_index()
    {
        $page_heading = 'SOS';
        return view('admin.pages.masters.sos.list', compact('page_heading'));
    }

    public function sos_list(Request $request)
    {
        $query = Alert::with('parent')->where('type', 'sos');

        if ($search = $request->input('search.value')) {
            $query->where(function ($q) use ($search) {
                $q->where('key', 'like', "%{$search}%")
                    ->orWhereHas('parent', fn($sub) => $sub->where('key', 'like', "%{$search}%"));
            });
        }

        $query->orderBy('id', 'desc');

        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->addColumn('parent', fn($row) => $row->parent?->key ?? '-')
            ->addColumn('status', fn($row) => $row->status ? 'Active' : 'Inactive')
            ->addColumn('action', function($row) {
                return "
                    <ul class='list-inline hstack gap-2 mb-0'>
                        <li class='list-inline-item' title='View'>
                            <a href='".route('admin.masters.sos-show', $row->id)."' class='text-primary d-inline-block'>
                                <i class='ri-eye-fill fs-16'></i>
                            </a>
                        </li>
                        <li class='list-inline-item edit' title='Edit'>
                            <a href='".route('admin.masters.sos-edit', $row->id)."' class='text-primary d-inline-block edit-item-btn'>
                                <i class='ri-pencil-fill fs-16'></i>
                            </a>
                        </li>
                        <li class='list-inline-item' title='Remove'>
                            <a href='#' class='text-danger d-inline-block remove-item-btn' data-id='{$row->id}' data-bs-toggle='modal' data-bs-target='#deleteAlert'>
                                <i class='ri-delete-bin-5-fill fs-16'></i>
                            </a>
                        </li>
                    </ul>
                ";
            })
            ->rawColumns(['action'])
            ->toJson();
    }

    public function sos_create()
    {
        $page_heading = 'Create SOS';
        $alert = new Alert();
        $is_edit = false;
        $is_view = false;
        return view('admin.pages.masters.sos.form', compact('page_heading', 'alert', 'is_edit', 'is_view'));
    }

    public function sos_store(Request $request)
    {
        $validated = $request->validate([
            'key' => 'required|string|max:255',
            'value' => 'nullable|string',
            'status' => 'required|boolean',
            'parent_id' => ['nullable', 'integer', 'exists:alerts,id'],
        ]);

        $validated['type'] = 'sos';
        Alert::create($validated);
        return redirect()->route('admin.masters.sos-index')->with('success', 'SOS created successfully.');
    }

    public function sos_show($id)
    {
        $alert = Alert::findOrFail($id);
        $page_heading = 'View SOS';
        $is_edit = false;
        $is_view = true;
        return view('admin.pages.masters.sos.form', compact('page_heading', 'alert', 'is_edit', 'is_view'));
    }

    public function sos_edit($id)
    {
        $alert = Alert::findOrFail($id);
        $page_heading = 'Edit SOS';
        $is_edit = true;
        $is_view = false;
        return view('admin.pages.masters.sos.form', compact('page_heading', 'alert', 'is_edit', 'is_view'));
    }

    public function sos_update(Request $request, $id)
    {
        $alert = Alert::findOrFail($id);
        $validated = $request->validate([
            'key' => 'required|string|max:255',
            'value' => 'nullable|string',
            'status' => 'required|boolean',
            'parent_id' => ['nullable', 'integer', 'exists:alerts,id', Rule::notIn([$id])],
        ]);
        $alert->update($validated);
        return redirect()->route('admin.masters.sos-index')->with('success', 'SOS updated successfully.');
    }

    public function sos_destroy($id)
    {
        $alert = Alert::find($id);
        if (!$alert) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }
        $alert->delete();
        return response()->json(['success' => true, 'message' => 'SOS deleted successfully.']);
    }

    public function obstacle_index()
    {
        $page_heading = 'Obstacle';
        return view('admin.pages.masters.obstacle.list', compact('page_heading'));
    }

    public function obstacle_list(Request $request)
    {
        $query = Alert::with('parent')->where('type', 'obstacle');

        if ($search = $request->input('search.value')) {
            $query->where(function ($q) use ($search) {
                $q->where('key', 'like', "%{$search}%")
                    ->orWhereHas('parent', fn($sub) => $sub->where('key', 'like', "%{$search}%"));
            });
        }

        $query->orderBy('id', 'desc');

        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->addColumn('parent', fn($row) => $row->parent?->key ?? '-')
            ->addColumn('status', fn($row) => $row->status ? 'Active' : 'Inactive')
            ->addColumn('action', function($row) {
                return "
                    <ul class='list-inline hstack gap-2 mb-0'>
                        <li class='list-inline-item' title='View'>
                            <a href='".route('admin.masters.obstacle-show', $row->id)."' class='text-primary d-inline-block'>
                                <i class='ri-eye-fill fs-16'></i>
                            </a>
                        </li>
                        <li class='list-inline-item edit' title='Edit'>
                            <a href='".route('admin.masters.obstacle-edit', $row->id)."' class='text-primary d-inline-block edit-item-btn'>
                                <i class='ri-pencil-fill fs-16'></i>
                            </a>
                        </li>
                        <li class='list-inline-item' title='Remove'>
                            <a href='#' class='text-danger d-inline-block remove-item-btn' data-id='{$row->id}' data-bs-toggle='modal' data-bs-target='#deleteAlert'>
                                <i class='ri-delete-bin-5-fill fs-16'></i>
                            </a>
                        </li>
                    </ul>
                ";
            })
            ->rawColumns(['action'])
            ->toJson();
    }

    public function obstacle_create()
    {
        $page_heading = 'Create Obstacle';
        $alert = new Alert();
        $is_edit = false;
        $is_view = false;
        $parents = Alert::where(['status' => 1, 'key' => 'Obstacle Alerts'])->get();
        return view('admin.pages.masters.obstacle.form', compact('page_heading', 'alert', 'is_edit', 'is_view', 'parents'));
    }

    public function obstacle_store(Request $request)
    {
        $validated = $request->validate([
            'key' => 'required|string|max:255',
            'value' => 'nullable|string',
            'status' => 'required|boolean',
            'parent_id' => ['nullable', 'integer', 'exists:alerts,id'],
        ]);

        $validated['type'] = 'obstacle';
        Alert::create($validated);
        return redirect()->route('admin.masters.obstacle-index')->with('success', 'Obstacle created successfully.');
    }

    public function obstacle_show($id)
    {
        $alert = Alert::findOrFail($id);
        $page_heading = 'View Obstacle';
        $is_edit = false;
        $is_view = true;
        $parents = Alert::where('status', 1)->where('id', '!=', $id)->get();
        return view('admin.pages.masters.obstacle.form', compact('page_heading', 'alert', 'is_edit', 'is_view', 'parents'));
    }

    public function obstacle_edit($id)
    {
        $alert = Alert::findOrFail($id);
        $page_heading = 'Edit Obstacle';
        $is_edit = true;
        $is_view = false;
        $parents = Alert::where(['status' => 1, 'key' => 'Obstacle Alerts'])->where('id', '!=', $id)->get();
        return view('admin.pages.masters.obstacle.form', compact('page_heading', 'alert', 'is_edit', 'is_view', 'parents'));
    }

    public function obstacle_update(Request $request, $id)
    {
        $alert = Alert::findOrFail($id);
        $validated = $request->validate([
            'key' => 'required|string|max:255',
            'value' => 'nullable|string',
            'status' => 'required|boolean',
            'parent_id' => ['nullable', 'integer', 'exists:alerts,id', Rule::notIn([$id])],
        ]);
        $alert->update($validated);
        return redirect()->route('admin.masters.obstacle-index')->with('success', 'Obstacle updated successfully.');
    }

    public function obstacle_destroy($id)
    {
        $alert = Alert::find($id);
        if (!$alert) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }
        $alert->delete();
        return response()->json(['success' => true, 'message' => 'Obstacle deleted successfully.']);
    }

    public function weather_index()
    {
        $page_heading = 'Weather';
        return view('admin.pages.masters.weather.list', compact('page_heading'));
    }

    public function weather_list(Request $request)
    {
        $query = Alert::with('parent')->where('type', 'weather');

        if ($search = $request->input('search.value')) {
            $query->where(function ($q) use ($search) {
                $q->where('key', 'like', "%{$search}%")
                    ->orWhereHas('parent', fn($sub) => $sub->where('key', 'like', "%{$search}%"));
            });
        }

        $query->orderBy('id', 'desc');

        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->addColumn('parent', fn($row) => $row->parent?->key ?? '-')
            ->addColumn('status', fn($row) => $row->status ? 'Active' : 'Inactive')
            ->addColumn('action', function($row) {
                return "
                    <ul class='list-inline hstack gap-2 mb-0'>
                        <li class='list-inline-item' title='View'>
                            <a href='".route('admin.masters.weather-show', $row->id)."' class='text-primary d-inline-block'>
                                <i class='ri-eye-fill fs-16'></i>
                            </a>
                        </li>
                        <li class='list-inline-item edit' title='Edit'>
                            <a href='".route('admin.masters.weather-edit', $row->id)."' class='text-primary d-inline-block edit-item-btn'>
                                <i class='ri-pencil-fill fs-16'></i>
                            </a>
                        </li>
                        <li class='list-inline-item' title='Remove'>
                            <a href='#' class='text-danger d-inline-block remove-item-btn' data-id='{$row->id}' data-bs-toggle='modal' data-bs-target='#deleteAlert'>
                                <i class='ri-delete-bin-5-fill fs-16'></i>
                            </a>
                        </li>
                    </ul>
                ";
            })
            ->rawColumns(['action'])
            ->toJson();
    }

    public function weather_create()
    {
        $page_heading = 'Create Weather';
        $alert = new Alert();
        $is_edit = false;
        $is_view = false;
        $parents = Alert::where(['status' => 1, 'key' => 'Bad Driver Alert'])->get();
        return view('admin.pages.masters.weather.form', compact('page_heading', 'alert', 'is_edit', 'is_view', 'parents'));
    }

    public function weather_store(Request $request)
    {
        $validated = $request->validate([
            'key' => 'required|string|max:255',
            'value' => 'nullable|string',
            'status' => 'required|boolean',
            'parent_id' => ['nullable', 'integer', 'exists:alerts,id'],
        ]);

        $validated['type'] = 'weather';
        Alert::create($validated);
        return redirect()->route('admin.masters.weather-index')->with('success', 'Weather created successfully.');
    }

    public function weather_show($id)
    {
        $alert = Alert::findOrFail($id);
        $page_heading = 'View Weather';
        $is_edit = false;
        $is_view = true;
        $parents = Alert::where('status', 1)->where('id', '!=', $id)->get();
        return view('admin.pages.masters.weather.form', compact('page_heading', 'alert', 'is_edit', 'is_view', 'parents'));
    }

    public function weather_edit($id)
    {
        $alert = Alert::findOrFail($id);
        $page_heading = 'Edit Weather';
        $is_edit = true;
        $is_view = false;
        $parents = Alert::where(['status' => 1, 'key' => 'Bad Driver Alert'])->where('id', '!=', $id)->get();
        return view('admin.pages.masters.weather.form', compact('page_heading', 'alert', 'is_edit', 'is_view', 'parents'));
    }

    public function weather_update(Request $request, $id)
    {
        $alert = Alert::findOrFail($id);
        $validated = $request->validate([
            'key' => 'required|string|max:255',
            'value' => 'nullable|string',
            'status' => 'required|boolean',
            'parent_id' => ['nullable', 'integer', 'exists:alerts,id', Rule::notIn([$id])],
        ]);
        $alert->update($validated);
        return redirect()->route('admin.masters.weather-index')->with('success', 'Weather updated successfully.');
    }

    public function weather_destroy($id)
    {
        $alert = Alert::find($id);
        if (!$alert) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }
        $alert->delete();
        return response()->json(['success' => true, 'message' => 'Weather deleted successfully.']);
    }

    public function sale_index()
    {
        $page_heading = 'Sale Attributes';
        return view('admin.pages.masters.sale.list', compact('page_heading'));
    }

    public function sale_list(Request $request)
    {
        $query = Alert::where('type', 'sale');

        if ($search = $request->input('search.value')) {
            $query->where(function ($q) use ($search) {
                $q->where('key', 'like', "%{$search}%")
                    ->orWhereHas('parent', fn($sub) => $sub->where('key', 'like', "%{$search}%"));
            });
        }

        $query->orderBy('id', 'desc');

        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->addColumn('status', fn($row) => $row->status ? 'Active' : 'Inactive')
            ->addColumn('action', function($row) {
                return "
                    <ul class='list-inline hstack gap-2 mb-0'>
                        <li class='list-inline-item' title='View'>
                            <a href='".route('admin.masters.sale-show', $row->id)."' class='text-primary d-inline-block'>
                                <i class='ri-eye-fill fs-16'></i>
                            </a>
                        </li>
                        <li class='list-inline-item edit' title='Edit'>
                            <a href='".route('admin.masters.sale-edit', $row->id)."' class='text-primary d-inline-block edit-item-btn'>
                                <i class='ri-pencil-fill fs-16'></i>
                            </a>
                        </li>
                        <li class='list-inline-item' title='Remove'>
                            <a href='#' class='text-danger d-inline-block remove-item-btn' data-id='{$row->id}' data-bs-toggle='modal' data-bs-target='#deleteAlert'>
                                <i class='ri-delete-bin-5-fill fs-16'></i>
                            </a>
                        </li>
                    </ul>
                ";
            })
            ->rawColumns(['action'])
            ->toJson();
    }

    public function sale_create()
    {
        $page_heading = 'Create Sale Attributes';
        $alert = new Alert();
        $is_edit = false;
        $is_view = false;
        $parents = Alert::where('status', 1)->get();
        return view('admin.pages.masters.sale.form', compact('page_heading', 'alert', 'is_edit', 'is_view', 'parents'));
    }

    public function sale_store(Request $request)
    {
        $validated = $request->validate([
            'key' => 'required|string|max:255',
            'status' => 'required|boolean',
        ]);

        $validated['type'] = 'sale';
        Alert::create($validated);

        return redirect()->route('admin.masters.sale-index')->with('success', 'Sale attributes created successfully.');
    }

    public function sale_show($id)
    {
        $alert = Alert::findOrFail($id);
        $page_heading = 'View Sale Attribute';
        $is_edit = false;
        $is_view = true;
        $parents = Alert::where('status', 1)->where('id', '!=', $id)->get();
        return view('admin.pages.masters.sale.form', compact('page_heading', 'alert', 'is_edit', 'is_view', 'parents'));
    }

    public function sale_edit($id)
    {
        $alert = Alert::findOrFail($id);
        $page_heading = 'Edit Sale Attribute';
        $is_edit = true;
        $is_view = false;
        $parents = Alert::where('status', 1)->where('id', '!=', $id)->get();
        return view('admin.pages.masters.sale.form', compact('page_heading', 'alert', 'is_edit', 'is_view', 'parents'));
    }

    public function sale_update(Request $request, $id)
    {
        $alert = Alert::findOrFail($id);
        $validated = $request->validate([
            'key' => 'required|string|max:255',
            'status' => 'required|boolean',
        ]);
        $alert->update($validated);
        return redirect()->route('admin.masters.sale-index')->with('success', 'Sale attribute updated successfully.');
    }

    public function sale_destroy($id)
    {
        $alert = Alert::find($id);
        if (!$alert) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }
        $alert->delete();
        return response()->json(['success' => true, 'message' => 'Sale attribute deleted successfully.']);
    }

}
