@php $isEdit = isset($conn); @endphp

<div class="row g-3">
    <div class="col-12">
        <label class="form-label small fw-semibold">Nama Koneksi <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control form-control-sm"
            placeholder="Misal: Server Produksi" required
            value="{{ $isEdit ? $conn->name : old('name') }}">
    </div>

    <div class="col-sm-4">
        <label class="form-label small fw-semibold">Tipe <span class="text-danger">*</span></label>
        <select name="type" class="form-select form-select-sm" required id="{{ $isEdit ? 'editType'.$conn->id : 'addType' }}"
            onchange="rmxFormTypeChange(this)">
            @foreach (['ssh' => 'SSH', 'rdp' => 'RDP', 'telnet' => 'Telnet'] as $val => $label)
                <option value="{{ $val }}" {{ ($isEdit ? $conn->type : old('type', 'ssh')) === $val ? 'selected' : '' }}>
                    {{ $label }}
                </option>
            @endforeach
        </select>
    </div>

    <div class="col-sm-5">
        <label class="form-label small fw-semibold">Host / IP <span class="text-danger">*</span></label>
        <input type="text" name="host" class="form-control form-control-sm"
            placeholder="192.168.1.1 atau domain.com" required
            value="{{ $isEdit ? $conn->host : old('host') }}">
    </div>

    <div class="col-sm-3">
        <label class="form-label small fw-semibold">Port <span class="text-danger">*</span></label>
        <input type="number" name="port" class="form-control form-control-sm"
            min="1" max="65535" required
            value="{{ $isEdit ? $conn->port : old('port', 22) }}">
    </div>

    <div class="col-sm-6">
        <label class="form-label small fw-semibold">Username</label>
        <input type="text" name="username" class="form-control form-control-sm"
            placeholder="root"
            value="{{ $isEdit ? $conn->username : old('username') }}">
    </div>

    <div class="col-sm-6">
        <label class="form-label small fw-semibold">Grup</label>
        <input type="text" name="group" class="form-control form-control-sm"
            placeholder="Production / Staging / ..."
            list="remoxGroupList"
            value="{{ $isEdit ? $conn->group : old('group') }}">
        <datalist id="remoxGroupList">
            @foreach ($groups ?? [] as $g)
                <option value="{{ $g }}">
            @endforeach
        </datalist>
    </div>

    <div class="col-12 rmx-form-password-wrap">
        <label class="form-label small fw-semibold">Password
            @if ($isEdit)<span class="text-muted fw-normal">(kosongkan jika tidak diubah)</span>@endif
        </label>
        <input type="password" name="password" class="form-control form-control-sm"
            placeholder="{{ $isEdit ? '••••••••' : 'Password SSH / RDP' }}" autocomplete="new-password">
    </div>

    <div class="col-12 rmx-form-pk-wrap" style="display:none">
        <label class="form-label small fw-semibold">Private Key (SSH)
            @if ($isEdit)<span class="text-muted fw-normal">(kosongkan jika tidak diubah)</span>@endif
        </label>
        <textarea name="private_key" class="form-control form-control-sm font-monospace"
            rows="4" placeholder="-----BEGIN OPENSSH PRIVATE KEY-----&#10;...&#10;-----END OPENSSH PRIVATE KEY-----">{{ $isEdit ? '' : old('private_key') }}</textarea>
        <div class="form-text">Atau gunakan password di atas.</div>
    </div>
</div>

<script>
function rmxFormTypeChange(sel) {
    const wrap = sel.closest('.modal-body') || sel.closest('form');
    const pkWrap  = wrap.querySelector('.rmx-form-pk-wrap');
    const pwdWrap = wrap.querySelector('.rmx-form-password-wrap');
    const portIn  = wrap.querySelector('input[name="port"]');
    const defaults = { ssh: 22, rdp: 3389, telnet: 23 };
    if (portIn && (!portIn.value || [22,3389,23].includes(+portIn.value))) {
        portIn.value = defaults[sel.value] ?? 22;
    }
    if (pkWrap) pkWrap.style.display = sel.value === 'ssh' ? '' : 'none';
    if (pwdWrap) pwdWrap.style.display = sel.value === 'rdp' ? '' : '';
}
// init state on load
document.querySelectorAll('select[name="type"]').forEach(sel => rmxFormTypeChange(sel));
</script>
