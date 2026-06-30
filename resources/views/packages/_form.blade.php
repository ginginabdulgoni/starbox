@php
    $package = $package ?? null;
    $isEdit = (bool) $package;
@endphp

@csrf
@if ($isEdit)
    @method('PUT')
@endif

<div class="mb-3">
    <label class="form-label">Name</label>
    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
        value="{{ old('name', $package->name ?? '') }}" required>
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label class="form-label">Description</label>
    <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="3">{{ old('description', $package->description ?? '') }}</textarea>
    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label">Price (IDR)</label>
        <input type="number" min="0" step="1000" name="price" class="form-control @error('price') is-invalid @enderror"
            value="{{ old('price', $package->price ?? 0) }}" required>
        @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Display price</label>
        <input type="text" name="price_display" class="form-control @error('price_display') is-invalid @enderror"
            value="{{ old('price_display', $package->price_display ?? '') }}">
        @error('price_display')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Billing cycle</label>
        <input type="text" name="billing_cycle" class="form-control @error('billing_cycle') is-invalid @enderror"
            value="{{ old('billing_cycle', $package->billing_cycle ?? 'monthly') }}" required>
        @error('billing_cycle')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="row g-3 mt-0">
    <div class="col-md-4">
        <label class="form-label">Billing interval (months)</label>
        <input type="number" min="1" name="billing_interval" class="form-control @error('billing_interval') is-invalid @enderror"
            value="{{ old('billing_interval', $package->billing_interval ?? 1) }}" required>
        @error('billing_interval')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Device limit</label>
        <input type="number" min="1" name="device_limit" class="form-control @error('device_limit') is-invalid @enderror"
            value="{{ old('device_limit', $package->device_limit ?? '') }}" {{ old('is_device_limit_unlimited', $package->is_device_limit_unlimited ?? false) ? 'disabled' : '' }}>
        @error('device_limit')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 d-flex align-items-end">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_device_limit_unlimited" id="unlimitedToggle"
                value="1" @checked(old('is_device_limit_unlimited', $package->is_device_limit_unlimited ?? false))>
            <label class="form-check-label" for="unlimitedToggle">
                Unlimited devices
            </label>
        </div>
    </div>
</div>

<div class="row g-3 mt-3">
    <div class="col-md-4">
        <label class="form-label">WA gateway devices limit</label>
        <input type="number" min="0" name="limit_device_wa_gateway"
            class="form-control @error('limit_device_wa_gateway') is-invalid @enderror"
            value="{{ old('limit_device_wa_gateway', $package->limit_device_wa_gateway ?? '') }}">
        @error('limit_device_wa_gateway')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Auto reply limit</label>
        <input type="number" min="0" name="limit_auto_reply"
            class="form-control @error('limit_auto_reply') is-invalid @enderror"
            value="{{ old('limit_auto_reply', $package->limit_auto_reply ?? '') }}">
        @error('limit_auto_reply')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">Broadcast per day</label>
        <input type="number" min="0" name="limit_broadcast_day"
            class="form-control @error('limit_broadcast_day') is-invalid @enderror"
            value="{{ old('limit_broadcast_day', $package->limit_broadcast_day ?? '') }}">
        @error('limit_broadcast_day')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label class="form-label">
            Remox cloud connections limit
            <span class="text-muted fw-normal small d-block">Kosong = unlimited. Lokal di app selalu unlimited.</span>
        </label>
        <input type="number" min="0" name="limit_remox_connections"
            class="form-control @error('limit_remox_connections') is-invalid @enderror"
            placeholder="Kosong = unlimited"
            value="{{ old('limit_remox_connections', $package->limit_remox_connections ?? '') }}">
        @error('limit_remox_connections')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="form-check form-switch mt-3">
    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active"
        value="1" @checked(old('is_active', $package->is_active ?? true))>
    <label class="form-check-label" for="is_active">Active</label>
</div>

<div class="form-check form-switch mt-3">
    <input class="form-check-input" type="checkbox" role="switch" id="allows_private_service" name="allows_private_service"
        value="1" @checked(old('allows_private_service', $package->allows_private_service ?? false))>
    <label class="form-check-label" for="allows_private_service">Allow private service URL</label>
</div>

<div class="form-check form-switch mt-3">
    <input class="form-check-input" type="checkbox" role="switch" id="allows_android_emulator" name="allows_android_emulator"
        value="1" @checked(old('allows_android_emulator', $package->allows_android_emulator ?? false))>
    <label class="form-check-label" for="allows_android_emulator">Allow Android emulator</label>
</div>

<div class="form-check form-switch mt-3">
    <input class="form-check-input" type="checkbox" role="switch" id="allows_ios_simulator" name="allows_ios_simulator"
        value="1" @checked(old('allows_ios_simulator', $package->allows_ios_simulator ?? false))>
    <label class="form-check-label" for="allows_ios_simulator">Allow iOS simulator</label>
</div>

<div class="d-flex justify-content-end gap-2 mt-4">
    <a href="{{ $isEdit ? route('packages.show', $package) : route('packages.index') }}" class="btn btn-outline-secondary">Cancel</a>
    <button type="submit" class="btn btn-primary">
        {{ $isEdit ? 'Update' : 'Create' }} package
    </button>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toggle = document.getElementById('unlimitedToggle');
        const limitInput = document.querySelector('input[name="device_limit"]');

        if (!toggle || !limitInput) {
            return;
        }

        const syncInput = () => {
            if (toggle.checked) {
                limitInput.value = '';
                limitInput.setAttribute('disabled', 'disabled');
            } else {
                limitInput.removeAttribute('disabled');
            }
        };

        toggle.addEventListener('change', syncInput);
        syncInput();
    });
</script>
