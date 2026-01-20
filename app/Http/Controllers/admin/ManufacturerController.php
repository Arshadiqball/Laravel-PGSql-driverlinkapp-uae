<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Manufacturer;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class ManufacturerController extends Controller
{
    public function index(Request $request)
    {
        $page_heading = 'Manufacturers';
        return view('admin.pages.masters.manufacturer.list', compact('page_heading'));
    }

    public function list(Request $request)
    {
        $query = Manufacturer::query()->orderBy('id', 'desc');

        if ($request->has('search') && $request->search['value']) {
            $search = $request->search['value'];
            $query->where('name', 'ILIKE', "%{$search}%")
                ->orWhere('country', 'ILIKE', "%{$search}%");
        }

        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->addColumn('logo', function ($row) {
                $dummyImage = asset('assets/images/DriveLink-logo.png');
                $image = $row->logo ? asset($row->logo) : $dummyImage;
                return "<img src='{$image}' class='rounded' style='width:60px;height:60px;object-fit:cover;' />";
            })
            ->addColumn('action', function ($row) {
                return "
                    <ul class='list-inline hstack gap-2 mb-0'>
                        <li><a href='" . route('admin.masters.manufacturer.show', $row->id) . "' class='text-primary'><i class='ri-eye-fill fs-16'></i></a></li>
                        <li><a href='" . route('admin.masters.manufacturer.edit', $row->id) . "' class='text-primary'><i class='ri-pencil-fill fs-16'></i></a></li>
                        <li><a href='#' class='text-danger remove-item-btn' data-id='{$row->id}' data-bs-toggle='modal' data-bs-target='#deleteModal'><i class='ri-delete-bin-5-fill fs-16'></i></a></li>
                    </ul>
                ";
            })
            ->rawColumns(['logo', 'action'])
            ->toJson();
    }

    public function create()
    {
        $page_heading = "Create Manufacturer";
        $manufacturer = new Manufacturer();
        $is_edit = false;
        $is_view = false;

        return view('admin.pages.masters.manufacturer.form', compact('page_heading', 'manufacturer', 'is_edit', 'is_view'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'country' => 'nullable|string|max:255',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $path = Storage::disk(config('global.upload_bucket'))->putFileAs(
                config('global.master_icons_upload_dir'),
                $file,
                $fileName,
                'public'
            );
            $validated['logo'] = Storage::disk(config('global.upload_bucket'))->url($path);
        }

        Manufacturer::create($validated);

        return redirect()->route('admin.masters.manufacturer.index')->with('success', 'Manufacturer created successfully.');
    }

    public function show($id)
    {
        $manufacturer = Manufacturer::findOrFail($id);
        $page_heading = "View Manufacturer";
        $is_edit = false;
        $is_view = true;

        return view('admin.pages.masters.manufacturer.form', compact('page_heading', 'manufacturer', 'is_edit', 'is_view'));
    }

    public function edit($id)
    {
        $manufacturer = Manufacturer::findOrFail($id);
        $page_heading = "Edit Manufacturer";
        $is_edit = true;
        $is_view = false;

        return view('admin.pages.masters.manufacturer.form', compact('page_heading', 'manufacturer', 'is_edit', 'is_view'));
    }

    public function update(Request $request, $id)
    {
        $manufacturer = Manufacturer::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'country' => 'nullable|string|max:255',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $path = Storage::disk(config('global.upload_bucket'))->putFileAs(
                config('global.master_icons_upload_dir'),
                $file,
                $fileName,
                'public'
            );
            $validated['logo'] = Storage::disk(config('global.upload_bucket'))->url($path);
        }

        $manufacturer->update($validated);

        return redirect()->route('admin.masters.manufacturer.index')->with('success', 'Manufacturer updated successfully.');
    }

    public function destroy($id)
    {
        $manufacturer = Manufacturer::find($id);

        if (!$manufacturer) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }

        $manufacturer->delete();

        return response()->json(['success' => true, 'message' => 'Manufacturer deleted successfully.']);
    }
}
