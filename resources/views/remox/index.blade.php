@extends('layouts.app')

@section('content')
<div class="container-fluid" style="max-width:1100px">

    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h1 class="h4 fw-semibold mb-0">🖥️ Remox — Koneksi SSH/RDP</h1>
            <p class="text-muted small mb-0 mt-1">
                Koneksi yang tampil di sini adalah yang sudah
                <span class="text-success fw-semibold"><i class="bi bi-cloud-check-fill"></i> tersinkron ke cloud</span>
                dari aplikasi StarBox. Koneksi yang belum disinkron / dimatikan sync-nya tidak tampil di sini.
            </p>
        </div>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="bi bi-plus-lg me-1"></i> Tambah Koneksi
        </button>
    </div>

    {{-- Flash --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Search + filter --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body py-2 px-3">
            <form method="GET" class="d-flex align-items-center gap-2">
                <div class="input-group input-group-sm" style="max-width:340px">
                    <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="q" class="form-control border-start-0 ps-0"
                        placeholder="Cari nama, IP, grup, tipe..." value="{{ request('q') }}">
                </div>
                <button class="btn btn-sm btn-outline-secondary" type="submit">Cari</button>
                @if(request('q'))
                    <a href="{{ route('remox.index') }}" class="btn btn-sm btn-outline-danger">✕ Reset</a>
                @endif
                <span class="text-muted small ms-auto">{{ $connections->count() }} koneksi</span>
            </form>
        </div>
    </div>

    {{-- Grouped connection list --}}
    @if ($connections->isEmpty())
        <div class="text-center py-5 text-muted">
            <div style="font-size:3rem">🔌</div>
            <p class="mt-2">Belum ada koneksi tersimpan.<br>Tambahkan koneksi baru atau sinkron dari aplikasi StarBox.</p>
        </div>
    @else
        @php
            $grouped = $connections->groupBy(fn($c) => $c->group ?: '__ungrouped__');
            $namedGroups = $groups->all();
        @endphp

        {{-- Named groups first --}}
        @foreach ($namedGroups as $groupName)
            @if (isset($grouped[$groupName]))
                <div class="mb-3">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="text-muted small fw-semibold text-uppercase" style="letter-spacing:.06em">
                            📁 {{ $groupName }}
                        </span>
                        <span class="badge bg-secondary bg-opacity-50">{{ $grouped[$groupName]->count() }}</span>
                    </div>
                    @include('remox._list', ['items' => $grouped[$groupName]])
                </div>
            @endif
        @endforeach

        {{-- Ungrouped --}}
        @if ($grouped->has('__ungrouped__'))
            @if (count($namedGroups))
                <div class="d-flex align-items-center gap-2 mb-2 mt-3">
                    <span class="text-muted small fw-semibold text-uppercase" style="letter-spacing:.06em">🔗 Tanpa Grup</span>
                    <span class="badge bg-secondary bg-opacity-50">{{ $grouped['__ungrouped__']->count() }}</span>
                </div>
            @endif
            @include('remox._list', ['items' => $grouped['__ungrouped__']])
        @endif
    @endif
</div>

{{-- ── Add Modal ── --}}
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('remox.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-semibold">Tambah Koneksi Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                @include('remox._form')
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- ── Edit Modals (per connection) ── --}}
@foreach ($connections as $conn)
<div class="modal fade" id="editModal{{ $conn->id }}" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('remox.update', $conn) }}" class="modal-content">
            @csrf @method('PATCH')
            <div class="modal-header">
                <h5 class="modal-title fw-semibold">Edit: {{ $conn->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                @include('remox._form', ['conn' => $conn])
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endforeach

{{-- ── Connect Mode Modal ── --}}
<div class="modal fade" id="connectModeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" style="max-width:480px">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-semibold">
                    🖥️ Pilih Mode Koneksi
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pb-2">
                <p class="text-muted small mb-3">
                    Menghubungkan ke: <strong id="rmxModalConnName">—</strong>
                </p>

                {{-- Option 1: Public server --}}
                <div class="card border-0 bg-light mb-2">
                    <div class="card-body py-3">
                        <div class="d-flex align-items-start gap-3">
                            <div style="font-size:1.6rem;line-height:1">🌐</div>
                            <div class="flex-grow-1">
                                <div class="fw-semibold mb-1">Via Server Publik</div>
                                <p class="text-muted small mb-2">
                                    SSH di-relay melalui server cloud StarBox. Cocok untuk akses dari mana saja tanpa harus berada di jaringan yang sama.
                                </p>
                                <a href="#" id="rmxConnPublicBtn"
                                   class="btn btn-sm btn-success"
                                   target="_blank">
                                    Hubungkan via Server Publik
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Option 2: Local StarBox --}}
                <div class="card border-0 bg-light mb-2">
                    <div class="card-body py-3">
                        <div class="d-flex align-items-start gap-3">
                            <div style="font-size:1.6rem;line-height:1">🏠</div>
                            <div class="flex-grow-1">
                                <div class="fw-semibold mb-1">Via StarBox Lokal</div>
                                <p class="text-muted small mb-2">
                                    SSH di-relay melalui aplikasi StarBox yang berjalan di PC Anda. Cocok untuk target SSH dengan IP lokal (192.168.x.x, 10.x.x.x, dll).
                                </p>

                                @if (($starboxMachines ?? collect())->isNotEmpty())
                                    <div class="mb-2">
                                        <label class="form-label small text-muted mb-1">Pilih StarBox machine:</label>
                                        <select class="form-select form-select-sm" id="rmxLocalMachineSelect">
                                            @foreach ($starboxMachines as $machine)
                                                @php
                                                    $ips = is_array($machine->ip_addresses)
                                                        ? collect($machine->ip_addresses)
                                                            ->filter(fn($ip) => !str_starts_with($ip, '127.') && $ip !== '::1')
                                                            ->values()
                                                        : collect();
                                                    $ipLabel = $ips->isNotEmpty() ? ' · ' . $ips->first() : '';
                                                @endphp
                                                <option value="{{ $machine->remote_client_id }}"
                                                        data-hostname="{{ $machine->hostname }}"
                                                        data-ips="{{ $ips->join(', ') }}">
                                                    {{ $machine->hostname }}{{ $ipLabel }}
                                                    ({{ $machine->reported_at?->diffForHumans() ?? '—' }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    {{-- Local info notice --}}
                                    <div class="alert alert-warning py-2 px-3 small mb-2" id="rmxLocalNotice" style="display:none">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                        <span id="rmxLocalNoticeText"></span>
                                    </div>

                                    <a href="#" id="rmxConnLocalBtn"
                                       class="btn btn-sm btn-primary"
                                       target="_blank">
                                        Hubungkan via StarBox Lokal
                                    </a>
                                @else
                                    <div class="alert alert-secondary py-2 px-3 small mb-0">
                                        <i class="bi bi-info-circle me-1"></i>
                                        Belum ada StarBox machine yang terdaftar untuk akun ini.
                                        Pastikan aplikasi StarBox sudah login dan pernah mengirim laporan ke server.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer pt-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('connectModeModal');
    if (!modal) return;

    let currentTerminalUrl = '';

    // Isi modal saat tombol Connect diklik
    document.querySelectorAll('.rmx-connect-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            currentTerminalUrl = btn.dataset.terminalUrl || '';
            document.getElementById('rmxModalConnName').textContent = btn.dataset.connName || '—';

            // Public link
            const pubBtn = document.getElementById('rmxConnPublicBtn');
            if (pubBtn) pubBtn.href = currentTerminalUrl;

            // Reset local notice
            const notice = document.getElementById('rmxLocalNotice');
            if (notice) notice.style.display = 'none';

            updateLocalBtn();
        });
    });

    // Update tombol lokal saat machine berubah
    const machineSelect = document.getElementById('rmxLocalMachineSelect');
    if (machineSelect) {
        machineSelect.addEventListener('change', () => updateLocalBtn());
    }

    function updateLocalBtn() {
        const localBtn = document.getElementById('rmxConnLocalBtn');
        const notice   = document.getElementById('rmxLocalNotice');
        const noticeText = document.getElementById('rmxLocalNoticeText');
        if (!localBtn || !machineSelect) return;

        const opt      = machineSelect.selectedOptions[0];
        const clientId = machineSelect.value;
        const hostname = opt?.dataset.hostname || '—';
        const ips      = opt?.dataset.ips || '';

        localBtn.href = `${currentTerminalUrl}?via=local&client_id=${encodeURIComponent(clientId)}`;

        // Tampilkan notice
        if (notice && noticeText) {
            noticeText.textContent =
                `Pastikan aplikasi StarBox sedang berjalan di PC "${hostname}"` +
                (ips ? ` (IP: ${ips})` : '') +
                ' dan terhubung ke internet agar relay dapat bekerja.';
            notice.style.display = '';
        }
    }

    // Init saat modal tampil
    modal.addEventListener('show.bs.modal', () => updateLocalBtn());
})();
</script>
@endpush
@endsection
