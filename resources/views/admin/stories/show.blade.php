@extends('admin.layout.layout')

@section('content')
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="row">
    <div class="col-lg-9 mx-auto">
        <div class="card">
            <div class="card-header d-flex justify-content-between">
                <h5>Story Details</h5>
                <div>
                    <a href="{{ route('admin.stories.edit', $story) }}" class="btn btn-warning btn-sm">
                        <i class="ri-edit-line"></i> Edit
                    </a>
                    <a href="{{ route('admin.stories.index') }}" class="btn btn-secondary btn-sm">
                        <i class="ri-arrow-left-line"></i> Back
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if($story->image)
                    <img src="{{ $story->image }}" class="img-fluid rounded mb-4" style="max-height: 400px; width: 100%; object-fit: cover;">
                @endif

                <h3>{{ $story->title }}</h3>
                @if($story->description)
                    <p class="lead mt-3">{!! nl2br(e($story->description)) !!}</p>
                @endif

                <hr>

                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Author:</strong> {{ $story->user->name }}</p>
                        <p><strong>Posted:</strong> {{ $formattedTime }}</p>
                        <p><strong>Status:</strong>
                            <span class="badge bg-{{ $story->status === 'active' ? 'success' : 'danger' }}">
                                {{ ucfirst($story->status) }}
                            </span>
                        </p>
                    </div>
                    <div class="col-md-6 text-end">
                        <button class="btn {{ $story->likedByUser(auth()->id()) ? 'btn-danger' : 'btn-outline-danger' }} like-btn"
                                data-id="{{ $story->id }}">
                            <i class="ri-heart{{ $story->likedByUser(auth()->id()) ? '-fill' : '-line' }}"></i>
                            <span class="like-count">{{ $story->likes->count() }}</span> Likes
                        </button>
                    </div>
                </div>

                @if($likedUsers->count())
                    <div class="mt-4">
                        <h6>Liked by ({{ $likedUsers->count() }})</h6>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($likedUsers as $user)
                                <span class="badge bg-soft-primary text-primary">{{ $user['name'] }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@section('script')
@include('admin.stories.partials.like-script')
@endsection
