@extends('admin.layout.layout')

@section('head')
@stop

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="card" id="helpDetails">
            <div class="card-header border-0">
                <div class="row align-items-center gy-3">
                    <div class="col-sm">
                        <h5 class="card-title mb-0">{{ $page_heading }}</h5>
                    </div>
                    <div class="col-sm-auto">
                        <div class="d-flex gap-1 flex-wrap">
                            <a href="{{ route('admin.help.index') }}" class="btn btn-secondary">
                                <i class="ri-arrow-left-line align-bottom me-1"></i>Back to Help List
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
                                        <td>{{ $help->user->name ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Email</th>
                                        <td>{{ $help->user->email ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Phone</th>
                                        <td>
                                            {{ $help->user->dial_code ? $help->user->dial_code . ' ' . $help->user->phone : ($help->user->phone ?? '-') }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Profile Picture</th>
                                        <td>
                                            @if($help->user && $help->user->profile_picture)
                                                <img src="{{ asset($help->user->profile_picture) }}" 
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

                    {{-- Help Information --}}
                    <div class="col-lg-6">
                        <h5 class="text-primary mb-3">Help Information</h5>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered">
                                <tbody>
                                    <tr>
                                        <th width="30%">Title</th>
                                        <td>{{ $help->title ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Description</th>
                                        <td>{{ $help->description ?? '-' }}</td>
                                    </tr>
                                    <tr>
                                        <th>Image</th>
                                        <td>
                                            @if($help->image)
                                                <img src="{{ asset($help->image) }}" alt="Help Image" 
                                                     class="rounded" style="width:120px;height:auto;object-fit:cover;">
                                            @else
                                                <img src="{{ asset('assets/images/placeholder-image.png') }}" 
                                                     class="rounded" style="width:120px;height:auto;object-fit:cover;">
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Status</th>
                                        <td>
                                            <span class="badge bg-{{ $help->status ? 'success' : 'danger' }}">
                                                {{ $help->status ? 'Active' : 'Inactive' }}
                                            </span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>Created At</th>
                                        <td>{{ $help->created_at->format('d M Y, h:i A') }}</td>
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