@php
    $keywordsValue = old('keywords', $item->keywords ? implode(', ', $item->keywords) : '');
    $sortByValue = old('sort_by', $item->sort_by ? implode(', ', $item->sort_by) : '');
    $filtersValue = old('filters', $item->filters ? json_encode($item->filters, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '');
    $selectedCategories = old('category_ids', $item->relationLoaded('categories') ? $item->categories->pluck('id')->all() : []);
    $galleryValue = old('additional_images');
    if ($galleryValue === null) {
        $galleryValue = $item->relationLoaded('images')
            ? $item->images->where('type', 'gallery')->pluck('url')->implode("\n")
            : '';
    }
@endphp

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <label class="form-label">Sumber <span class="text-danger">*</span></label>
        <select name="source_id" class="form-select @error('source_id') is-invalid @enderror" required>
            <option value="">Pilih sumber</option>
            @foreach ($sources as $source)
                <option value="{{ $source->id }}" @selected(old('source_id', $item->source_id) == $source->id)>
                    {{ $source->name }}
                </option>
            @endforeach
        </select>
        @error('source_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Index API <span class="text-danger">*</span></label>
        <input
            type="number"
            name="index_no"
            class="form-control @error('index_no') is-invalid @enderror"
            value="{{ old('index_no', $item->index_no) }}"
            min="0"
            required
        >
        @error('index_no')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Nama Produk <span class="text-danger">*</span></label>
        <input
            type="text"
            name="name"
            class="form-control @error('name') is-invalid @enderror"
            value="{{ old('name', $item->name) }}"
            required
        >
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="mb-3">
    <label class="form-label">Deskripsi</label>
    <textarea
        name="description"
        rows="3"
        class="form-control @error('description') is-invalid @enderror"
    >{{ old('description', $item->description) }}</textarea>
    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <label class="form-label">Harga <span class="text-danger">*</span></label>
        <div class="input-group">
            <span class="input-group-text">Rp</span>
            <input
                type="number"
                name="price"
                class="form-control @error('price') is-invalid @enderror"
                value="{{ old('price', $item->price) }}"
                min="0"
                required
            >
        </div>
        @error('price')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Harga Original</label>
        <div class="input-group">
            <span class="input-group-text">Rp</span>
            <input
                type="number"
                name="original_price"
                class="form-control @error('original_price') is-invalid @enderror"
                value="{{ old('original_price', $item->original_price ?? $item->price) }}"
                min="0"
            >
        </div>
        @error('original_price')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Diskon (%)</label>
        <input
            type="number"
            name="discount_percentage"
            class="form-control @error('discount_percentage') is-invalid @enderror"
            value="{{ old('discount_percentage', $item->discount_percentage) }}"
            min="0"
            max="100"
        >
        @error('discount_percentage')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label class="form-label">Product URL <span class="text-danger">*</span></label>
        <input
            type="url"
            name="product_url"
            class="form-control @error('product_url') is-invalid @enderror"
            value="{{ old('product_url', $item->product_url) }}"
            required
        >
        @error('product_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Short URL</label>
        <input
            type="url"
            name="short_url"
            class="form-control @error('short_url') is-invalid @enderror"
            value="{{ old('short_url', $item->short_url) }}"
        >
        @error('short_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-9">
        <label class="form-label">Gambar Utama (URL) <span class="text-danger">*</span></label>
        <input
            type="text"
            name="image"
            class="form-control @error('image') is-invalid @enderror"
            value="{{ old('image', $item->image) }}"
            required
        >
        @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3 d-flex align-items-end">
        <div class="form-check form-switch mt-3">
            <input type="hidden" name="include_shortlink" value="0">
            <input
                class="form-check-input"
                type="checkbox"
                role="switch"
                name="include_shortlink"
                id="include_shortlink"
                value="1"
                {{ old('include_shortlink', $item->include_shortlink) ? 'checked' : '' }}
            >
            <label class="form-check-label" for="include_shortlink">Gunakan shortlink</label>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3">
        <label class="form-label">Rating</label>
        <input
            type="number"
            name="rating"
            step="0.01"
            min="0"
            max="5"
            class="form-control @error('rating') is-invalid @enderror"
            value="{{ old('rating', $item->rating) }}"
        >
        @error('rating')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Terjual</label>
        <input
            type="number"
            name="sold_count"
            min="0"
            class="form-control @error('sold_count') is-invalid @enderror"
            value="{{ old('sold_count', $item->sold_count) }}"
        >
        @error('sold_count')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Nama Toko</label>
        <input
            type="text"
            name="shop_name"
            class="form-control @error('shop_name') is-invalid @enderror"
            value="{{ old('shop_name', $item->shop_name) }}"
        >
        @error('shop_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-3">
        <label class="form-label">Tipe Toko</label>
        <input
            type="text"
            name="shop_type"
            class="form-control @error('shop_type') is-invalid @enderror"
            value="{{ old('shop_type', $item->shop_type) }}"
            placeholder="Mall, Star+, Official"
        >
        @error('shop_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label class="form-label">Program Affiliate</label>
        <input
            type="text"
            name="affiliate_program"
            class="form-control @error('affiliate_program') is-invalid @enderror"
            value="{{ old('affiliate_program', $item->affiliate_program) }}"
            placeholder="Komisi XTRA, Gratis Ongkir, dll"
        >
        @error('affiliate_program')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Keywords (pisahkan koma/baris)</label>
        <input
            type="text"
            name="keywords"
            class="form-control @error('keywords') is-invalid @enderror"
            value="{{ $keywordsValue }}"
            placeholder="keyword1, keyword2"
        >
        @error('keywords')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label class="form-label">Sort By (pisahkan koma/baris)</label>
        <input
            type="text"
            name="sort_by"
            class="form-control @error('sort_by') is-invalid @enderror"
            value="{{ $sortByValue }}"
            placeholder="bestseller, newest"
        >
        @error('sort_by')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Filters (JSON)</label>
        <textarea
            name="filters"
            rows="3"
            class="form-control font-monospace @error('filters') is-invalid @enderror"
            placeholder='{"shopType": null, "promoType": null}'
        >{{ $filtersValue }}</textarea>
        @error('filters')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="mb-3">
    <label class="form-label">Additional Images (satu URL per baris)</label>
    <textarea
        name="additional_images"
        rows="3"
        class="form-control font-monospace @error('additional_images') is-invalid @enderror"
        placeholder="https://example.com/img-1.jpg"
    >{{ $galleryValue }}</textarea>
    @error('additional_images')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label class="form-label">Kategori</label>
    <div class="row row-cols-1 row-cols-md-3 g-2">
        @foreach ($categories as $category)
            <div class="col">
                <div class="form-check">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        name="category_ids[]"
                        value="{{ $category->id }}"
                        id="cat-{{ $category->id }}"
                        @checked(in_array($category->id, $selectedCategories))
                    >
                    <label class="form-check-label" for="cat-{{ $category->id }}">{{ $category->name }}</label>
                </div>
            </div>
        @endforeach
    </div>
    @error('category_ids')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
</div>

<div class="mb-4">
    <label class="form-label">Raw JSON (backup)</label>
    <textarea
        name="raw_json"
        rows="4"
        class="form-control font-monospace @error('raw_json') is-invalid @enderror"
        placeholder='Tempel payload API di sini...'
    >{{ old('raw_json', $item->raw_json) }}</textarea>
    @error('raw_json')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
