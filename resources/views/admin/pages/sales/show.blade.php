@extends('admin.layout.layout')

@section('head')
@stop

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="card" id="saleDetails">
            <div class="card-header border-0">
                <div class="row align-items-center gy-3">
                    <div class="col-sm">
                        <h5 class="card-title mb-0">{{ $page_heading }}</h5>
                    </div>
                    <div class="col-sm-auto">
                        <div class="d-flex gap-1 flex-wrap">
                            <a href="{{ route('admin.sales.index', $sale->user_id) }}" class="btn btn-secondary">
                                <i class="ri-arrow-left-line align-bottom me-1"></i>Back to Sales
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
                                        <td>{{ $sale->user->name ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Email</th>
                                        <td>{{ $sale->user->email ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Phone</th>
                                        <td>{{ $sale->user->dial_code ? $sale->user->dial_code . ' ' . $sale->user->phone : ($sale->user->phone ?? '-') }}</td>
                                    </tr>
                                    <tr>
                                        <th>Profile Picture</th>
                                        <td>
                                            @if($sale->user->profile_picture)
                                                <img src="{{ asset($sale->user->profile_picture) }}" alt="Profile" class="rounded" style="width:80px;height:80px;object-fit:cover;">
                                            @else
                                                <img src="{{ asset('assets/images/default-user.png') }}" class="rounded" style="width:80px;height:80px;object-fit:cover;">
                                            @endif
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Sale Information --}}
                    <div class="col-lg-6">
                        <h5 class="text-primary mb-3">Sale Information</h5>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <tbody>
                                    <tr>
                                        <th width="30%">Title</th>
                                        <td>{{ $sale->title ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Description</th>
                                        <td>{{ $sale->description ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Price</th>
                                        <td>{{ number_format($sale->price, 2) }}</td>
                                    </tr>
                                    <tr>
                                        <th>Total KM</th>
                                        <td>{{ number_format($sale->total_km) }}</td>
                                    </tr>
                                    <tr>
                                        <th>Status</th>
                                        <td>
                                            <span class="badge bg-{{ $sale->status ? 'success' : 'danger' }}">
                                                {{ $sale->status ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Created At</th>
                                        <td>{{ $sale->created_at->format('d M Y, h:i A') }}</td>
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
                                        <td>{{ optional($sale->vehicle->make)->name ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Model</th>
                                        <td>{{ optional($sale->vehicle->model)->model ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Year</th>
                                        <td>{{ $sale->vehicle->year ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Plate Number</th>
                                        <td>{{ $sale->vehicle->plate_number ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>VIN</th>
                                        <td>{{ $sale->vehicle->vin ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Color</th>
                                        <td>
                                            @if($sale->vehicle->color)
                                                <span class="badge bg-light text-dark">
                                                    {{ $sale->vehicle->color->color_name }}
                                                    <span class="ms-2 rounded-circle d-inline-block" 
                                                        style="width:15px;height:15px;background-color:{{ $sale->vehicle->color->hex_code }};"></span>
                                                </span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Vehicle Picture</th>
                                        <td>
                                            @if($sale->vehicle->picture)
                                                <img src="{{ asset($sale->vehicle->picture) }}" alt="Vehicle" 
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

                    {{-- Sale Attributes --}}
                    @if($sale->attributes && $sale->attributes->count() > 0)
                    <div class="col-lg-12 mt-4">
                        <h5 class="text-primary mb-3">Additional Attributes</h5>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th width="40%">Attribute</th>
                                        <th>Value</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($sale->attributes as $attr)
                                        <tr>
                                            <td>{{ ucfirst($attr->key) }}</td>
                                            <td>{{ $attr->value }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
</div>
@stop
