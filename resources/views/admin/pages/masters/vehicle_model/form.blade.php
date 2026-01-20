@extends('admin.layout.layout')

@section('content')
<form 
    action="{{ $is_edit ? route('admin.masters.vehicle-model.update', $model->id) : route('admin.masters.vehicle-model.store') }}" 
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
                        <label class="form-label" for="manufacturer_id">Manufacturer</label>
                        <select 
                            name="manufacturer_id" 
                            id="manufacturer_id" 
                            class="form-select"
                            {{ $is_view ? 'disabled' : '' }}
                            required>
                            <option value="">Select Manufacturer</option>
                            @foreach($manufacturers as $id => $name)
                                <option value="{{ $id }}" {{ old('manufacturer_id', $model->manufacturer_id) == $id ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="model">Model Name</label>
                        <input 
                            type="text" 
                            name="model" 
                            id="model" 
                            class="form-control" 
                            value="{{ old('model', $model->model) }}" 
                            placeholder="Enter vehicle model name"
                            {{ $is_view ? 'readonly' : '' }}
                            required>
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
