@extends('admin.layout.layout')

@section('content')
<form 
    action="{{ $is_edit ? route('admin.masters.manufacturer.update', $manufacturer->id) : route('admin.masters.manufacturer.store') }}" 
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
                    {{-- Logo --}}
                    <div class="mb-4">
                        <h5 class="fs-14 mb-1">Logo</h5>
                        <p class="text-muted">Upload manufacturer logo.</p>
                        <div class="text-center">
                            <div class="position-relative d-inline-block">
                                <div class="position-absolute top-100 start-100 translate-middle">
                                    @if(!$is_view)
                                        <label for="logo-input" class="mb-0" title="Select Logo">
                                            <div class="avatar-xs">
                                                <div class="avatar-title bg-light border rounded-circle text-muted cursor-pointer">
                                                    <i class="ri-image-fill"></i>
                                                </div>
                                            </div>
                                        </label>
                                        <input class="form-control d-none" id="logo-input" name="logo" type="file" accept="image/*">
                                    @endif
                                </div>
                                <div class="avatar-lg">
                                    <div class="avatar-title bg-light rounded">
                                        <img src="{{ $manufacturer->logo ? asset($manufacturer->logo) : asset('assets/images/DriveLink-logo.png') }}" 
                                             id="logo-preview" class="avatar-md h-auto" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Name --}}
                    <div class="mb-3">
                        <label class="form-label" for="name-input">Name</label>
                        <input 
                            type="text" 
                            name="name" 
                            class="form-control" 
                            id="name-input" 
                            value="{{ old('name', $manufacturer->name) }}" 
                            placeholder="Enter manufacturer name"
                            {{ $is_view ? 'readonly' : '' }}
                            required>
                    </div>

                    {{-- Country --}}
                    <div class="mb-3">
                        <label class="form-label" for="country-input">Country</label>
                        <input 
                            type="text" 
                            name="country" 
                            class="form-control" 
                            id="country-input" 
                            value="{{ old('country', $manufacturer->country) }}" 
                            placeholder="Enter country"
                            {{ $is_view ? 'readonly' : '' }}>
                    </div>
                </div>
            </div>

            @if(!$is_view)
            <div class="text-end mb-3">
                <button type="submit" class="btn btn-success w-sm">Submit</button>
            </div>
            @endif
        </div>
    </div>
</form>
@endsection

@section('script')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const logoInput = document.getElementById('logo-input');
    const logoPreview = document.getElementById('logo-preview');

    if (logoInput) {
        logoInput.addEventListener('change', function(event) {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    logoPreview.src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        });
    }
});
</script>
@endsection
