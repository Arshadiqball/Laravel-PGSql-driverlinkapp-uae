@extends('admin.layout.layout')

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="card" id="vehicleDetails">
            <div class="card-header border-0">
                <div class="row align-items-center gy-3">
                    <div class="col-sm">
                        <h5 class="card-title mb-0">{{ $page_heading }}</h5>
                    </div>
                    <div class="col-sm-auto">
                        <a href="{{ route('admin.customers.vehicles', $vehicle->user_id) }}" class="btn btn-secondary">
                            <i class="ri-arrow-left-line align-bottom me-1"></i>Back to Vehicles
                        </a>
                    </div>
                </div>
            </div>

            <div class="card-body p-4">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <h5 class="text-primary mb-3">Vehicle Information</h5>
                        <table class="table table-bordered">
                            <tbody>
                                <tr><th>Make</th><td>{{ optional($vehicle->make)->name ?? '-' }}</td></tr>
                                <tr><th>Model</th><td>{{ optional($vehicle->model)->model ?? '-' }}</td></tr>
                                <tr><th>Year</th><td>{{ $vehicle->year ?? '-' }}</td></tr>
                                <tr><th>VIN</th><td>{{ $vehicle->vin ?? '-' }}</td></tr>
                                <tr><th>Plate Number</th><td>{{ $vehicle->plate_number ?? '-' }}</td></tr>
                                <tr><th>Status</th>
                                    <td>
                                        <span class="badge bg-{{ $vehicle->status ? 'success' : 'danger' }}">
                                            {{ $vehicle->status ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                </tr>
                                <tr><th>Created At</th><td>{{ $vehicle->created_at->format('d M Y, h:i A') }}</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="col-lg-6">
                        <h5 class="text-primary mb-3">Vehicle Picture</h5>
                        @php
                            $dummyImage = asset('assets/images/DriveLink-logo.png');
                            $image = $vehicle->picture ? asset($vehicle->picture) : $dummyImage;
                        @endphp
                        <img src="{{ $image }}" class="rounded" style="width:200px;height:auto;object-fit:cover;">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@stop
