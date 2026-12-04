@php
    $release = $release ?? null;
    $isEdit = (bool) $release;
@endphp

@csrf
@if ($isEdit)
    @method('PUT')
@endif

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Version</label>
        <input type="text" class="form-control @error('version') is-invalid @enderror" name="version"
               value="{{ old('version', $release->version ?? '') }}" required>
        @error('version')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label">Channel</label>
        <input type="text" class="form-control @error('channel') is-invalid @enderror" name="channel"
               value="{{ old('channel', $release->channel ?? 'stable') }}" required>
        @error('channel')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="mb-3 mt-3">
    <label class="form-label">Changelog</label>
    <textarea class="form-control @error('changelog') is-invalid @enderror" name="changelog" rows="10"
              placeholder="Auto Sender WhatsApp&#10;- Nomor yang tidak terdaftar langsung ditandai Gagal&#10;- Tombol Kirim ulang dan Lewati di monitor&#10;&#10;Lainnya&#10;- Halaman Changelog baru">{{ old('changelog', $release->changelog ?? '') }}</textarea>
    @error('changelog')<div class="invalid-feedback">{{ $message }}</div>@enderror
    <small class="text-muted">
        Tampil di halaman Changelog aplikasi, dialog "Apa yang baru" setelah pengguna update, serta arsip rilis.
        Baris berawalan <code>-</code>, <code>*</code> atau <code>•</code> menjadi poin; baris lain menjadi judul kelompok. HTML tidak diproses.
    </small>
</div>

<div class="mb-3">
    <label class="form-label">Metadata (JSON)</label>
    <textarea class="form-control @error('metadata') is-invalid @enderror" name="metadata" rows="3">{{ old('metadata', isset($release) && $release->metadata ? json_encode($release->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '') }}</textarea>
    <small class="text-muted">Optional JSON data (examples: min OS, file sizes, support link).</small>
    @error('metadata')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="row g-3">
    @foreach (['mac' => 'macOS (Universal)', 'linux' => 'Linux', 'windows' => 'Windows'] as $key => $label)
        @php
            $column = $key === 'mac' ? 'mac_path' : "{$key}_path";
        @endphp
        <div class="col-md-4">
            <label class="form-label">{{ $label }} Installer</label>
            <input type="file" name="{{ $key }}" class="form-control @error($key) is-invalid @enderror">
            @if ($release?->$column)
                <small class="text-muted d-block">Current: {{ basename($release->$column) }}</small>
            @endif
            @error($key)<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    @endforeach
</div>

<div class="d-flex justify-content-end gap-2 mt-4">
    <a href="{{ route('app-releases.index') }}" class="btn btn-outline-secondary">Cancel</a>
    <button class="btn btn-primary">{{ $isEdit ? 'Update' : 'Publish' }} Release</button>
</div>
