{{-- resources/views/admin/stories/edit.blade.php --}}
@extends('admin.layout.layout')

@section('content')
<form action="{{ route('admin.stories.update', $story) }}" method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
    @csrf @method('PUT')

    <div class="row">
        <div class="col-lg-8 mx-auto">
            <div class="card">
                <div class="card-header">
                    <h5>Edit Story</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" value="{{ old('title', $story->title) }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="5">{{ old('description', $story->description) }}</textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Image</label>
                        <div id="image-preview" class="mb-2">
                            @if($story->image)
                                <img src="{{ $story->image }}" class="img-thumbnail" width="200" id="current-image">
                            @endif
                        </div>
                        <input type="file" name="image" class="form-control" accept="image/*">
                    </div>
                </div>
                <div class="card-footer text-end">
                    <a href="{{ route('admin.stories.show', $story) }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-success">Update Story</button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.querySelector('input[name="image"]').addEventListener('change', function(e) {
    const file = e.target.files[0];
    const preview = document.getElementById('image-preview');
    const current = document.getElementById('current-image');

    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            if (current) current.remove();
            const img = document.createElement('img');
            img.src = e.target.result;
            img.className = 'img-thumbnail';
            img.width = 200;
            preview.appendChild(img);
        };
        reader.readAsDataURL(file);
    }
});
</script>
@endpush
