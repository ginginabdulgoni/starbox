<div class="mb-3">
    <label class="form-label">Nama <span class="text-danger">*</span></label>
    <input
        type="text"
        name="name"
        class="form-control @error('name') is-invalid @enderror"
        value="{{ old('name', $category->name) }}"
        required
    >
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label class="form-label">Slug</label>
    <input
        type="text"
        name="slug"
        class="form-control @error('slug') is-invalid @enderror"
        value="{{ old('slug', $category->slug) }}"
        placeholder="otomatis dari nama jika dikosongkan"
    >
    @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label class="form-label">Deskripsi</label>
    <textarea
        name="description"
        rows="3"
        class="form-control @error('description') is-invalid @enderror"
    >{{ old('description', $category->description) }}</textarea>
    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
