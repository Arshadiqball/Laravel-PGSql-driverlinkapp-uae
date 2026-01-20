<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Sales;
use App\Models\UserVehicle;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use App\Helpers\EncryptionHelper;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $page_heading = 'Customers';
        return view('admin.pages.customers.list', compact('page_heading'));
    }

    public function list(Request $request)
    {
        $query = User::where('role_id', 11)
            ->orderBy('id', 'desc');

        if ($request->has('search') && $request->search['value']) {
            $search = $request->search['value'];

            // Encrypt email and phone for exact match searches
            $encryptedEmail = EncryptionHelper::encrypt(strtolower($search));
            $encryptedPhone = EncryptionHelper::encrypt($search);

            $query->where(function ($q) use ($search, $encryptedEmail, $encryptedPhone) {
                $q->where('name', 'ILIKE', "%{$search}%")
                ->orWhere('email', $encryptedEmail)
                ->orWhere('phone', $encryptedPhone)
                ->orWhere('dial_code', 'ILIKE', "%{$search}%");
            });
        }

        return datatables()
            ->of($query)
            ->addIndexColumn()
            ->addColumn('profile_picture', function ($row) {
                $dummyImage = asset('assets/images/DriveLink-logo.png');
                $image = $row->profile_picture ? asset($row->profile_picture) : $dummyImage;
                return "<img src='{$image}' onerror='this.onerror=null;this.src=\"{$dummyImage}\";' 
                        alt='Profile' class='rounded-circle' 
                        style='width: 60px; height: 60px; object-fit: cover;'>";
            })
            ->editColumn('name', fn($row) => e($row->name))
            ->editColumn('email', fn($row) => e($row->email))
            ->editColumn('phone', function ($row) {
                return e($row->dialCode . ' ' . $row->phone);
            })
            ->addColumn('status', fn($row) => $row->active ? 'Active' : 'Inactive')
            ->addColumn('action', function($row) {
                return "
                    <ul class='list-inline hstack gap-2 mb-0'>
                        <li class='list-inline-item' title='View'>
                            <a href='".route('admin.customers.show', $row->id)."' class='text-primary d-inline-block'>
                                <i class='ri-eye-fill fs-16'></i>
                            </a>
                        </li>
                        <li class='list-inline-item' title='Edit'>
                            <a href='".route('admin.customers.edit', $row->id)."' class='text-primary d-inline-block edit-item-btn'>
                                <i class='ri-pencil-fill fs-16'></i>
                            </a>
                        </li>
                        <li class='list-inline-item' title='Sales'>
                            <a href='".route('admin.customers.sales', $row->id)."' class='text-success d-inline-block sales-list-btn'>
                                <i class='ri-car-fill fs-16'></i>
                            </a>
                        </li>
                        <li class='list-inline-item' title='Vehicles'>
                            <a href='".route('admin.customers.vehicles', $row->id)."' class='text-warning d-inline-block vehicles-list-btn'>
                                <i class='ri-steering-2-fill fs-16'></i>
                            </a>
                        </li>
                        <li class='list-inline-item' title='Remove'>
                            <a href='#' class='text-danger d-inline-block remove-item-btn' data-id='{$row->id}' data-bs-toggle='modal' data-bs-target='#deleteCustomer'>
                                <i class='ri-delete-bin-5-fill fs-16'></i>
                            </a>
                        </li>
                    </ul>
                ";
            })
            ->rawColumns(['profile_picture', 'action'])
            ->filterColumn('DT_RowIndex', function () {})
            ->toJson();

    }


    public function show($id)
    {
        $customer = User::where('role_id', 11)->findOrFail($id);
        $page_heading = "View Customer";
        $is_edit = false;
        $is_view = true;

        return view('admin.pages.customers.form', compact('page_heading', 'customer', 'is_edit', 'is_view'));
    }

    public function edit($id)
    {
        $customer = User::where('role_id', 11)->findOrFail($id);
        $page_heading = "Edit Customer";
        $is_edit = true;
        $is_view = false;

        return view('admin.pages.customers.form', compact('page_heading', 'customer', 'is_edit', 'is_view'));
    }

    public function update(Request $request, $id)
    {
        $customer = User::where('role_id', 11)->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required','email',Rule::unique('users')->ignore($customer->id)],
            'dial_code' => 'nullable|string|max:10',
            'phone' => 'nullable|string|max:20',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($request->hasFile('profile_picture')) {
            $file = $request->file('profile_picture');
            $fileName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();

            $path = Storage::disk(config('global.upload_bucket'))->putFileAs(
                config('global.profile_image_upload_dir'),
                $file,
                $fileName,
                'public'
            );

            $validated['profile_picture'] = Storage::disk(config('global.upload_bucket'))->url($path);
            // return $validated;
        }

        $customer->update($validated);

        return redirect()->route('admin.customers.index')->with('success', 'Customer updated successfully.');
    }

    public function destroy($id)
    {
        $customer = User::where('role_id', 11)->find($id);

        if (!$customer) {
            return response()->json(['success' => false, 'message' => 'Record not found.'], 404);
        }

        $customer->delete();

        return response()->json(['success' => true, 'message' => 'Customer deleted successfully.']);
    }

    public function sales($userId)
    {
        $user = User::findOrFail($userId);
        $page_heading = "Sales of " . $user->name;

        return view('admin.pages.customers.sales', compact('page_heading', 'user'));
    }

    public function salesList($userId)
    {
        $sales = Sales::with([
            'vehicle.make',
            'vehicle.model'
        ])
        ->where('user_id', $userId)
        ->orderBy('id', 'desc');

        return datatables()
            ->of($sales)
            ->addIndexColumn()
            ->addColumn('make', fn($row) => optional($row->vehicle->make)->name ?? '-')
            ->addColumn('model', fn($row) => optional($row->vehicle->model)->model ?? '-')
            ->addColumn('plate_number', fn($row) => optional($row->vehicle)->plate_number ?? '-')
            ->addColumn('year', fn($row) => optional($row->vehicle)->year ?? '-')
            ->addColumn('vin', fn($row) => optional($row->vehicle)->vin ?? '-')
            ->addColumn('price', fn($row) => number_format($row->price, 2))
            ->addColumn('total_km', fn($row) => number_format($row->total_km))
            ->addColumn('status', fn($row) => $row->status ? 'Active' : 'Inactive')
            ->addColumn('action', function($row) {
                $viewUrl = route('admin.customers.sales.show', $row->id);
                return "<a href='{$viewUrl}' class='btn btn-sm btn-light' title='View'><i class='ri-eye-fill fs-16'></i></a>";
            })
            ->rawColumns(['action'])
            ->filterColumn('DT_RowIndex', function () {})
            ->toJson();
    }

    public function saleShow($id)
    {
        $sale = Sales::with([
            'vehicle.make',
            'vehicle.model',
            'vehicle.color',
            'attributes'
        ])->findOrFail($id);

        $page_heading = 'Sale Details';

        return view('admin.pages.customers.saleDetails', compact('page_heading', 'sale'));
    }

    public function vehicles($userId)
    {
        $user = User::findOrFail($userId);
        $page_heading = "Vehicles of " . $user->name;

        return view('admin.pages.customers.vehicles', compact('page_heading', 'user'));
    }

    public function vehiclesList($userId)
    {
        $vehicles = UserVehicle::with(['make', 'model', 'color'])
            ->where('user_id', $userId)
            ->orderBy('id', 'desc');

        return datatables()
            ->of($vehicles)
            ->addIndexColumn()
            ->addColumn('make', fn($row) => optional($row->make)->name ?? '-')
            ->addColumn('model', fn($row) => optional($row->model)->model ?? '-')
            ->addColumn('year', fn($row) => $row->year ?? '-')
            ->addColumn('vin', fn($row) => $row->vin ?? '-')
            ->addColumn('plate_number', fn($row) => $row->plate_number ?? '-')
            ->addColumn('color', function ($row) {
                if ($row->color) {
                    return "<span class='badge bg-light text-dark'>
                                {$row->color->color_name}
                                <span class='ms-2 rounded-circle d-inline-block' 
                                    style='width:15px;height:15px;background-color:{$row->color->hex_code};'></span>
                            </span>";
                }
                return '-';
            })
            ->addColumn('picture', function ($row) {
                $dummy = asset('assets/images/DriveLink-logo.png');
                $img = $row->picture ? asset($row->picture) : $dummy;
                return "<img src='{$img}' onerror='this.src=\"{$dummy}\";' class='rounded' style='width:60px;height:60px;object-fit:cover;'>";
            })
            ->addColumn('status', fn($row) => $row->status ? 'Active' : 'Inactive')
            ->addColumn('action', function ($row) {
                $viewUrl = route('admin.customers.vehicles.show', $row->id);
                return "<a href='{$viewUrl}' class='btn btn-sm btn-light' title='View'><i class='ri-eye-fill fs-16'></i></a>";
            })
            ->rawColumns(['picture', 'color', 'action'])
            ->filterColumn('DT_RowIndex', function () {})
            ->toJson();
    }

    public function vehicleShow($id)
    {
        $vehicle = UserVehicle::with(['make', 'model', 'color', 'user'])
            ->findOrFail($id);

        $page_heading = 'Vehicle Details';

        return view('admin.pages.vehicles.show', compact('page_heading', 'vehicle'));
    }


}
