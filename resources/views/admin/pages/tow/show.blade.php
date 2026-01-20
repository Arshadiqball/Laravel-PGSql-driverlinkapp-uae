@extends('admin.layout.layout')

@section('head')
@stop

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="card" id="towDetails">
            <div class="card-header border-0">
                <div class="row align-items-center gy-3">
                    <div class="col-sm">
                        <h5 class="card-title mb-0">{{ $page_heading }}</h5>
                    </div>
                    <div class="col-sm-auto">
                        <div class="d-flex gap-1 flex-wrap">
                            <a href="{{ route('admin.tow.index') }}" class="btn btn-secondary">
                                <i class="ri-arrow-left-line align-bottom me-1"></i>Back to Tow List
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-body border border-dashed border-end-0 border-start-0 p-4">
                <div class="row g-4">

                    {{-- User Information --}}
                    <div class="col-lg-6">
                        <h5 class="text-primary mb-3">User Information</h5>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <tbody>
                                    <tr>
                                        <th width="30%">Name</th>
                                        <td>{{ $tow->user->name ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Email</th>
                                        <td>{{ $tow->user->email ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Phone</th>
                                        <td>
                                            {{ $tow->user->dial_code ? $tow->user->dial_code . ' ' . $tow->user->phone : ($tow->user->phone ?? '-') }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Profile Picture</th>
                                        <td>
                                            @if($tow->user && $tow->user->profile_picture)
                                                <img src="{{ asset($tow->user->profile_picture) }}" 
                                                     alt="Profile" class="rounded" 
                                                     style="width:80px;height:80px;object-fit:cover;">
                                            @else
                                                <img src="{{ asset('assets/images/default-user.png') }}" 
                                                     class="rounded" 
                                                     style="width:80px;height:80px;object-fit:cover;">
                                            @endif
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Tow Information --}}
                    <div class="col-lg-6">
                        <h5 class="text-primary mb-3">Tow Information</h5>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <tbody>
                                    <tr>
                                        <th width="30%">Description</th>
                                        <td>{{ $tow->description ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Location</th>
                                        <td>{{ $tow->location ?? '-' }}</td>
                                    </tr>
                                    {{-- <tr>
                                        <th>Latitude</th>
                                        <td>{{ $tow->lat ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Longitude</th>
                                        <td>{{ $tow->lng ?? '-' }}</td>
                                    </tr> --}}
                                    <tr>
                                        <th>Status</th>
                                        <td>
                                            <span class="badge bg-{{ $tow->status ? 'success' : 'danger' }}">
                                                {{ $tow->status ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Created At</th>
                                        <td>{{ $tow->created_at->format('d M Y, h:i A') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Vehicle Information --}}
                    <div class="col-lg-6">
                        <h5 class="text-primary mb-3">Vehicle Information</h5>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <tbody>
                                    <tr>
                                        <th width="30%">Make</th>
                                        <td>{{ optional($tow->vehicle->make)->name ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Model</th>
                                        <td>{{ optional($tow->vehicle->model)->model ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Year</th>
                                        <td>{{ $tow->vehicle->year ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Plate Number</th>
                                        <td>{{ $tow->vehicle->plate_number ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>VIN</th>
                                        <td>{{ $tow->vehicle->vin ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Color</th>
                                        <td>
                                            @if($tow->vehicle->color)
                                                <span class="badge bg-light text-dark">
                                                    {{ $tow->vehicle->color->color_name }}
                                                    <span class="ms-2 rounded-circle d-inline-block" 
                                                        style="width:15px;height:15px;background-color:{{ $tow->vehicle->color->hex_code }};"></span>
                                                </span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Vehicle Picture</th>
                                        <td>
                                            @if($tow->vehicle->picture)
                                                <img src="{{ asset($tow->vehicle->picture) }}" alt="Vehicle" 
                                                     class="rounded" style="width:120px;height:auto;object-fit:cover;">
                                            @else
                                                <img src="{{ asset('assets/images/DriveLink-logo.png') }}" 
                                                     class="rounded" style="width:120px;height:auto;object-fit:cover;">
                                            @endif
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>
@stop
