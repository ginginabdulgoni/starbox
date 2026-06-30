@csrf
<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label text-muted text-uppercase small">Channel</label>
        <select name="channel" class="form-select" required>
            @foreach ($channels as $value => $label)
                <option value="{{ $value }}" @selected(old('channel', $account->channel ?? '') === $value)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label text-muted text-uppercase small">Provider</label>
        <input
            type="text"
            name="provider_name"
            class="form-control @error('provider_name') is-invalid @enderror"
            value="{{ old('provider_name', $account->provider_name ?? '') }}"
            required
        >
        @error('provider_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label text-muted text-uppercase small">Account name</label>
        <input
            type="text"
            name="account_name"
            class="form-control @error('account_name') is-invalid @enderror"
            value="{{ old('account_name', $account->account_name ?? '') }}"
            required
        >
        @error('account_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label text-muted text-uppercase small">Account number / ID</label>
        <input
            type="text"
            name="account_number"
            class="form-control @error('account_number') is-invalid @enderror"
            value="{{ old('account_number', $account->account_number ?? '') }}"
            placeholder="Contoh: 1234567890"
        >
        @error('account_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label class="form-label text-muted text-uppercase small">Logo path / URL</label>
        <input
            type="text"
            name="logo_path"
            class="form-control @error('logo_path') is-invalid @enderror"
            value="{{ old('logo_path', $account->logo_path ?? '') }}"
            placeholder="Optional"
        >
        @error('logo_path')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label class="form-label text-muted text-uppercase small">Instruksi manual</label>
        <textarea
            name="instructions"
            rows="3"
            class="form-control @error('instructions') is-invalid @enderror"
            placeholder="Informasi langkah-langkah top up, termasuk bukti transfer atau catatan lain."
        >{{ old('instructions', $account->instructions ?? '') }}</textarea>
        @error('instructions')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label text-muted text-uppercase small">Urutan tampil</label>
        <input
            type="number"
            name="sort_order"
            min="0"
            class="form-control @error('sort_order') is-invalid @enderror"
            value="{{ old('sort_order', $account->sort_order ?? 0) }}"
        >
        @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 d-flex align-items-center">
        <div class="form-check">
            <input
                type="checkbox"
                class="form-check-input"
                id="is_active"
                name="is_active"
                value="1"
                @checked(old('is_active', $account->is_active ?? true))
            >
            <label class="form-check-label" for="is_active">Aktif</label>
        </div>
    </div>
</div>

<div class="d-flex justify-content-end mt-4">
    <a href="{{ route('topup-accounts.index') }}" class="btn btn-outline-secondary me-2">Cancel</a>
    <button type="submit" class="btn btn-primary">Save</button>
</div>
