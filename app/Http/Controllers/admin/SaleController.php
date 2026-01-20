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

class SaleController extends Controller
{
    public function index()
    {
        $page_heading = "Sales";

        return view('admin.pages.sales.list', compact('page_heading'));
    }

    public function list(Request $request)
    {
        $sales = Sales::with([
            'user',
            'vehicle.make',
            'vehicle.model'
        ]);

        if ($request->has('search') && !empty($request->search['value'])) {
            $search = $request->search['value'];

            $sales->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'ILIKE', "%{$search}%");
            });
        }

        $sales->orderBy('id', 'desc');

        return datatables()
            ->of($sales)
            ->addIndexColumn()
            ->addColumn('user_name', function ($row) {
                return optional($row->user)->name ?? '-';
            })
            ->addColumn('make', fn($row) => optional($row->vehicle?->make)->name ?? '-')
            ->addColumn('model', fn($row) => optional($row->vehicle?->model)->model ?? '-')
            ->addColumn('plate_number', fn($row) => optional($row->vehicle)->plate_number ?? '-')
            ->addColumn('year', fn($row) => optional($row->vehicle)->year ?? '-')
            ->addColumn('vin', fn($row) => optional($row->vehicle)->vin ?? '-')
            ->addColumn('price', fn($row) => number_format($row->price, 2))
            ->addColumn('total_km', fn($row) => number_format($row->total_km))
            ->addColumn('status', fn($row) => $row->status ? 'Active' : 'Inactive')
            ->addColumn('action', function($row) {
                $viewUrl = route('admin.sales.show', $row->id);
                return "<a href='{$viewUrl}' class='btn btn-sm btn-light' title='View'><i class='ri-eye-fill fs-16'></i></a>";
            })
            ->rawColumns(['action'])
            ->filterColumn('DT_RowIndex', function () {})
            ->toJson();
    }

    public function show($id)
    {
        $sale = Sales::with([
            'user',
            'vehicle.make',
            'vehicle.model',
            'vehicle.color',
            'attributes'
        ])->findOrFail($id);

        $page_heading = 'Sale Details';

        return view('admin.pages.sales.show', compact('page_heading', 'sale'));
    }
}