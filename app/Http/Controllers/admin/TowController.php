<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Tow;
use App\Models\UserVehicle;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use App\Helpers\EncryptionHelper;

class TowController extends Controller
{
    public function index()
    {
        $page_heading = "Tow";

        return view('admin.pages.tow.list', compact('page_heading'));
    }

    public function list(Request $request)
    {
        $tow = Tow::with([
            'user',
            'vehicle.make',
            'vehicle.model'
        ]);

        if ($request->has('search') && !empty($request->search['value'])) {
            $search = $request->search['value'];

            $tow->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'ILIKE', "%{$search}%");
            });
        }

        $tow->orderBy('id', 'desc');

        return datatables()
            ->of($tow)
            ->addIndexColumn()
            ->addColumn('user_name', function ($row) {
                return optional($row->user)->name ?? '-';
            })
            ->addColumn('location', fn($row) => $row->location ?? '-')
            ->addColumn('plate_number', fn($row) => optional($row->vehicle)->plate_number ?? '-')
            ->addColumn('vin', fn($row) => optional($row->vehicle)->vin ?? '-')
            ->addColumn('action', function($row) {
                $viewUrl = route('admin.tow.show', $row->id);
                return "<a href='{$viewUrl}' class='btn btn-sm btn-light' title='View'><i class='ri-eye-fill fs-16'></i></a>";
            })
            ->rawColumns(['action'])
            ->filterColumn('DT_RowIndex', function () {})
            ->toJson();
    }

    public function show($id)
    {
        $tow = Tow::with([
            'user',
            'vehicle.make',
            'vehicle.model',
            'vehicle.color',
        ])->findOrFail($id);

        $page_heading = 'Tow Details';

        return view('admin.pages.tow.show', compact('page_heading', 'tow'));
    }
}