@extends('admin.layout.layout')

@section('content')
<form 
    action="{{ $is_edit ? route('admin.masters.color.update', $color->id) : route('admin.masters.color.store') }}" 
    method="POST" 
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

                    <div class="mb-3">
                        <label class="form-label" for="color-name-input">Color Name</label>
                        <input 
                            type="text" 
                            name="color_name" 
                            class="form-control" 
                            id="color-name-input" 
                            value="{{ old('color_name', $color->color_name) }}" 
                            placeholder="Enter color name"
                            {{ $is_view ? 'readonly' : '' }}
                            required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="hex-code-input">Hex Code</label>
                        <div class="input-group">
                            <span class="input-group-text">#</span>
                            <input 
                                type="text" 
                                name="hex_code" 
                                class="form-control" 
                                id="hex-code-input" 
                                value="{{ old('hex_code', $color->hex_code) }}"
                                placeholder="e.g. #FF5733"
                                pattern="#[0-9A-Fa-f]{6}"
                                {{ $is_view ? 'readonly' : '' }}
                                required>
                            <span class="input-group-text p-0">
                                <input 
                                    type="color" 
                                    id="color-picker" 
                                    value="{{ old('hex_code', $color->hex_code ?? '#000000') }}" 
                                    class="form-control form-control-color border-0" 
                                    {{ $is_view ? 'disabled' : '' }}>
                            </span>
                        </div>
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
    const colorPicker = document.getElementById('color-picker');
    const hexInput = document.getElementById('hex-code-input');

    colorPicker.addEventListener('input', function() {
        hexInput.value = this.value;
    });

    hexInput.addEventListener('input', function() {
        const val = this.value.trim();
        if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
            colorPicker.value = val;
        }
    });
});
</script>
@endsection
