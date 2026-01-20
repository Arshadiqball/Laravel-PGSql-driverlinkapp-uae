{{-- resources/views/admin/convoys/show.blade.php --}}
@extends('admin.layout.layout')

@section('content')
<div class="row">
    <div class="col-lg-9 mx-auto">
        <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
            @if($convoy->image)
                <img src="{{ $convoy->image }}" class="img-fluid" style="max-height: 400px; width: 100%; object-fit: cover;">
            @endif

            <div class="card-body p-4" style="background: linear-gradient(135deg, #1e3a8a, #1e40af); color: white;">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h3 class="mb-1">{{ $convoy->title }}</h3>
                        <small>Created on {{ $convoy->created_time }}</small>
                    </div>
                    <h4 class="mb-0">{{ $convoy->current_members }} Members</h4>
                </div>

                <p class="lead">{!! nl2br(e($convoy->description)) !!}</p>

                <div class="row text-center mt-4">
                    <div class="col-6">
                        <h5>Max Members</h5>
                        <h3>{{ $convoy->max_members }}</h3>
                    </div>
                    <div class="col-6">
                        <h5>Joined</h5>
                        <h3 class="text-success">Join ({{ $convoy->current_members }})</h3>
                    </div>
                </div>
            </div>

            <div class="card-body bg-white">
                <h5 class="mb-3">Creator</h5>
                <div class="d-flex align-items-center mb-4 p-3 bg-light rounded">
                    <img src="{{ $convoy->user->profile_picture ?  $convoy->user->profile_picture: asset('assets/images/user-placeholder.png') }}"
                         class="rounded-circle me-3" width="60" height="60">
                    <div>
                        <h6 class="mb-0">{{ $convoy->user->name }}</h6>
                        <small class="text-muted">{{ $convoy->user->email }} | {{ $convoy->user->phone }}</small>
                        @if($convoy->user->vehicles->first())
                            <div class="mt-1">
                                <strong>{{ $convoy->user->vehicles->first()->make->name }}
                                    {{ $convoy->user->vehicles->first()->model->model }}</strong>
                                <span class="badge ms-2" style="background: {{ $convoy->user->vehicles->first()->color->hex_code }}; color: white;">
                                    {{ $convoy->user->vehicles->first()->color->color_name }}
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                @if($convoy->members->count())
                    <h5 class="mb-3">Members ({{ $convoy->current_members }})</h5>
                    <div class="row g-3">
                        @foreach($convoy->members as $member)
                            <div class="col-md-4">
                                <div class="text-center p-3 border rounded bg-light">
                                    <img src="{{ $member->user->profile_picture ?  $convoy->user->profile_picture : asset('assets/images/user-placeholder.png') }}"
                                         class="rounded-circle mb-2" width="60" height="60">
                                    <div class="fw-semibold">{{ $member->user->name }}</div>
                                    @if($member->user->vehicles->first())
                                        <small class="d-block text-muted">
                                            {{ $member->user->vehicles->first()->make->name }} {{ $member->user->vehicles->first()->model->model }}
                                        </small>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="mt-4 text-end">
                    <form action="{{ route('admin.convoys.destroy', $convoy) }}" method="POST" class="d-inline">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Delete this convoy?')">
                            Delete Convoy
                        </button>
                    </form>
                    <a href="{{ route('admin.convoys.index') }}" class="btn btn-secondary btn-sm">Back</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
