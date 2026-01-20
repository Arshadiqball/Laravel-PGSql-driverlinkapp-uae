<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th width="80">Image</th>
                <th>Title</th>
                <th>Content</th>
                <th width="100">Status</th>
                <th width="150">Created</th>
                <th width="120">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pages as $page)
            <tr>
                <td>
                    @if($page->image)
                        <img src="{{ $page->image }}" class="rounded" width="60" height="60" style="object-fit: cover;">
                    @else
                        <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width:60px;height:60px;">
                            <i class="ri-image-line text-muted"></i>
                        </div>
                    @endif
                </td>
                <td class="fw-semibold">{{ Str::limit($page->title, 50) }}</td>
                <td>{{ Str::limit(strip_tags($page->content), 80) }}</td>
                <td>
                    <span class="badge bg-{{ $page->status ? 'success' : 'secondary' }} fs-12">
                        {{ $page->status ? 'Published' : 'Draft' }}
                    </span>
                </td>
                <td><small class="text-muted">{{ $page->created_time }}</small></td>
                <td>
                    <a href="{{ route('admin.cms.edit', $page) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                    <form action="{{ route('admin.cms.destroy', $page) }}" method="POST" class="d-inline">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this page?')">
                            Delete
                        </button>
                    </form>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="text-center py-5 text-muted">
                    @if(request()->has('search'))
                        No pages found for "{{ request('search') }}"
                    @else
                        No CMS pages yet.
                    @endif
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-3">
    {{ $pages->appends(request()->query())->links() }}
</div>
