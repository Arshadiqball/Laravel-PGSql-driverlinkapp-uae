{{-- resources/views/admin/stories/partials/grid.blade.php --}}
<div class="row g-4">
    @forelse($stories as $story)
        <div class="col-md-6 col-lg-4">
            <div class="card h-100 shadow-sm position-relative">
                @if($story->image)
                    <img src="{{ $story->image }}" class="card-img-top" alt="Story" style="height: 180px; object-fit: cover;">
                @else
                    <div class="bg-light d-flex align-items-center justify-content-center" style="height: 180px;">
                        <i class="ri-image-2-line fs-1 text-muted"></i>
                    </div>
                @endif

                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-center mb-2">
                        <img src="{{ $story->user->profile_picture ? asset('storage/'.$story->user->profile_picture) : asset('assets/images/user-placeholder.png') }}"
                             class="rounded-circle me-2" width="28" height="28" alt="User">
                        <div class="flex-grow-1">
                            <h6 class="mb-0 fs-13">{{ $story->user->name }}</h6>
                            <small class="text-muted">{{ $story->created_time }}</small>
                        </div>
                    </div>

                    <h5 class="card-title mt-2 fs-15">{{ Str::limit($story->title, 50) }}</h5>

                    <div class="mt-auto">
                        <div class="d-flex justify-content-between align-items-center">
                            <button class="btn btn-sm like-btn {{ $story->likedByUser(auth()->id()) ? 'btn-danger' : 'btn-outline-danger' }}"
                                    data-id="{{ $story->id }}">
                                <i class="ri-heart{{ $story->likedByUser(auth()->id()) ? '-fill' : '-line' }}"></i>
                                <span class="like-count">{{ $story->total_likes }}</span>
                            </button>

                            <div class="dropdown">
                                <button class="btn btn-sm btn-ghost-secondary dropdown-toggle"
                                        type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="ri-more-2-fill"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="{{ route('admin.stories.show', $story) }}"><i class="ri-eye-line me-2"></i> View</a></li>
                                    <li><a class="dropdown-item" href="{{ route('admin.stories.edit', $story) }}"><i class="ri-edit-line me-2"></i> Edit</a></li>
                                    <li>
                                        <form action="{{ route('admin.stories.destroy', $story) }}" method="POST" class="d-inline delete-form">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="dropdown-item text-danger"
                                                    onclick="event.preventDefault(); if(confirm('Delete?')) this.closest('form').submit();">
                                                <i class="ri-delete-bin-line me-2"></i> Delete
                                            </button>
                                        </form>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <button class="dropdown-item toggle-status-btn"
                                                data-id="{{ $story->id }}"
                                                data-status="{{ $story->status }}">
                                            <i class="ri-shield-{{ $story->status === 'active' ? 'check' : 'flash' }}-line me-2"></i>
                                            {{ $story->status === 'active' ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="position-absolute top-0 end-0 p-2">
                    <span class="badge bg-{{ $story->status == '1' ? 'success' : 'danger' }} fs-10">
                        {{ $story->status == '1' ? 'Active' : '<Inactive></Inactive>'}}
                    </span>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12 text-center py-5">
            <p class="text-muted">No stories found.</p>
        </div>
    @endforelse
</div>

<div class="mt-4">
    {{ $stories->appends(request()->query())->links() }}
</div>

{{-- Scripts INSIDE partial so they reload with AJAX --}}
<script>
$(document).on('click', '.like-btn', function() {
    const btn = $(this);
    const id = btn.data('id');
    const liked = btn.hasClass('btn-danger');
    const url = liked ? `/admin/stories/${id}/unlike` : `/admin/stories/${id}/like`;

    $.post(url, {_token: '{{ csrf_token() }}'}, function(res) {
        if (res.status == 1) {
            btn.toggleClass('btn-danger btn-outline-danger', !liked)
               .find('i').toggleClass('ri-heart-fill ri-heart-line', !liked);
            btn.find('.like-count').text(res.total_likes);
            toastr[liked ? 'info' : 'success'](liked ? 'Unliked' : 'Liked');
        }
    });
});

$(document).on('click', '.toggle-status-btn', function() {
    const btn = $(this);
    const id = btn.data('id');
    const current = btn.data('status');

    $.post(`/admin/stories/${id}/toggle-status`, {_token: '{{ csrf_token() }}'}, function(res) {
        if (res.status == 1) {
            const newStatus = res.new_status;
            const badge = btn.closest('.card').find('.badge');
            badge.removeClass('bg-success bg-danger')
                 .addClass(newStatus === 'active' ? 'bg-success' : 'bg-danger')
                 .text(newStatus.charAt(0).toUpperCase() + newStatus.slice(1));

            btn.html(`
                <i class="ri-shield-${newStatus === 'active' ? 'check' : 'flash'}-line me-2"></i>
                ${newStatus === 'active' ? 'Deactivate' : 'Activate'}
            `).data('status', newStatus);

            toastr.success('Status updated');
        }
    });
});
</script>
