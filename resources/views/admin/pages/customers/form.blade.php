@extends('admin.layout.layout')

@section('content')
<form 
    action="{{ $is_edit ? route('admin.customers.update', $customer->id) : '#' }}" 
    method="POST" 
    enctype="multipart/form-data"
    class="needs-validation" 
    novalidate>
    
    @csrf
    @if($is_edit) @method('POST') @endif

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">{{ $page_heading }}</h5>
                </div>
                <div class="card-body">

                    {{-- Profile Picture --}}
                    <div class="mb-4 text-center">
                        <h5 class="fs-14 mb-1">Profile Picture</h5>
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
                                    <input class="form-control d-none" id="image-input" name="profile_picture" type="file" accept="image/*">
                                @endif
                            </div>
                            <div class="avatar-lg">
                                <div class="avatar-title bg-light rounded">
                                    <img src="{{ $customer->profile_picture ?? asset('assets/images/DriveLink-logo.png') }}" id="product-img" class="avatar-md h-auto" />
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Full Name --}}
                    <div class="mb-3">
                        <label class="form-label" for="name">Full Name</label>
                        <input 
                            type="text" 
                            name="name" 
                            class="form-control" 
                            id="name" 
                            value="{{ old('name', $customer->name) }}" 
                            placeholder="Enter full name"
                            {{ $is_view ? 'readonly' : '' }}
                            required>
                    </div>

                    {{-- Email --}}
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input 
                            type="email" 
                            name="email" 
                            class="form-control" 
                            id="email" 
                            value="{{ old('email', $customer->email) }}" 
                            placeholder="Enter email"
                            {{ $is_view ? 'readonly' : '' }}
                            required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="phone">Phone</label>
                        <div class="row g-2">
                            <div class="col-4 col-md-3">
                                <input 
                                    type="text" 
                                    name="dial_code" 
                                    id="dial_code" 
                                    class="form-control" 
                                    value="{{ old('dial_code', $customer->dial_code) }}" 
                                    placeholder="Dial code (e.g. +92)"
                                    {{ $is_view ? 'readonly' : '' }}
                                    required>
                            </div>
                            <div class="col-8 col-md-9">
                                <input 
                                    type="text" 
                                    name="phone" 
                                    id="phone" 
                                    class="form-control" 
                                    value="{{ old('phone', $customer->phone) }}" 
                                    placeholder="Enter phone number"
                                    {{ $is_view ? 'readonly' : '' }}
                                    required>
                            </div>
                        </div>
                    </div>

                    @if(!$is_view)
                        <div class="text-end">
                            <button type="submit" class="btn btn-success w-sm">Save</button>
                        </div>
                    @endif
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
