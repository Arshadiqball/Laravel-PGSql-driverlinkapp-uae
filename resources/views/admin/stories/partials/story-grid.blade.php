<div class="row g-4">
    @forelse($stories as $story)
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm">
                @if($story->image)
                    <img src="{{ $story->image }}" class="card-img-top" alt="Story" style="height: 200px; object-fit: cover;">
                @else
                    <div class="bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                        <i class="ri-image-2-line fs-1 text-muted"></i>
                    </div>
                @endif

                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-center mb-2">
                        <img src="{{ $story->user->profile_picture ? asset('storage/'.$story->user->profile_picture) : asset('assets/images/user-placeholder.png') }}"
                             class="rounded-circle me-2" width="32" height="32" alt="User">
                        <div>
                            <h6 class="mb-0">{{ $story->user->name }}</h6>
                            <small class="text-muted">{{ $story->created_time }}</small>
                        </div>
                    </div>

                    <h5 class="card-title mt-2">{{ Str::limit($story->title, 50) }}</h5>
                    <p class="card-text text-muted flex-grow-1">{{ Str::limit($story->caption, 80) }}</p>

                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <a href="{{ route('admin.stories.show', $story) }}" class="btn btn-sm btn-outline-primary">
                            <i class="ri-eye-line"></i> View
                        </a>
                        <div>
                            <button class="btn btn-sm like-btn {{ $story->is_liked === '1' ? 'btn-danger' : 'btn-outline-danger' }}"
                                    data-story-id="{{ $story->id }}"
                                    data-is-liked="{{ $story->is_liked }}">
                                <i class="ri-heart{{ $story->is_liked === '1' ? '-fill' : '-line' }}"></i>
                                <span class="like-count">{{ $story->total_likes }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12 text-center py-5">
            <lord-icon src="https://cdn.lordicon.com/mrjuyzqe.json" trigger="loop" colors="primary:#405189" style="width:100px;height:100px"></lord-icon>
            <p class="mt-3 text-muted">No stories found.</p>
        </div>
    @endforelse
</div>

<div class="mt-4">
    {{ $stories->appends(request()->query())->links() }}
</div>
