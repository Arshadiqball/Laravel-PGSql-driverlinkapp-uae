<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Help;
use App\Models\UserVehicle;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use App\Helpers\EncryptionHelper;
use Illuminate\Support\Str;

class HelpController extends Controller
{
    public function index()
    {
        $page_heading = "Helps";

        return view('admin.pages.help.list', compact('page_heading'));
    }

    public function list(Request $request)
    {
        $help = Help::with('user');

        if ($request->has('search') && !empty($request->search['value'])) {
            $search = $request->search['value'];

            $help->where(function ($q) use ($search) {
                $q->where('title', 'ILIKE', "%{$search}%")
                ->orWhere('description', 'ILIKE', "%{$search}%")
                ->orWhereHas('user', function ($q2) use ($search) {
                    $q2->where('name', 'ILIKE', "%{$search}%");
                });
            });
        }

        $help->orderBy('id', 'desc');

        return datatables()
            ->of($help)
            ->addIndexColumn()
            ->addColumn('user_name', fn($row) => optional($row->user)->name ?? '-')
            ->addColumn('title', fn($row) => $row->title ?? '-')
            ->addColumn('description', fn($row) => Str::limit($row->description, 50, '...'))
            ->addColumn('status', function ($row) {
                return $row->status == 1
                    ? '<span class="badge bg-success">Active</span>'
                    : '<span class="badge bg-danger">Inactive</span>';
            })
            ->addColumn('action', function ($row) {
                $viewUrl = route('admin.help.show', $row->id);
                return "<a href='{$viewUrl}' class='btn btn-sm btn-light' title='View'><i class='ri-eye-fill fs-16'></i></a>";
            })
            ->rawColumns(['status', 'action'])
            ->filterColumn('DT_RowIndex', function () {})
            ->toJson();
    }


    public function show($id)
    {
        $help = Help::with([
            'user',
        ])->findOrFail($id);

        $page_heading = 'Help Details';

        return view('admin.pages.help.show', compact('page_heading', 'help'));
    }
}