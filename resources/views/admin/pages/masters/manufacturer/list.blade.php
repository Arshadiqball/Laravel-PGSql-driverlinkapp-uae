@extends('admin.layout.layout')

@section('head')
@stop

@section('content')

<div class="row">
    <div class="col-lg-12">
        <div class="card" id="orderList">
            <div class="card-header border-0">
                <div class="row align-items-center gy-3">
                    <div class="col-sm">
                        <h5 class="card-title mb-0">{{ $page_heading }}</h5>
                    </div>
                    <div class="col-sm-auto">
                        <div class="d-flex gap-1 flex-wrap">
                            <a href="{{ route('admin.masters.manufacturer.create') }}" class="btn btn-success add-btn">
                                <i class="ri-add-line align-bottom me-1"></i> Create New
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-body border border-dashed border-end-0 border-start-0">
                <form>
                    <div class="row g-3">
                        <div class="col-xxl-5 col-sm-6">
                            <div class="search-box">
                                <input type="text" id="search_table" class="form-control search" placeholder="Search...">
                                <i class="ri-search-line search-icon"></i>
                            </div>
                        </div>
                    </div>
                </form>
            </div>

            <div class="card-body pt-3">
                <div class="table-responsive table-card mb-1">
                    <table class="table table-nowrap align-middle" id="responseTable">
                        <thead class="text-muted table-light">
                            <tr class="text-uppercase">
                                <th>Sl No</th>
                                <th>Logo</th>
                                <th>Name</th>
                                <th>Country</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody class="list form-check-all"></tbody>
                    </table>
                </div>

                <!-- Delete Modal -->
                <div class="modal fade flip" id="deleteModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-body p-5 text-center">
                                <lord-icon src="https://cdn.lordicon.com/gsqxdxog.json" trigger="loop"
                                    colors="primary:#405189,secondary:#f06548" style="width:90px;height:90px">
                                </lord-icon>
                                <div class="mt-4 text-center">
                                    <h4>You are about to delete this?</h4>
                                    <p class="text-muted fs-15 mb-4">
                                        Deleting your data will remove all of your information from our database.
                                    </p>
                                    <div class="hstack gap-2 justify-content-center remove">
                                        <button class="btn btn-link link-success fw-medium text-decoration-none"
                                            data-bs-dismiss="modal">
                                            <i class="ri-close-line me-1 align-middle"></i> Close
                                        </button>
                                        <button class="btn btn-danger" data-bs-dismiss="modal" id="delete-record">
                                            Yes, Delete It
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!--end modal -->
            </div>
        </div>
    </div>
</div>
@stop

@section('script')
<script src="{{ asset('assets/js/jquery.dataTables.min.js') }}"></script>
<script>
    jQuery(document).ready(function () {
        var table = $('#responseTable').DataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            searching: false,
            ajax: {
                url: "{{ route('admin.masters.manufacturer.list') }}",
                type: 'GET',
                data: function (d) {
                    d.search.value = $('#search_table').val();
                }
            },
            columns: [
                { data: 'DT_RowIndex', name: 'DT_RowIndex', className: 'text-center', orderable: false },
                { data: 'logo', name: 'logo', className: 'text-center', orderable: false, searchable: false },
                { data: 'name', name: 'name', className: 'text-center' },
                { data: 'country', name: 'country', className: 'text-center' },
                { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-center' }
            ],
            pageLength: 10
        });

        $('#search_table').on('keyup', function () {
            table.draw();
        });

        let deleteId = null;

        $(document).on('click', '.remove-item-btn', function () {
            deleteId = $(this).data('id');
        });

        $('#delete-record').on('click', function () {
            if (!deleteId) return;

            $.ajax({
                url: "{{ route('admin.masters.manufacturer.destroy', ':id') }}".replace(':id', deleteId),
                type: "DELETE",
                data: { _token: "{{ csrf_token() }}" },
                success: function (response) {
                    if (response.success) {
                        toastr.success(response.message);
                        $('#responseTable').DataTable().ajax.reload(null, false);
                    } else {
                        toastr.error(response.message || "Unable to delete record.");
                    }
                },
                error: function (xhr) {
                    toastr.error(xhr.responseJSON?.message || "Something went wrong.");
                }
            });
        });
    });
</script>
@stop
