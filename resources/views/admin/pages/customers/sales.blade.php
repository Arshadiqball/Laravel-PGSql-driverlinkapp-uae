@extends('admin.layout.layout')

@section('head')
@stop

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="card" id="salesList">
            <div class="card-header border-0">
                <div class="row align-items-center gy-3">
                    <div class="col-sm">
                        <h5 class="card-title mb-0">{{ $page_heading }}</h5>
                    </div>
                    <div class="col-sm-auto">
                        <a href="{{ route('admin.customers.index') }}" class="btn btn-secondary">
                            <i class="ri-arrow-left-line align-bottom me-1"></i>Back to Customers
                        </a>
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
                    <table class="table table-nowrap align-middle" id="salesTable">
                        <thead class="text-muted table-light">
                            <tr class="text-uppercase">
                                <th>SL</th>
                                <th>Make</th>
                                <th>Model</th>
                                <th>Plate Number</th>
                                <th>Year</th>
                                <th>VIN</th>
                                <th>Price</th>
                                <th>KM</th>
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
    var table = $('#salesTable').DataTable({
        responsive: true,
        processing: true,
        serverSide: true,
        searching: false,
        ajax: {
            url: "{{ route('admin.customers.sales.list', $user->id) }}",
            type: 'GET',
            data: function(d) {
                d.search.value = $('#search_table').val();
            }
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', className: 'text-center', orderable: false, searchable: false },
            { data: 'make', name: 'make', className: 'text-center' },
            { data: 'model', name: 'model', className: 'text-center' },
            { data: 'plate_number', name: 'plate_number', className: 'text-center' },
            { data: 'year', name: 'year', className: 'text-center' },
            { data: 'vin', name: 'vin', className: 'text-center' },
            { data: 'price', name: 'price', className: 'text-center' },
            { data: 'total_km', name: 'total_km', className: 'text-center' },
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
