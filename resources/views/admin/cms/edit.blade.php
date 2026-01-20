@extends('admin.layout.layout')

@section('content')
<div class="card">
    <div class="card-header">
        <h5>{{ isset($cms) ? 'Edit' : 'Create' }} CMS Page</h5>
    </div>
    <div class="card-body">
        <form action="{{ route('admin.cms.update', $cms) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @if(isset($cms)) @method('PUT') @endif

            <div class="mb-3">
                <label class="form-label">Title <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control" value="{{ old('title', $cms->title ?? '') }}" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Content <span class="text-danger">*</span></label>
                <textarea name="content" class="form-control" rows="12" required>{{ old('content', $cms->content ?? '') }}</textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Image (optional)</label>
                <input type="file" name="image" class="form-control" accept="image/*">
                @if(isset($cms) && $cms->image)
                    <div class="mt-2">
                        <img src="{{ $cms->image }}" class="rounded" width="120">
                        <small class="text-muted d-block">Current image</small>
                    </div>
                @endif
            </div>

            <div class="mb-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="1" {{ old('status', $cms->status ?? 1) == 1 ? 'selected' : '' }}>Published</option>
                    <option value="0" {{ old('status', $cms->status ?? 1) == 0 ? 'selected' : '' }}>Draft</option>
                </select>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Save Page</button>
                <a href="{{ route('admin.cms.index') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
