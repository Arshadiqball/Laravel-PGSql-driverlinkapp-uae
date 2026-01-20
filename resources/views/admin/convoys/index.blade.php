{{-- resources/views/admin/convoys/index.blade.php --}}
@extends('admin.layout.layout')

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Convoys Management</h5>
        <div>
            <input type="text" id="search_table" class="form-control form-control-sm d-inline-block w-auto me-2" placeholder="Search...">
            <div class="btn-group" role="group">
                <button type="button" class="btn btn-outline-secondary active" id="grid-view">Grid</button>
                <button type="button" class="btn btn-outline-secondary" id="list-view">List</button>
            </div>
        </div>
    </div>

    <div class="card-body" id="convoys-container">
        @include('admin.convoys.partials.' . ($view ?? 'grid'))
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const $container = $('#convoys-container');
    const $search    = $('#search_table');
    const $gridBtn   = $('#grid-view');
    const $listBtn   = $('#list-view');
    let viewMode     = '{{ $view ?? "grid" }}';

    $gridBtn.on('click', () => switchView('grid'));
    $listBtn.on('click', () => switchView('list'));

    function switchView(mode) {
        if (viewMode === mode) return;
        viewMode = mode;
        $gridBtn.toggleClass('active', mode === 'grid');
        $listBtn.toggleClass('active', mode === 'list');
        loadConvoys();
    }

    let timer;
    $search.on('keyup', function () {
        clearTimeout(timer);
        timer = setTimeout(loadConvoys, 400);
    });

    function loadConvoys() {
        const q = $search.val().trim();
        $.ajax({
            url: '{{ route("admin.convoys.index") }}',
            data: { search: q, view: viewMode },
            success: function (html) {
                $container.html(html);
                document.querySelectorAll('.dropdown-toggle').forEach(el => new bootstrap.Dropdown(el));
            }
        });
    }
});
</script>
@endpush
