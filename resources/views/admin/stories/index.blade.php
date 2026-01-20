{{-- resources/views/admin/stories/index.blade.php --}}
@extends('admin.layout.layout')

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Stories Management</h5>
        <div>
            <input type="text" id="search_table" class="form-control form-control-sm d-inline-block w-auto me-2" placeholder="Search...">
            <div class="btn-group" role="group">
                <button type="button" class="btn btn-outline-secondary active" id="grid-view">
                    <i class="ri-grid-line"></i>
                </button>
                <button type="button" class="btn btn-outline-secondary" id="list-view">
                    <i class="ri-list-check"></i>
                </button>
            </div>
        </div>
    </div>

    <div class="card-body" id="stories-container">
        @include('admin.stories.partials.' . ($view ?? 'grid'))
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    const $container = $('#stories-container');
    const $search = $('#search_table');
    const $gridBtn = $('#grid-view');
    const $listBtn = $('#list-view');
    let viewMode = '{{ $view ?? "grid" }}';

    // Toggle View
    $gridBtn.on('click', () => switchView('grid'));
    $listBtn.on('click', () => switchView('list'));

    function switchView(mode) {
        if (viewMode === mode) return;
        viewMode = mode;
        $gridBtn.toggleClass('active', mode === 'grid');
        $listBtn.toggleClass('active', mode === 'list');
        loadStories();
    }

    // Search with debounce
    let searchTimer;
    $search.on('keyup', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(loadStories, 500);
    });

    function loadStories() {
        const q = $search.val();
        $.get("{{ route('admin.stories.index') }}", {
            search: q,
            view: viewMode
        }, function(html) {
            const $newContent = $(html);
            $container.html($newContent.find('#stories-container').html());
            // Re-init dropdowns
            const dropdownElementList = document.querySelectorAll('.dropdown-toggle');
            dropdownElementList.forEach(el => new bootstrap.Dropdown(el));
        });
    }
});
</script>
@endpush
