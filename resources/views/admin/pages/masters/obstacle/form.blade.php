@extends('admin.layout.layout')

@section('content')
<form 
    action="{{ $is_edit ? route('admin.masters.obstacle-update', $alert->id) : route('admin.masters.obstacle-store') }}" 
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

                    <div class="mb-3">
                        <label class="form-label" for="parent-select">Parent</label>
                        <select 
                            name="parent_id" 
                            id="parent-select" 
                            class="form-select"
                            {{ $is_view ? 'disabled' : '' }}>
                            <option value="">-- No parent --</option>
                            @foreach($parents as $parent)
                                <option value="{{ $parent->id }}"
                                    {{ (string) old('parent_id', $alert->parent_id) === (string)$parent->id ? 'selected' : '' }}>
                                    {{ $parent->key }}
                                </option>
                            @endforeach
                        </select>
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
