{{-- resources/views/admin/convoys/partials/list.blade.php --}}
<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th>Creator + Car</th>
                <th>Title</th>
                <th>Description</th>
                <th>Join / Max</th>
                <th>Created</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($convoys as $convoy)
            <tr>

                <td>
                    <div class="d-fl-ex align-items-center">
                        <img src="{{ $convoy->user->profile_picture ? $convoy->user->profile_picture : asset('assets/images/user-placeholder.png') }}"
                             class="rounded-circle me-2" width="36" height="36">
                        <div>
                            <div class="fw-semibold">{{ $convoy->user->name }}</div>
                            @if($convoy->user->vehicles->first())
                                <small class="text-muted">
                                    {{ $convoy->user->vehicles->first()->make->name }} {{ $convoy->user->vehicles->first()->model->model }}
                                </small>
                            @endif
                        </div>
                    </div>
                </td>
                <td>{{ Str::limit($convoy->title, 40) }}</td>
                <td>{{ Str::limit($convoy->description, 60) }}</td>
                <td>
                    <span class="badge bg-success">Join ({{ $convoy->join_count }})</span>
                    <span class="text-muted">/ {{ $convoy->max_members }}</span>
                </td>
                <td><small>{{ $convoy->created_time }}</small></td>
                <td>
                    <a href="{{ route('admin.convoys.show', $convoy) }}" class="btn btn-sm btn-outline-primary">View</a>
                </td>
            </tr>
            @empty
            <tr><td colspan="6" class="text-center py-4">No convoys found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-3">{{ $convoys->appends(request()->query())->links() }}</div>
