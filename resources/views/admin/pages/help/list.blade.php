@extends('admin.layout.layout')

@section('head')
@stop

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="card" id="helpList">
            <div class="card-header border-0">
                <div class="row align-items-center gy-3">
                    <div class="col-sm">
                        <h5 class="card-title mb-0">{{ $page_heading }}</h5>
                    </div>
                </div>
            </div>

            <div class="card-body border border-dashed border-end-0 border-start-0">
                <div class="row g-3">
                    <div class="col-xxl-5 col-sm-6">
                        <div class="search-box">
                            <input type="text" id="search_table" class="form-control search" placeholder="Search...">
                            <i class="ri-search-line search-icon"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-body pt-3">
                <div class="table-responsive table-card mb-1">
                    <table class="table table-nowrap align-middle" id="helpTable">
                        <thead class="text-muted table-light">
                            <tr class="text-uppercase">
                                <th>SL</th>
                                <th>User Name</th>
                                <th>Title</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('script')
<script src="{{ asset('assets/js/jquery.dataTables.min.js') }}"></script>
<script>
jQuery(document).ready(function(){
    var table = $('#helpTable').DataTable({
        responsive: true,
        processing: true,
        serverSide: true,
        searching: false,
        ajax: {
            url: "{{ route('admin.help.list') }}",
            type: 'GET',
            data: function(d) {
                d.search.value = $('#search_table').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', className: 'text-center', orderable: false, searchable: false },
            { data: 'user_name', name: 'user_name', className: 'text-center' },
            { data: 'title', name: 'title', className: 'text-center' },
            { data: 'description', name: 'description', className: 'text-center' },
            { data: 'status', name: 'status', className: 'text-center' },
            { data: 'action', name: 'action', className: 'text-center', orderable: false, searchable: false }
        ],
        order: [[1, 'asc']],
        pageLength: 10
    });

    $('#search_table').on('keyup', function() {
        table.draw();
    });
});
</script>
@stop
