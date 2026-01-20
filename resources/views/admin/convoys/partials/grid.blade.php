{{-- resources/views/admin/convoys/partials/grid.blade.php --}}
<div class="row g-4">
    @forelse($convoys as $convoy)
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm border-0 rounded-3 overflow-hidden">
                @if($convoy->image)
                    <img src="{{ $convoy->image }}" class="card-img-top" style="height: 180px; object-fit: cover;">
                @else
                    <div class="bg-light d-flex align-items-center justify-content-center" style="height: 180px;">
                        <i class="ri-car-line fs-1 text-muted"></i>
                    </div>
                @endif

                <div class="card-body p-3">
                    <div class="d-flex align-items-center mb-2">
                        <img src="{{ $convoy->user->profile_picture ? asset('storage/'.$convoy->user->profile_picture) : asset('assets/images/user-placeholder.png') }}"
                             class="rounded-circle me-2" width="36" height="36">
                        <div class="flex-grow-1">
                            <h6 class="mb-0 fs-14 fw-bold">{{ $convoy->user->name }}</h6>
                            @if($convoy->user->vehicles->first())
                                <small class="text-muted d-block">
                                    {{ $convoy->user->vehicles->first()->make->name }}
                                    {{ $convoy->user->vehicles->first()->model->model }}
                                    ({{ $convoy->user->vehicles->first()->year }})
                                </small>
                            @endif
                        </div>
                    </div>

                    <h5 class="card-title fs-15 mt-2">{{ Str::limit($convoy->title, 50) }}</h5>
                    <p class="text-muted small">{{ Str::limit($convoy->description, 80) }}</p>

                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <span class="badge bg-success fs-12">
                            Join ({{ $convoy->join_count }})
                        </span>
                        <span class="text-muted small">
                            Max: {{ $convoy->max_members }}
                        </span>
                    </div>

                    <div class="mt-3 text-end">
                        <a href="{{ route('admin.convoys.show', $convoy) }}" class="btn btn-primary btn-sm rounded-pill px-4">
                            View
                        </a>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12 text-center py-5">
            <p class="text-muted">No convoys found.</p>
        </div>
    @endforelse
</div>

<div class="mt-4">
    {{ $convoys->appends(request()->query())->links() }}
</div>
