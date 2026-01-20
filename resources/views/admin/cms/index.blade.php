@extends('admin.layout.layout')

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">CMS Pages</h5>
        <div>
            <input type="text" id="search_table" class="form-control form-control-sm d-inline-block w-auto me-2" placeholder="Search title...">
            <a href="{{ route('admin.cms.create') }}" class="btn btn-primary btn-sm">Add Page</a>
        </div>
    </div>

    <div class="card-body" id="cms-container">
        @include('admin.cms.partials.list')
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const $container = $('#cms-container');
    const $search = $('#search_table');
    let timer;

    $search.on('keyup', function () {
        clearTimeout(timer);
        timer = setTimeout(loadPages, 400);
    });

    function loadPages() {
        const q = $search.val().trim();
        $.ajax({
            url: '{{ route("admin.cms.index") }}',
            data: { search: q },
            success: function (html) {
                $container.html(html);
            }
        });
    }
});
</script>
@endpush
