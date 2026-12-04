@php
    $metaValue = old('meta', $service->meta ? json_encode($service->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '');
@endphp

<div class="mb-3">
    <label class="form-label">Nama Layanan <span class="text-danger">*</span></label>
    <input
        type="text"
        name="name"
        class="form-control @error('name') is-invalid @enderror"
        value="{{ old('name', $service->name) }}"
        required
    >
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Slug</label>
        <input
            type="text"
            name="slug"
            class="form-control @error('slug') is-invalid @enderror"
            value="{{ old('slug', $service->slug) }}"
            placeholder="contoh: whatsapp-web"
        >
        <small class="text-muted">Jika dikosongkan akan dibuat otomatis dari nama.</small>
        @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Kategori</label>
        <input
            type="text"
            name="category"
            class="form-control @error('category') is-invalid @enderror"
            value="{{ old('category', $service->category) }}"
            placeholder="Komunikasi & Sosial"
        >
        @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="mb-3 mt-3">
    <label class="form-label">URL Tujuan <span class="text-danger">*</span></label>
    <input
        type="url"
        name="url"
        class="form-control @error('url') is-invalid @enderror"
        value="{{ old('url', $service->url) }}"
        placeholder="https://..."
        required
    >
    @error('url')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Icon Path / URL</label>
        <input
            type="text"
            name="icon_path"
            class="form-control @error('icon_path') is-invalid @enderror"
            value="{{ old('icon_path', $service->icon_path) }}"
            placeholder="services/wa-icon.png atau https://..."
        >
        <small class="text-muted">Isi jika ikon sudah ada di storage atau URL publik.</small>
        @error('icon_path')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Upload Icon (opsional)</label>
        <input
            type="file"
            name="icon_upload"
            class="form-control @error('icon_upload') is-invalid @enderror"
            accept="image/*"
        >
        <small class="text-muted">PNG/JPG maksimal 1MB. Akan menggantikan ikon sebelumnya.</small>
        @error('icon_upload')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

@if ($service->icon_url)
    <div class="mt-2">
        <small class="text-muted d-block">Preview ikon saat ini:</small>
        <img src="{{ $service->icon_url }}" alt="{{ $service->name }} icon" width="56" height="56" class="border rounded p-1 bg-white">
    </div>
@endif

<div class="mb-3 mt-3">
    <label class="form-label">Deskripsi</label>
    <textarea
        name="description"
        rows="3"
        class="form-control @error('description') is-invalid @enderror"
    >{{ old('description', $service->description) }}</textarea>
    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Urutan Tampil</label>
        <input
            type="number"
            name="sort_order"
            class="form-control @error('sort_order') is-invalid @enderror"
            value="{{ old('sort_order', $service->sort_order ?? 0) }}"
            min="0"
        >
        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 d-flex align-items-end">
        <div class="form-check form-switch">
            <input type="hidden" name="is_active" value="0">
            <input
                class="form-check-input"
                type="checkbox"
                role="switch"
                name="is_active"
                id="is_active"
                value="1"
                {{ old('is_active', $service->is_active ?? true) ? 'checked' : '' }}
            >
            <label class="form-check-label" for="is_active">Tampilkan di StarBox</label>
        </div>
    </div>
</div>

<div class="mt-3 mb-4">
    <label class="form-label">Meta (JSON opsional)</label>
    <textarea
        name="meta"
        rows="4"
        class="form-control font-monospace @error('meta') is-invalid @enderror"
        placeholder='{"tags": ["chat", "automation"]}'
    >{{ $metaValue }}</textarea>
    <small class="text-muted">Gunakan JSON valid untuk menyimpan info tambahan seperti tags/platforms.</small>
    @error('meta')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
