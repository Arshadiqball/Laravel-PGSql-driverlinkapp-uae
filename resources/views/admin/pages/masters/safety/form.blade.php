@extends('admin.layout.layout')

@section('content')
<form 
    action="{{ $is_edit ? route('admin.masters.safety-hazard-update', $alert->id) : route('admin.masters.safety-hazard-store') }}" 
    method="POST" 
    enctype="multipart/form-data"
    autocomplete="off"
    class="needs-validation" 
    novalidate>
    
    @csrf
    @if($is_edit) @method('PUT') @endif

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">{{ $page_heading }}</h5>
                </div>
                <div class="card-body">
                    {{-- Image --}}
                    <div class="mb-4">
                        <h5 class="fs-14 mb-1">Image</h5>
                        <p class="text-muted">Add Image.</p>
                        <div class="text-center">
                            <div class="position-relative d-inline-block">
                                <div class="position-absolute top-100 start-100 translate-middle">
                                    @if(!$is_view)
                                        <label for="image-input" class="mb-0" title="Select Image">
                                            <div class="avatar-xs">
                                                <div class="avatar-title bg-light border rounded-circle text-muted cursor-pointer">
                                                    <i class="ri-image-fill"></i>
                                                </div>
                                            </div>
                                        </label>
                                        <input class="form-control d-none" id="image-input" name="icon" type="file" accept="image/*">
                                    @endif
                                </div>
                                <div class="avatar-lg">
                                    <div class="avatar-title bg-light rounded">
                                        <img src="{{ $alert->icon ? asset($alert->icon) : asset('assets/images/DriveLink-logo.png') }}" id="product-img" class="avatar-md h-auto" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Title --}}
                    <div class="mb-3">
                        <label class="form-label" for="title-input">Title</label>
                        <input 
                            type="text" 
                            name="key" 
                            class="form-control" 
                            id="title-input" 
                            value="{{ old('key', $alert->key) }}" 
                            placeholder="Enter title"
                            {{ $is_view ? 'readonly' : '' }}
                            required>
                    </div>

                    {{-- Value --}}
                    <div class="mb-3">
                        <label class="form-label" for="value-input">Value</label>
                        <textarea 
                            name="value" 
                            class="form-control" 
                            id="value-input" 
                            placeholder="Enter value"
                            {{ $is_view ? 'readonly' : '' }}>{{ old('value', $alert->value) }}</textarea>
                    </div>
                </div>
            </div>

            @if(!$is_view)
            <div class="text-end mb-3">
                <button type="submit" class="btn btn-success w-sm">Submit</button>
            </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Publish</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="choices-publish-status-input" class="form-label">Status</label>
                        <select 
                            name="status" 
                            class="form-select" 
                            id="choices-publish-status-input"
                            {{ $is_view ? 'disabled' : '' }}>
                            <option value="1" {{ old('status', $alert->status) == 1 ? 'selected' : '' }}>Active</option>
                            <option value="0" {{ old('status', $alert->status) == 0 ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
@section('script')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const imageInput = document.getElementById('image-input');
            const productImg = document.getElementById('product-img');

            if (imageInput) {
                imageInput.addEventListener('change', function(event) {
                    const file = event.target.files[0];
                    if (file) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            productImg.src = e.target.result;
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }
        });
    </script>
@endsection