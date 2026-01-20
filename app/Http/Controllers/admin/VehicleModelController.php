<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\VehicleModel;
use App\Models\Manufacturer;

class VehicleModelController extends Controller
{
    public function index()
    {
        $page_heading = 'Vehicle Models';
        return view('admin.pages.masters.vehicle_model.list', compact('page_heading'));
    }

    public function list(Request $request)
    {
        $query = VehicleModel::with('manufacturer')->orderBy('id', 'desc');

        if ($request->has('search') && $request->search['value']) {
            $search = $request->search['value'];
            $query->where('model', 'ILIKE', "%{$search}%")
                ->orWhereHas('manufacturer', function ($q) use ($search) {
                    $q->where('name', 'ILIKE', "%{$search}%");
                });
        }

        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->addColumn('manufacturer', fn($row) => $row->manufacturer ? e($row->manufacturer->name) : '-')
            ->addColumn('action', function ($row) {
                return "
                    <ul class='list-inline hstack gap-2 mb-0'>
                        <li><a href='" . route('admin.masters.vehicle-model.show', $row->id) . "' class='text-primary'><i class='ri-eye-fill fs-16'></i></a></li>
                        <li><a href='" . route('admin.masters.vehicle-model.edit', $row->id) . "' class='text-primary'><i class='ri-pencil-fill fs-16'></i></a></li>
                        <li><a href='#' class='text-danger remove-item-btn' data-id='{$row->id}' data-bs-toggle='modal' data-bs-target='#deleteModal'><i class='ri-delete-bin-5-fill fs-16'></i></a></li>
                    </ul>
                ";
            })
            ->rawColumns(['action'])
            ->toJson();
    }

    public function create()
    {
        $page_heading = "Create Vehicle Model";
        $model = new VehicleModel();
        $manufacturers = Manufacturer::pluck('name', 'id');
        $is_edit = false;
        $is_view = false;

        return view('admin.pages.masters.vehicle_model.form', compact('page_heading', 'model', 'manufacturers', 'is_edit', 'is_view'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'manufacturer_id' => 'required|exists:manufacturers,id',
            'model' => 'required|string|max:255',
        ]);

        VehicleModel::create($validated);

        return redirect()->route('admin.masters.vehicle-model.index')->with('success', 'Vehicle model created successfully.');
    }

    public function show($id)
    {
        $model = VehicleModel::with('manufacturer')->findOrFail($id);
        $page_heading = "View Vehicle Model";
        $manufacturers = Manufacturer::pluck('name', 'id');
        $is_edit = false;
        $is_view = true;

        return view('admin.pages.masters.vehicle_model.form', compact('page_heading', 'model', 'manufacturers', 'is_edit', 'is_view'));
    }

    public function edit($id)
    {
        $model = VehicleModel::with('manufacturer')->findOrFail($id);
        $page_heading = "Edit Vehicle Model";
        $manufacturers = Manufacturer::pluck('name', 'id');
        $is_edit = true;
        $is_view = false;

        return view('admin.pages.masters.vehicle_model.form', compact('page_heading', 'model', 'manufacturers', 'is_edit', 'is_view'));
    }

    public function update(Request $request, $id)
    {
        $model = VehicleModel::findOrFail($id);

        $validated = $request->validate([
            'manufacturer_id' => 'required|exists:manufacturers,id',
            'model' => 'required|string|max:255',
        ]);

        $model->update($validated);

        return redirect()->route('admin.masters.vehicle-model.index')->with('success', 'Vehicle model updated successfully.');
    }

    public function destroy($id)
    {
        $model = VehicleModel::find($id);

        if (!$model) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }

        $model->delete();

        return response()->json(['success' => true, 'message' => 'Vehicle model deleted successfully.']);
    }
}
