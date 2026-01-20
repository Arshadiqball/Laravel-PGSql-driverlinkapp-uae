<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ColorHexCode;

class ColorHexCodeController extends Controller
{
    public function index()
    {
        $page_heading = 'Color Hex Codes';
        return view('admin.pages.masters.color.list', compact('page_heading'));
    }

    public function list(Request $request)
    {
        $query = ColorHexCode::query()->orderBy('id', 'desc');

        if ($request->has('search') && $request->search['value']) {
            $search = $request->search['value'];
            $query->where('color_name', 'ILIKE', "%{$search}%")
                ->orWhere('hex_code', 'ILIKE', "%{$search}%");
        }

        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->addColumn('color_preview', function ($row) {
                return "<div style='width:30px;height:30px;border-radius:50%;background:{$row->hex_code};border:1px solid #ccc;'></div>";
            })
            ->addColumn('action', function ($row) {
                return "
                    <ul class='list-inline hstack gap-2 mb-0'>
                        <li><a href='" . route('admin.masters.color.show', $row->id) . "' class='text-primary'><i class='ri-eye-fill fs-16'></i></a></li>
                        <li><a href='" . route('admin.masters.color.edit', $row->id) . "' class='text-primary'><i class='ri-pencil-fill fs-16'></i></a></li>
                        <li><a href='#' class='text-danger remove-item-btn' data-id='{$row->id}' data-bs-toggle='modal' data-bs-target='#deleteModal'><i class='ri-delete-bin-5-fill fs-16'></i></a></li>
                    </ul>
                ";
            })
            ->rawColumns(['color_preview', 'action'])
            ->toJson();
    }

    public function create()
    {
        $page_heading = "Create Color";
        $color = new ColorHexCode();
        $is_edit = false;
        $is_view = false;

        return view('admin.pages.masters.color.form', compact('page_heading', 'color', 'is_edit', 'is_view'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'color_name' => 'required|string|max:255',
            'hex_code' => 'required|string|max:7|regex:/^#[0-9A-Fa-f]{6}$/',
        ]);

        ColorHexCode::create($validated);

        return redirect()->route('admin.masters.color.index')->with('success', 'Color created successfully.');
    }

    public function show($id)
    {
        $color = ColorHexCode::findOrFail($id);
        $page_heading = "View Color";
        $is_edit = false;
        $is_view = true;

        return view('admin.pages.masters.color.form', compact('page_heading', 'color', 'is_edit', 'is_view'));
    }

    public function edit($id)
    {
        $color = ColorHexCode::findOrFail($id);
        $page_heading = "Edit Color";
        $is_edit = true;
        $is_view = false;

        return view('admin.pages.masters.color.form', compact('page_heading', 'color', 'is_edit', 'is_view'));
    }

    public function update(Request $request, $id)
    {
        $color = ColorHexCode::findOrFail($id);

        $validated = $request->validate([
            'color_name' => 'required|string|max:255',
            'hex_code' => 'required|string|max:7|regex:/^#[0-9A-Fa-f]{6}$/',
        ]);

        $color->update($validated);

        return redirect()->route('admin.masters.color.index')->with('success', 'Color updated successfully.');
    }

    public function destroy($id)
    {
        $color = ColorHexCode::find($id);

        if (!$color) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }

        $color->delete();

        return response()->json(['success' => true, 'message' => 'Color deleted successfully.']);
    }
}
