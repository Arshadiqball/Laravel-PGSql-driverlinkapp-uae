{{-- resources/views/admin/stories/partials/list.blade.php --}}
<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th>Image</th>
                <th>Title</th>
                <th>Author</th>
                <th>Likes</th>
                <th>Status</th>
                <th>Posted</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($stories as $story)
            <tr>
                <td>
                    @if($story->image)
                        <img src="{{ $story->image }}" width="50" class="rounded">
                    @else
                        <div class="bg-light rounded d-inline-block" style="width:50px;height:50px;"></div>
                    @endif
                </td>
                <td>{{ Str::limit($story->title, 40) }}</td>
                <td>{{ $story->user->name }}</td>
                <td>
                    <button class="btn btn-sm like-btn {{ $story->likedByUser(auth()->id()) ? 'btn-danger' : 'btn-outline-danger' }}"
                            data-id="{{ $story->id }}">
                        <i class="ri-heart{{ $story->likedByUser(auth()->id()) ? '-fill' : '-line' }}"></i>
                        <span class="like-count">{{ $story->total_likes }}</span>
                    </button>
                </td>
                <td>
                    <span class="badge bg-{{ $story->status == '1' ? 'success' : 'danger' }}">
                        {{ $story->status == '1' ? 'Active' : '<Inactive></Inactive>'}}
                    </span>
                </td>
                <td><small>{{ $story->created_time }}</small></td>
                <td>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-ghost-secondary dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="ri-more-2-fill"></i>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="{{ route('admin.stories.show', $story) }}"><i class="ri-eye-line"></i> View</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.stories.edit', $story) }}"><i class="ri-edit-line"></i> Edit</a></li>
                            <li>
                                <form action="{{ route('admin.stories.destroy', $story) }}" method="POST" class="d-inline delete-form">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="dropdown-item text-danger" onclick="event.preventDefault(); if(confirm('Delete?')) this.closest('form').submit();">
                                        <i class="ri-delete-bin-line"></i> Delete
                                    </button>
                                </form>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <button class="dropdown-item toggle-status-btn" data-id="{{ $story->id }}" data-status="{{ $story->status }}">
                                    <i class="ri-shield-{{ $story->status === 'active' ? 'check' : 'flash' }}-line"></i>
                                    {{ $story->status === 'active' ? 'Deactivate' : 'Activate' }}
                                </button>
                            </li>
                        </ul>
                    </div>
                </td>
            </tr>
            @empty
            <tr><td colspan="7" class="text-center py-4">No stories found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $stories->appends(request()->query())->links() }}</div>

{{-- Scripts INSIDE list partial --}}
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

    $.post(`/admin/stories/${id}/toggle-status`, {_token: '{{ csrf_token() }}'}, function(res) {
        if (res.status == 1) {
            const newStatus = res.new_status;
            const badge = btn.closest('tr').find('.badge');
            badge.removeClass('bg-success bg-danger')
                 .addClass(newStatus === 'active' ? 'bg-success' : 'bg-danger')
                 .text(newStatus.charAt(0).toUpperCase() + newStatus.slice(1));

            btn.html(`
                <i class="ri-shield-${newStatus === 'active' ? 'check' : 'flash'}-line"></i>
                ${newStatus === 'active' ? 'Deactivate' : 'Activate'}
            `).data('status', newStatus);

            toastr.success('Status updated');
        }
    });
});
</script>
